<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\User;
use App\Notifications\ReturnRequestNotification;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Steadfast return requests ("bring this parcel back before delivery").
 *
 * No extra columns: every status change is recorded as an OrderStatusHistory
 * row ("Return request #ID: status"), which is also what makes apply()
 * idempotent, so a webhook and a manual Refresh can never double-process.
 */
class ReturnRequestService
{
    /** Order statuses in which Steadfast still accepts a return request. */
    private const REQUESTABLE_STATUSES = ['processing', 'shipped', 'assigned_for_delivery'];

    private function steadfast(): SteadfastService
    {
        return app(CourierService::class)->steadfast();
    }

    private function cacheKey(Order $order): string
    {
        return 'steadfast_return_request:' . $order->consignment_id;
    }

    public function isSteadfastParcel(Order $order): bool
    {
        return $order->courier === 'steadfast' && ! empty($order->consignment_id);
    }

    public function canRequest(Order $order): bool
    {
        return $this->isSteadfastParcel($order)
            && in_array($order->status, self::REQUESTABLE_STATUSES, true);
    }

    /**
     * The newest return request for this order's parcel, cached so page
     * renders never hit the API repeatedly. API failures never break the page.
     */
    public function current(Order $order): ?array
    {
        if (! $this->isSteadfastParcel($order)) {
            return null;
        }

        $cached = Cache::get($this->cacheKey($order));

        if (is_array($cached)) {
            return $cached['request'];
        }

        try {
            $request = $this->steadfast()->findReturnRequestByConsignment($order->consignment_id);

            Cache::put($this->cacheKey($order), ['request' => $request], now()->addMinutes(5));

            return $request;
        } catch (\Throwable $e) {
            Log::warning('Steadfast return request lookup failed: ' . $e->getMessage(), ['order' => $order->id]);

            Cache::put($this->cacheKey($order), ['request' => null], now()->addSeconds(60));

            return null;
        }
    }

    /**
     * Ask Steadfast to bring the parcel back.
     *
     * @throws \DomainException  when a return cannot be requested for this order
     * @throws \RuntimeException when Steadfast refuses or the call fails
     */
    public function create(Order $order, ?string $reason = null): array
    {
        if (! $this->canRequest($order)) {
            throw new \DomainException(
                'A return can only be requested for a booked Steadfast parcel that is Processing, Shipped or Out for delivery.'
            );
        }

        $request = $this->steadfast()->createReturnRequest($order->consignment_id, $reason);

        Cache::put($this->cacheKey($order), ['request' => $request], now()->addMinutes(5));

        // The create response carries no reason in the history unless we add it.
        if ($reason !== null && $reason !== '' && empty($request['reason'])) {
            $request['reason'] = $reason;
        }

        // The acting admin is excluded inside notifyAdmins(); everyone else is told.
        $this->apply($order, $request);

        return $request;
    }

    /**
     * Fetch the live state from Steadfast and apply any change.
     * Errors are thrown so the caller can show them.
     */
    public function sync(Order $order): ?array
    {
        if (! $this->isSteadfastParcel($order)) {
            return null;
        }

        $request = $this->steadfast()->findReturnRequestByConsignment($order->consignment_id);

        Cache::put($this->cacheKey($order), ['request' => $request], now()->addMinutes(5));

        if ($request) {
            $this->apply($order, $request);
        }

        return $request;
    }

    /**
     * Record a return request status and move the order forward.
     * Safe to call repeatedly (and from a webhook): the same id + status is
     * only processed once. Returns true when something changed.
     */
    public function apply(Order $order, array $request, bool $notify = true): bool
    {
        $status = strtolower((string) ($request['status'] ?? ''));
        $id     = $request['id'] ?? null;

        if ($status === '' || $id === null) {
            return false;
        }

        $changed = DB::transaction(function () use ($order, $request, $status, $id) {
            // Row lock: a webhook and a manual Refresh arriving together queue up here.
            $order = Order::lockForUpdate()->findOrFail($order->id);

            $lastNote = OrderStatusHistory::where('order_id', $order->id)
                ->where('note', 'like', 'Return request #%')
                ->orderByDesc('id')
                ->value('note');

            if (
                $lastNote
                && preg_match('/^Return request #(\d+): (\w+)/', $lastNote, $m)
                && (int) $m[1] === (int) $id
                && $m[2] === $status
            ) {
                return false;
            }

            $target = match ($status) {
                'approved', 'processing' => 'returning',
                'completed'              => 'returned',
                default                  => null,
            };

            // Guarded: booked only, never overrides manual cancel/hold, forward-only.
            $allowed = $target ? $order->courierTransitionTo($target) : null;

            if ($allowed) {
                $order->update(['status' => $allowed]);

                if ($allowed === 'returned' && $order->courier_payout_status !== 'paid') {
                    $order->update(['courier_payout_status' => 'unpaid']);
                }
            }

            $note = "Return request #{$id}: {$status}";

            if ($status === 'pending' && ! empty($request['reason'])) {
                $note .= ' — ' . $request['reason'];
            }

            OrderStatusHistory::create([
                'order_id'   => $order->id,
                'status'     => $order->status,
                'note'       => Str::limit($note, 250, '…'),
                'created_at' => now(),
            ]);

            return true;
        });

        if (! $changed) {
            return false;
        }

        // Drop the cached request so the order page shows the new status immediately.
        Cache::forget($this->cacheKey($order));

        if ($notify) {
            $this->notifyAdmins($order->refresh(), $request);
        }

        return true;
    }

    /**
     * Bell + push for every admin. Runs after commit; a failure here must
     * never undo the status change or make the webhook answer 5xx.
     */
    private function notifyAdmins(Order $order, array $request): void
    {
        try {
            $payload = [
                'id'     => $request['id'] ?? null,
                'status' => strtolower((string) ($request['status'] ?? '')),
                'reason' => $request['reason'] ?? null,
            ];

            User::where('is_admin', true)
                // The admin who triggered it (manual Refresh) doesn't need an alert; webhooks have no user.
                ->when(auth()->id(), fn ($q, $userId) => $q->where('id', '!=', $userId))
                ->get()
                ->each(fn ($admin) => $admin->notify(new ReturnRequestNotification($order, $payload)));
        } catch (\Throwable $e) {
            Log::warning('Return request notification skipped: ' . $e->getMessage(), ['order' => $order->id]);
        }
    }
}
