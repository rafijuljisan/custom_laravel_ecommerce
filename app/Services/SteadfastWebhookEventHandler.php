<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\SteadfastPaymentRequest;
use App\Models\User;
use App\Notifications\CourierNoteNotification;
use App\Support\BdPhone;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/** Steadfast webhook events: consignment, cancel, return list, payment and account updates. */
class SteadfastWebhookEventHandler
{
    /** Events that are not about one parcel. */
    public const ACCOUNT_EVENTS = ['payment_request', 'return_list_accepted', 'user_update'];

    public function handleAccountEvent(string $type, array $payload): void
    {
        if ($type === 'return_list_accepted') {
            $this->returnListAccepted($payload);

            return;
        }

        if ($type === 'payment_request') {
            if (! SteadfastPaymentRequest::upsertFromSteadfast($payload)) {
                Log::warning('Steadfast webhook: payment_request without payment_request_id');
            }

            return;
        }

        // user_update may hold personal data, so only its keys are logged.
        Log::info('Steadfast webhook: ' . $type, ['fields' => array_keys($payload)]);
    }

    public function consignmentUpdate(Order $order, array $payload): void
    {
        $values  = is_array($payload['values'] ?? null) ? $payload['values'] : [];
        $changed = is_array($payload['changed'] ?? null) ? array_filter($payload['changed'], 'is_string') : [];

        $codMessage = DB::transaction(function () use ($order, $values, $changed) {
            $locked  = Order::lockForUpdate()->findOrFail($order->id);
            $updates = [];
            $notes   = [];
            $applied = [];
            $codNote = null;

            foreach (['cus_address' => 'shipping_address', 'cus_name' => 'customer_name', 'cus_phone' => 'customer_phone'] as $field => $column) {
                if (! isset($values[$field]) || ! is_scalar($values[$field])) {
                    continue;
                }

                $value = trim((string) $values[$field]);
                $value = $column === 'customer_phone' ? BdPhone::normalize($value) : Str::limit($value, 255, '');

                if ($value === null || $value === '') {
                    continue;
                }

                $applied[] = $field;

                if ($value !== (string) $locked->{$column}) {
                    $updates[$column] = $value;
                    $notes[] = str_replace('_', ' ', $column) . ': ' . $value;
                }
            }

            $cod = $values['cod_amount'] ?? null;

            if (is_numeric($cod) && $cod >= 0
                && $locked->payment_method === 'cod'
                && $locked->payment_status === 'unpaid'
                && in_array($locked->status, Order::COURIER_MUTABLE_STATUSES, true)) {
                $applied[] = 'cod_amount';
                $total = round((float) $cod, 2);

                if (abs($total - (float) $locked->total) > 0.004) {
                    $codNote = 'COD changed on Steadfast: ৳' . number_format((float) $locked->total, 2)
                        . ' → ৳' . number_format($total, 2);
                    $updates['total'] = $total;
                    $notes[] = $codNote;
                }
            }

            if ($updates !== []) {
                $locked->update($updates);
            }

            if (isset($values['note']) && is_scalar($values['note']) && trim((string) $values['note']) !== '') {
                $applied[] = 'note';
                $notes[] = 'note: ' . trim((string) $values['note']);
            }

            $skipped = array_diff($changed, $applied);

            if ($skipped !== []) {
                $notes[] = 'not applied here: ' . implode(', ', $skipped);
            }

            if ($notes !== []) {
                $this->history($locked, 'Steadfast parcel updated: ' . implode('; ', $notes));
            }

            return $codNote;
        });

        if ($codMessage) {
            $this->notifyAdmins($order->refresh(), $codMessage);
        }
    }

    public function cancelRequest(Order $order, array $payload): void
    {
        $reason = trim((string) ($payload['note'] ?? ''));

        if ($reason === '' && isset($payload['reason_id'])) {
            $reason = 'reason #' . $payload['reason_id'];
        }

        $message = 'Steadfast cancel request #' . ($payload['cancel_request_id'] ?? '?')
            . (isset($payload['verify_status']) ? ' (verify status: ' . $payload['verify_status'] . ')' : '')
            . ($reason !== '' ? ' — ' . $reason : '');

        $this->history($order, $message);
        $this->notifyAdmins($order, $message);
    }

    /** Bell + push for every admin. A failure here never fails the webhook. */
    public function notifyAdmins(Order $order, string $message): void
    {
        try {
            User::where('is_admin', true)
                ->get()
                ->each(fn ($admin) => $admin->notify(new CourierNoteNotification($order, $message, false)));
        } catch (\Throwable $e) {
            Log::warning('Steadfast webhook: notification skipped — ' . $e->getMessage(), ['order' => $order->id]);
        }
    }

    private function returnListAccepted(array $payload): void
    {
        $ids = collect(is_array($payload['consignments'] ?? null) ? $payload['consignments'] : [])
            ->map(fn ($row) => is_array($row) ? ($row['consignment_id'] ?? null) : $row)
            ->filter(fn ($id) => is_scalar($id) && (string) $id !== '')
            ->map(fn ($id) => (string) $id)
            ->unique()
            ->values();

        $orders = Order::where('courier', 'steadfast')->whereIn('consignment_id', $ids->all())->get();

        DB::transaction(function () use ($orders, $payload) {
            foreach ($orders as $order) {
                $this->history($order, 'Steadfast return list #' . ($payload['return_list_id'] ?? '?') . ' accepted');
            }
        });

        Log::info('Steadfast webhook: return_list_accepted', [
            'return_list_id' => $payload['return_list_id'] ?? null,
            'parcels'        => $ids->count(),
            'matched_orders' => $orders->count(),
        ]);
    }

    private function history(Order $order, string $note): void
    {
        OrderStatusHistory::create([
            'order_id'   => $order->id,
            'status'     => $order->status,
            'note'       => Str::limit($note, 250, '…'),
            'created_at' => now(),
        ]);
    }
}
