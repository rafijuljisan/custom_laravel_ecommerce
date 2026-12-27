<?php

namespace App\Livewire\Admin;

use Livewire\Component;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Attributes\Title;
use App\Models\BdDistrict;
use App\Models\BdUpazila;
use App\Models\FraudList;
use App\Models\Order;
use App\Models\OrderNote;
use App\Models\Finance\CourierSettlementLine;
use App\Models\Finance\OrderFinanceItem;
use App\Services\DuplicateOrderFinder;
use App\Models\OrderItem;
use App\Models\OrderStatusHistory;
use App\Models\Product;
use App\Notifications\OrderDeliveredNotification;
use App\Notifications\OrderShippedNotification;
use App\Services\AnalyticsService;
use App\Services\CarrybeeService;
use App\Services\CourierService;
use App\Services\FraudCheckService;
use App\Services\OrderNoteNotificationService;
use App\Services\ReturnRequestService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;

#[Layout('components.layouts.admin')]
#[Title('Order Details')]
class OrderShow extends Component
{
    use \App\Livewire\Concerns\HandlesAddressSuggestion;
    use \App\Livewire\Concerns\HandlesPathaoBooking;
    use \App\Livewire\Concerns\HandlesCourierNote;

    public int $orderId;

    // ── Customer / address edit ────────────────────────────────────────────────
    public bool   $editingCustomer = false;
    public string $edit_name       = '';
    public string $edit_email      = '';
    public string $edit_phone      = '';
    public string $edit_address    = '';
    public string $edit_city       = '';
    public string $edit_postal     = '';
    public string $edit_notes      = '';

    // ── IP location check (on demand, to respect the free API rate limit) ──────
    public bool $showIpMap = true;

    // ── Tracking ───────────────────────────────────────────────────────────────
    public string $edit_tracking_number = '';
    public string $edit_tracking_url    = '';

    // ── Internal notes / dispatch chat ───────────────────────────────────────────
    public string $newNote = '';

    // ── Confirmation override ──────────────────────────────────────────────────
    #[Locked]
    public bool   $showConfirmOverride = false;
    public string $overrideUserId      = '';
    public string $overrideReason      = '';

    // ── Cancel-reason popup ────────────────────────────────────────────────────
    public bool   $showCancelModal   = false;
    public string $cancelReason      = '';
    /** Bumped when the popup closes so the status <select> re-renders and snaps back. */
    public int    $statusSelectNonce = 0;

    // ── Order item editing (quantity / manual unit price) ──────────────────────
    /** Statuses in which items may still be edited (and only while no courier is booked). */
    private const EDITABLE_ITEM_STATUSES = ['pending', 'scheduled', 'on_hold', 'processing'];

    /** Column on the products table holding available stock. Change here if yours differs. */
    private const STOCK_COLUMN = 'stock_quantity';

    public bool  $editingItems = false;

    /** @var array<int, array{quantity: int|string, unit_price: float|string}> keyed by order_items.id */
    public array $itemEdits = [];

    // ── Courier booking ────────────────────────────────────────────────────────
    public string  $selectedCourier = 'steadfast';

    // Carrybee
    public array   $carrybeeCities        = [];
    public array   $carrybeeZones         = [];
    public array   $carrybeeAreas         = [];
    public ?int    $carrybeeCityId        = null;
    public ?int    $carrybeeZoneId        = null;
    public ?int    $carrybeeAreaId        = null;

    // Free-typed search text for the searchable City/Zone/Area inputs.
    // Resolved back to the numeric IDs above via the updated*Name() hooks.
    public ?string $carrybeeCityName = null;
    public ?string $carrybeeZoneName = null;
    public ?string $carrybeeAreaName = null;

    public int     $carrybeeDeliveryType  = 1; // 1 = Normal, 2 = Express
    public ?string $carrybeeStoreId       = null;
    public $courierWeightGrams            = null;

    // Steadfast district/thana picker. Steadfast has no city/zone/area
    // hierarchy — its ONLY location reference data is /police_stations
    // (district + thana). We pull that list live (cached in the service) so
    // it matches what Steadfast actually delivers to. Falls back to the
    // local BdDistrict/BdUpazila tables if the API/cache is unavailable.
    public ?string $steadfastDistrictName  = null;
    public ?string $steadfastThanaName     = null;
    public bool    $steadfastUsingFallback = false;

    /** @var array<string, array<int, string>>|null Cached per-request; district => [thanas] */
    private ?array $steadfastGroupedCache = null;

    // ---------------------------------------------------------------
    // Lifecycle
    // ---------------------------------------------------------------

    public function mount(Order $order): void
    {
        $this->orderId = $order->id;

        $this->fillCustomerFields($order);
        $this->fillTrackingFields($order);

        $this->loadCourierNote($order);

        // Parcel weight = sum of (product weight × quantity); falls back to the order's weight.
        $this->courierWeightGrams = $order->calculateParcelWeightGrams();
    }

    /** Receiving the event re-renders the page, so new totals and history show. */
    #[On('order-adjusted')]
    public function refreshAfterAdjustment(): void
    {
    }

    private function findOrder(): Order
    {
        return Order::findOrFail($this->orderId);
    }

    private function fillCustomerFields(Order $order): void
    {
        $this->edit_name    = (string) $order->customer_name;
        $this->edit_email   = (string) $order->customer_email;
        $this->edit_phone   = (string) $order->customer_phone;
        $this->edit_address = (string) $order->shipping_address;
        $this->edit_city    = (string) $order->city;
        $this->edit_postal  = (string) $order->postal_code;
        $this->edit_notes   = (string) $order->notes;
    }

    private function fillTrackingFields(Order $order): void
    {
        $this->edit_tracking_number = (string) $order->tracking_number;
        $this->edit_tracking_url    = (string) $order->tracking_url;
    }

    // ---------------------------------------------------------------
    // Status & payment
    // ---------------------------------------------------------------

    /**
     * Entry point for the status <select>. Cancelling goes through the reason
     * popup; every other status updates immediately.
     */
    public function handleStatusChange(string $status): void
    {
        if ($status === 'cancelled') {
            if ($this->findOrder()->status !== 'cancelled') {
                $this->resetValidation();
                $this->cancelReason    = '';
                $this->showCancelModal = true;
            }

            return;
        }

        $this->updateStatus($status);
    }

    public function closeCancelModal(): void
    {
        $this->reset(['showCancelModal', 'cancelReason']);
        $this->resetValidation();
        $this->statusSelectNonce++; // forces the dropdown to snap back
    }

    public function confirmCancel(): void
    {
        $this->cancelReason = trim($this->cancelReason);

        $this->validate([
            'cancelReason' => 'required|string|min:3|max:255',
        ], [
            'cancelReason.required' => 'Please enter a reason for cancelling.',
            'cancelReason.min'      => 'The reason must be at least 3 characters.',
        ], [
            'cancelReason' => 'cancel reason',
        ]);

        $reason = $this->cancelReason;

        $this->updateStatus('cancelled', 'Cancelled by admin: ' . $reason, $reason);

        $this->closeCancelModal();
    }

    public function updateStatus(string $status, string $note = 'Status updated by admin', ?string $cancelReason = null): void
    {
        if (! array_key_exists($status, Order::STATUS_META)) {
            session()->flash('error', 'Invalid status.');
            return;
        }

        $order = $this->findOrder();

        if ($order->status === $status) {
            return;
        }

        if ($status === 'lost' || $order->status === 'lost') {
            session()->flash('error', $status === 'lost'
                ? 'Use "Report lost / damaged" to mark a parcel lost.'
                : 'This order was written off as lost. Reverse the incident in Stock Incidents first.');
            return;
        }

        $cancelReason = trim((string) $cancelReason);

        // Server-side guard: a cancellation can never be saved without a reason.
        if ($status === 'cancelled' && $cancelReason === '') {
            session()->flash('error', 'A cancel reason is required.');
            return;
        }

        $order->update([
            'status'        => $status,
            'cancel_reason' => $status === 'cancelled' ? $cancelReason : null,
        ]);

        // Direct deliveries have no courier sync, so flag the payout here (never downgrade a paid one).
        if (
            $order->isDirectDelivery()
            && in_array($status, ['delivered', 'returned', 'cancelled'], true)
            && $order->courier_payout_status !== 'paid'
        ) {
            $order->update(['courier_payout_status' => 'unpaid']);
        }

        OrderStatusHistory::create([
            'order_id'   => $order->id,
            'status'     => $status,
            'note'       => $note,
            'created_at' => now(),
        ]);

        $this->sendStatusNotification($order->fresh(), $status);

        session()->flash('success', 'Order status updated.');
    }

    public function updatePaymentStatus(string $status): void
    {
        if (! in_array($status, ['unpaid', 'paid', 'refunded'], true)) {
            session()->flash('error', 'Invalid payment status.');
            return;
        }

        $this->findOrder()->update(['payment_status' => $status]);

        session()->flash('success', 'Payment status updated.');
    }

    // ---------------------------------------------------------------
    // Scheduling & Hold
    // ---------------------------------------------------------------

    public function scheduleOrder(string $shipAfter, string $note = ''): void
    {
        try {
            $shipAfterDate = \Illuminate\Support\Carbon::parse($shipAfter);
        } catch (\Throwable $e) {
            session()->flash('error', 'Invalid date/time.');
            return;
        }

        if ($shipAfterDate->isPast()) {
            session()->flash('error', 'Ship date must be in the future.');
            return;
        }

        $order = $this->findOrder();

        $order->update(['status' => 'scheduled', 'ship_after' => $shipAfterDate]);

        OrderStatusHistory::create([
            'order_id'   => $order->id,
            'status'     => 'scheduled',
            'note'       => 'Scheduled to ship on ' . $shipAfterDate->format('d M Y, h:i A') . ($note ? " — {$note}" : ''),
            'created_at' => now(),
        ]);

        session()->flash('success', 'Order scheduled for ' . $shipAfterDate->format('d M Y, h:i A') . '.');
    }

    public function releaseScheduledOrder(): void
    {
        $order = $this->findOrder();

        if ($order->status !== 'scheduled') {
            return;
        }

        $order->update(['status' => 'pending', 'ship_after' => null]);

        OrderStatusHistory::create([
            'order_id'   => $order->id,
            'status'     => 'pending',
            'note'       => 'Released from schedule manually by admin',
            'created_at' => now(),
        ]);

        session()->flash('success', 'Order released back to pending.');
    }

    public function putOnHold(string $reason): void
    {
        if (trim($reason) === '') {
            session()->flash('error', 'Please provide a reason for the hold.');
            return;
        }

        $order = $this->findOrder();

        if ($order->status === 'on_hold') {
            return;
        }

        $order->update([
            'previous_status' => $order->status,
            'status'          => 'on_hold',
            'hold_reason'     => $reason,
        ]);

        OrderStatusHistory::create([
            'order_id'   => $order->id,
            'status'     => 'on_hold',
            'note'       => 'Put on hold: ' . $reason,
            'created_at' => now(),
        ]);

        session()->flash('success', 'Order put on hold.');
    }

    public function releaseHold(): void
    {
        $order = $this->findOrder();

        if ($order->status !== 'on_hold') {
            return;
        }

        $restoreTo = $order->previous_status ?: 'pending';

        $order->update([
            'status'          => $restoreTo,
            'previous_status' => null,
            'hold_reason'     => null,
        ]);

        OrderStatusHistory::create([
            'order_id'   => $order->id,
            'status'     => $restoreTo,
            'note'       => 'Released from hold, restored to ' . $restoreTo,
            'created_at' => now(),
        ]);

        session()->flash('success', 'Order released from hold.');
    }

    // ---------------------------------------------------------------
    // Customer details
    // ---------------------------------------------------------------

    public function startEditingCustomer(): void
    {
        $this->fillCustomerFields($this->findOrder());
        $this->resetValidation();
        $this->editingCustomer = true;
    }

    public function cancelEditingCustomer(): void
    {
        $this->fillCustomerFields($this->findOrder());
        $this->resetValidation();
        $this->editingCustomer = false;
    }

    public function updateOrderDetails(): void
    {
        $this->validate([
            'edit_name'    => 'required|string|max:255',
            'edit_email'   => 'nullable|email|max:255', // landing / manual orders often have no email
            'edit_phone'   => ['nullable', 'string', 'max:20', function (string $attribute, mixed $value, \Closure $fail) {
                if (filled($value) && ! \App\Support\BdPhone::isValid((string) $value)) {
                    $fail('Enter a valid 11-digit mobile number, e.g. 01712345678.');
                }
            }],
            'edit_address' => 'required|string|max:255', // orders.shipping_address is varchar(255)
            'edit_city'    => 'nullable|string|max:100',
            'edit_postal'  => 'nullable|string|max:100',
            'edit_notes'   => 'nullable|string|max:500',
        ], [], [
            'edit_notes'   => 'delivery note',
        ]);

        $this->findOrder()->update([
            'customer_name'    => trim($this->edit_name),
            'customer_email'   => $this->edit_email ?: null,
            'customer_phone'   => filled($this->edit_phone) ? \App\Support\BdPhone::normalize($this->edit_phone) : null,
            'shipping_address' => $this->edit_address,
            'city'             => $this->edit_city ?: null,
            'postal_code'      => $this->edit_postal ?: null,
            'notes'            => trim($this->edit_notes) !== '' ? trim($this->edit_notes) : null,
        ]);

        $this->editingCustomer = false;
        $this->loadCourierNote($this->findOrder());

        session()->flash('success', 'Order details updated successfully.');
    }

    // ---------------------------------------------------------------
    // Tracking
    // ---------------------------------------------------------------

    // ---------------------------------------------------------------
    // Internal notes (dynamic-permission gated)
    // ---------------------------------------------------------------

    public function addNote(): void
    {
        // Posting a note requires order-edit rights (Spatie config: config/permissions.php).
        abort_unless(auth()->user()->can('orders.edit'), 403);

        $this->validate([
            'newNote' => 'required|string|max:2000',
        ], [], [
            'newNote' => 'note',
        ]);

        $note = OrderNote::create([
            'order_id' => $this->orderId,
            'user_id'  => auth()->id(),
            'body'     => trim($this->newNote),
        ]);

        app(OrderNoteNotificationService::class)->notifyNoteAdded($note);

        $this->reset('newNote');

        session()->flash('success', 'Note added.');
    }

    // ---------------------------------------------------------------
    // Confirmation override (change who confirmed the order)
    // ---------------------------------------------------------------

    /** Only super admins (is_admin) may override who confirmed an order. */
    private function mayOverrideConfirmation(): bool
    {
        return (bool) (auth()->check() && auth()->user()->is_admin);
    }

    /** Staff only: super admins, or users holding a role / direct permission. */
    private function staffQuery()
    {
        return \App\Models\User::query()->where(fn ($q) => $q
            ->where('is_admin', true)
            ->orWhereHas('roles')
            ->orWhereHas('permissions'));
    }

    public function openConfirmOverride(): void
    {
        abort_unless($this->mayOverrideConfirmation(), 403);

        if (! $this->findOrder()->confirmed_at) {
            session()->flash('error', 'This order has no confirmation to override.');
            return;
        }

        $this->resetValidation();
        $this->overrideUserId      = '';
        $this->overrideReason      = '';
        $this->showConfirmOverride = true;
    }

    public function closeConfirmOverride(): void
    {
        $this->reset(['showConfirmOverride', 'overrideUserId', 'overrideReason']);
        $this->resetValidation();
    }

    public function overrideConfirmation(): void
    {
        abort_unless($this->mayOverrideConfirmation(), 403);

        $this->overrideReason = trim($this->overrideReason);

        $this->validate([
            'overrideUserId' => 'required|integer|exists:users,id',
            'overrideReason' => 'nullable|string|max:200',
        ], [
            'overrideUserId.required' => 'Please choose who confirmed this order.',
            'overrideUserId.integer'  => 'Please choose who confirmed this order.',
            'overrideUserId.exists'   => 'That user no longer exists.',
        ], [
            'overrideReason' => 'reason',
        ]);

        $newId  = (int) $this->overrideUserId;
        $reason = $this->overrideReason;

        try {
            DB::transaction(function () use ($newId, $reason) {
                // Row lock: a second tab / double click waits, then sees the new owner.
                $order = Order::with('confirmedBy:id,name')->lockForUpdate()->findOrFail($this->orderId);

                if (! $order->confirmed_at) {
                    throw new \DomainException('This order has no confirmation to override.');
                }

                if ((int) $order->confirmed_by === $newId) {
                    throw new \DomainException('This order is already confirmed by that person.');
                }

                $newUser = $this->staffQuery()->whereKey($newId)->first();

                if (! $newUser) {
                    throw new \DomainException('Please choose a staff member.');
                }

                $oldName   = $order->confirmedBy?->name ?? 'Unknown';
                $adminName = auth()->user()->name ?? 'Admin';

                // Only confirmed_by changes. confirmed_at / confirmed_from stay as the
                // original facts, and the model hooks ignore this save (status and
                // confirmed_at are untouched), so no extra "confirmed" note is created.
                $order->update(['confirmed_by' => $newUser->id]);

                $line = "🔁 Confirmation changed by {$adminName}: {$oldName} → {$newUser->name}"
                    . ($reason !== '' ? ". Reason: {$reason}" : '');

                // Created directly (no notification service), same as the auto confirm note.
                OrderNote::create([
                    'order_id' => $order->id,
                    'user_id'  => auth()->id(),
                    'body'     => \Illuminate\Support\Str::limit($line, 2000, '…'),
                ]);

                OrderStatusHistory::create([
                    'order_id'   => $order->id,
                    'status'     => $order->status,
                    'note'       => \Illuminate\Support\Str::limit($line, 250, '…'),
                    'created_at' => now(),
                ]);
            });
        } catch (\DomainException $e) {
            $this->addError('overrideUserId', $e->getMessage());
            return;
        } catch (\Throwable $e) {
            Log::error('Confirmation override failed', ['order' => $this->orderId, 'error' => $e->getMessage()]);
            $this->addError('overrideUserId', 'Could not update the confirmation: ' . $e->getMessage());
            return;
        }

        $this->closeConfirmOverride();

        session()->flash('success', 'Confirmed-by updated and a note was added.');
    }

    // ---------------------------------------------------------------
    // Order items: quantity & manual price (discount)
    // ---------------------------------------------------------------

    private function canEditItems(Order $order): bool
    {
        return auth()->user()->can('orders.edit')
            && empty($order->courier)
            && in_array($order->status, self::EDITABLE_ITEM_STATUSES, true);
    }

    private function fillItemEdits(Order $order): void
    {
        $this->itemEdits = $order->items->mapWithKeys(fn ($item) => [
            $item->id => [
                'quantity'   => (int) $item->quantity,
                'unit_price' => (string) $item->unit_price,
            ],
        ])->all();
    }

    public function startEditingItems(): void
    {
        $order = Order::with('items')->findOrFail($this->orderId);

        if (! $this->canEditItems($order)) {
            session()->flash('error', 'Items can no longer be edited for this order.');
            return;
        }

        $this->fillItemEdits($order);
        $this->resetValidation();
        $this->editingItems = true;
    }

    public function cancelEditingItems(): void
    {
        $this->itemEdits    = [];
        $this->editingItems = false;
        $this->resetValidation();
    }

    /**
     * Applies stock change for one item. $diff > 0 means more units are now
     * needed (deduct stock); $diff < 0 means units are returned to stock.
     * Products with stock tracking switched off are left untouched.
     * Must be called inside a DB transaction.
     */
    private function adjustStock(OrderItem $item, int $diff): void
    {
        if ($diff === 0 || ! $item->product_id) {
            return;
        }

        $product = Product::lockForUpdate()->find($item->product_id);

        // Same rule as Product::isInStock(): untracked products have no stock limit.
        if (! $product || ! $product->track_stock) {
            return;
        }

        $column = self::STOCK_COLUMN;
        $stock  = (int) $product->{$column};

        if ($diff > 0 && $stock < $diff) {
            throw new \DomainException(
                "Not enough stock for \"{$item->product_name}\" (available: {$stock}, need {$diff} more)."
            );
        }

        $product->{$column} = $stock - $diff;
        $product->save();
    }

    public function updateOrderItems(): void
    {
        abort_unless(auth()->user()->can('orders.edit'), 403);

        $this->validate([
            'itemEdits'              => 'required|array|min:1',
            'itemEdits.*.quantity'   => 'required|integer|min:1|max:9999',
            'itemEdits.*.unit_price' => 'required|numeric|min:0|max:9999999',
        ], [], [
            'itemEdits.*.quantity'   => 'quantity',
            'itemEdits.*.unit_price' => 'price',
        ]);

        try {
            $changes = DB::transaction(function () {
                // Row lock: blocks a concurrent edit / courier booking until we commit.
                $order = Order::with('items')->lockForUpdate()->findOrFail($this->orderId);

                if (! $this->canEditItems($order)) {
                    throw new \DomainException('Items can no longer be edited for this order.');
                }

                // Keep any pre-existing discount (e.g. coupon) intact.
                $existingDiscount = max(
                    0.0,
                    (float) $order->subtotal + (float) $order->shipping_cost - (float) $order->total
                );

                $changes     = [];
                $noteLines   = [];
                $newSubtotal = 0.0;

                foreach ($order->items as $item) {
                    $edit     = $this->itemEdits[$item->id] ?? null;
                    $oldQty   = (int) $item->quantity;
                    $oldPrice = (float) $item->unit_price;
                    $newQty   = $edit ? (int) $edit['quantity'] : $oldQty;
                    $newPrice = $edit ? round((float) $edit['unit_price'], 2) : $oldPrice;

                    $qtyChanged   = $newQty !== $oldQty;
                    $priceChanged = abs($newPrice - $oldPrice) > 0.004;
                    $lineSubtotal = round($newQty * $newPrice, 2);

                    if ($qtyChanged) {
                        $this->adjustStock($item, $newQty - $oldQty);
                    }

                    if ($qtyChanged || $priceChanged) {
                        $item->update([
                            'quantity'   => $newQty,
                            'unit_price' => $newPrice,
                            'subtotal'   => $lineSubtotal,
                        ]);

                        $parts = [];
                        if ($qtyChanged) {
                            $parts[] = "qty {$oldQty}→{$newQty}";
                        }
                        if ($priceChanged) {
                            $parts[] = 'price ৳' . number_format($oldPrice, 2) . '→৳' . number_format($newPrice, 2);
                        }
                        $changes[] = $item->product_name . ' (' . implode(', ', $parts) . ')';

                        $label  = $item->product_name . ($item->variant_name ? " ({$item->variant_name})" : '');
                        $detail = [];

                        if ($qtyChanged) {
                            $detail[] = "Quantity: {$oldQty} → {$newQty}";
                        }
                        if ($priceChanged) {
                            $detail[] = 'Unit price: ৳' . number_format($oldPrice, 2) . ' → ৳' . number_format($newPrice, 2);
                        }

                        $noteLines[] = "• {$label} — " . implode(' | ', $detail);
                    }

                    $newSubtotal += $lineSubtotal;
                }

                if (empty($changes)) {
                    return [];
                }

                $newSubtotal = round($newSubtotal, 2);
                $newTotal    = max(0.0, round($newSubtotal + (float) $order->shipping_cost - $existingDiscount, 2));

                $oldTotal = (float) $order->total;

                $order->update([
                    'subtotal' => $newSubtotal,
                    'total'    => $newTotal,
                ]);

                OrderNote::create([
                    'order_id' => $order->id,
                    'user_id'  => auth()->id(),
                    'body'     => \Illuminate\Support\Str::limit(
                        'Items edited by ' . (auth()->user()->name ?? 'Admin') . ":\n"
                        . implode("\n", $noteLines)
                        . "\nOrder total: ৳" . number_format($oldTotal, 2) . ' → ৳' . number_format($newTotal, 2),
                        2000,
                        '…'
                    ),
                ]);

                OrderStatusHistory::create([
                    'order_id'   => $order->id,
                    'status'     => $order->status,
                    'note'       => \Illuminate\Support\Str::limit(
                        'Items edited by admin: ' . implode('; ', $changes),
                        250
                    ),
                    'created_at' => now(),
                ]);

                return $changes;
            });
        } catch (\DomainException $e) {
            session()->flash('error', $e->getMessage());
            return;
        } catch (\Throwable $e) {
            Log::error('Order item edit failed', ['order' => $this->orderId, 'error' => $e->getMessage()]);
            session()->flash('error', 'Could not update items: ' . $e->getMessage());
            return;
        }

        $this->editingItems = false;
        $this->itemEdits    = [];

        if (empty($changes)) {
            session()->flash('success', 'No changes to save.');
            return;
        }

        // Parcel weight depends on quantities — refresh the courier form default.
        $this->courierWeightGrams = $this->findOrder()->calculateParcelWeightGrams();

        session()->flash('success', 'Order items updated. Totals and stock adjusted.');
    }

    public function updateTracking(): void
    {
        $this->validate([
            'edit_tracking_number' => 'nullable|string|max:100',
            'edit_tracking_url'    => 'nullable|url|max:500',
        ]);

        $order = $this->findOrder();

        $order->update([
            'tracking_number' => $this->edit_tracking_number ?: null,
            'tracking_url'    => $this->edit_tracking_url    ?: null,
        ]);

        // Auto-advance to "shipped" when a tracking number is added.
        if (
            $this->edit_tracking_number &&
            ! in_array($order->status, ['shipped', 'delivered', 'cancelled'], true)
        ) {
            $order->update(['status' => 'shipped']);

            OrderStatusHistory::create([
                'order_id'   => $order->id,
                'status'     => 'shipped',
                'note'       => 'Marked as shipped after tracking number added by admin',
                'created_at' => now(),
            ]);

            $this->sendStatusNotification($order->fresh(), 'shipped');
        }

        session()->flash('success', 'Tracking information saved.');
    }

    // ---------------------------------------------------------------
    // Fraud tools
    // ---------------------------------------------------------------

    public function runFraudCheck(): void
    {
        $order = $this->findOrder();

        try {
            $result = app(FraudCheckService::class)->check($order->customer_phone);
        } catch (\Throwable $e) {
            Log::warning('Fraud check failed (order page): ' . $e->getMessage());
            session()->flash('error', 'Fraud check failed: ' . $e->getMessage());
            return;
        }

        $order->update([
            'fraud_status'     => $result['status'],
            'fraud_score'      => $result['score'],
            'fraud_data'       => $result['raw'],
            'fraud_checked_at' => now(),
        ]);

        session()->flash('success', 'Fraud check completed: ' . ucfirst($result['status'] ?? 'unknown'));
    }

    /** One button for every courier source. One failure never blocks the others. */
    public function checkAllCouriers(): void
    {
        $order = $this->findOrder();

        if (\App\Support\BdPhone::normalize($order->customer_phone) === null) {
            session()->flash('error', 'Enter a valid 11-digit mobile number before checking.');
            return;
        }

        $failed    = [];
        $steadfast = app(CourierService::class)->steadfast();

        // Runs first so the fraud check below reuses this fresh, cached result.
        if ($steadfast->isConfigured()) {
            try {
                $steadfast->checkAndStore($order, fresh: true);
            } catch (\Throwable $e) {
                Log::warning('Steadfast history check failed (order page): ' . $e->getMessage());
                $failed[] = 'Steadfast';
            }
        }

        try {
            $result = app(FraudCheckService::class)->check($order->customer_phone);

            $order->update([
                'fraud_status'     => $result['status'],
                'fraud_score'      => $result['score'],
                'fraud_data'       => $result['raw'],
                'fraud_checked_at' => now(),
            ]);
        } catch (\Throwable $e) {
            Log::warning('Fraud check failed (order page): ' . $e->getMessage());
            $failed[] = 'Courier check';
        }

        $ratings = app(\App\Services\PathaoRatingService::class);

        if ($ratings->isConfigured() && ! $ratings->isPaused()) {
            try {
                $ratings->checkAndStore($order, fresh: true);
            } catch (\Throwable $e) {
                Log::warning('Pathao rating check failed (order page): ' . $e->getMessage());
                $failed[] = 'Pathao rating';
            }
        }

        if ($failed !== []) {
            session()->flash('error', 'These checks failed: ' . implode(', ', $failed) . '. Other results were updated.');
            return;
        }

        session()->flash('success', 'Courier report updated.');
    }

    public function recheckSteadfastHistory(): void
    {
        $order = $this->findOrder();

        try {
            app(CourierService::class)->steadfast()->checkAndStore($order, fresh: true);
        } catch (\Throwable $e) {
            Log::warning('Steadfast history check failed (order page): ' . $e->getMessage());
            session()->flash('error', 'Steadfast history check failed: ' . $e->getMessage());
            return;
        }

        session()->flash('success', 'Steadfast courier history updated.');
    }

    public function recheckPathaoRating(): void
    {
        try {
            app(\App\Services\PathaoRatingService::class)->checkAndStore($this->findOrder(), fresh: true);
        } catch (\Throwable $e) {
            Log::warning('Pathao rating check failed (order page): ' . $e->getMessage());
            session()->flash('error', 'Pathao rating check failed: ' . $e->getMessage());
            return;
        }

        session()->flash('success', 'Pathao customer rating updated.');
    }

    public function markAsFraud(bool $blacklistPhone = true): void
    {
        $order = $this->findOrder();

        $order->update([
            'fraud_status'     => 'fraud',
            'fraud_checked_at' => now(),
            'is_flagged'       => true,
            'flag_reasons'     => array_values(array_unique(array_merge(
                $order->flag_reasons ?? [],
                ['Manually marked as fraud by admin.']
            ))),
        ]);

        if ($blacklistPhone && $order->customer_phone) {
            FraudList::updateOrCreate(
                ['type' => 'phone', 'value' => $this->normalizePhone($order->customer_phone)],
                [
                    'list_type'  => 'blacklist',
                    'reason'     => 'Auto-added: marked as fraud on order #' . ($order->order_number ?? $order->id),
                    'created_by' => auth()->id(),
                ]
            );
        }

        session()->flash('success', 'Order marked as fraud' . ($blacklistPhone ? ' and phone number blacklisted.' : '.'));
    }

    public function markAsSafe(): void
    {
        $this->findOrder()->update([
            'fraud_status'     => 'safe',
            'fraud_checked_at' => now(),
        ]);

        session()->flash('success', 'Order marked as safe.');
    }

    public function unflagOrder(): void
    {
        $this->findOrder()->update([
            'is_flagged'   => false,
            'flag_reasons' => null,
        ]);

        session()->flash('success', 'Order cleared from flagged review.');
    }

    // ---------------------------------------------------------------
    // Meta Purchase (manual, admin-controlled)
    // ---------------------------------------------------------------

    public function confirmPurchase(): void
    {
        // Row lock: a double-click / second tab blocks until the first commits,
        // then sees fb_purchase_sent_at and exits instead of sending a duplicate.
        $alreadySent = DB::transaction(function () {
            $order = Order::with('items')->lockForUpdate()->findOrFail($this->orderId);

            if (! empty($order->fb_purchase_sent_at)) {
                return true;
            }

            AnalyticsService::trackPurchase($order, force: false, confirmedByUserId: auth()->id());

            return false;
        });

        session()->flash(
            $alreadySent ? 'error' : 'success',
            $alreadySent
                ? 'Purchase event was already sent for this order.'
                : 'Purchase event sent to Meta.'
        );
    }

    public function resendPurchase(): void
    {
        $order = Order::with('items')->findOrFail($this->orderId);

        AnalyticsService::trackPurchase($order, force: true, confirmedByUserId: auth()->id());

        session()->flash('success', 'Purchase event re-sent to Meta.');
    }

    // ---------------------------------------------------------------
    // Courier: pickers
    // ---------------------------------------------------------------

    public function updatedSelectedCourier(string $value): void
    {
        if ($value === 'carrybee') {
            if (empty($this->carrybeeCities)) {
                $this->loadCarrybeeCities();
            }

            // The store list is ordered default-first.
            if (! $this->carrybeeStoreId) {
                $this->carrybeeStoreId = $this->carrybeeStoreOptions[0]['store_id'] ?? null;
            }
        }
    }

    public function updatedSteadfastDistrictName(): void
    {
        $this->steadfastThanaName = null;
    }

    /**
     * Loads Steadfast's real district/thana list (cached daily inside the
     * service). Falls back to ALL local BdDistrict/BdUpazila rows if the API
     * is unreachable, and sets $steadfastUsingFallback so the view can warn
     * the admin the list may not exactly match Steadfast's coverage.
     *
     * @return array<string, array<int, string>>
     */
    private function steadfastGrouped(): array
    {
        if ($this->steadfastGroupedCache !== null) {
            return $this->steadfastGroupedCache;
        }

        try {
            $this->steadfastUsingFallback = false;

            return $this->steadfastGroupedCache = app(CourierService::class)
                ->steadfast()
                ->policeStations();
        } catch (\Throwable $e) {
            Log::warning('Steadfast police_stations unavailable, using local fallback: ' . $e->getMessage());

            $this->steadfastUsingFallback = true;

            $grouped = [];

            foreach (BdDistrict::orderBy('name')->get(['id', 'name']) as $district) {
                $grouped[$district->name] = BdUpazila::where('district_id', $district->id)
                    ->orderBy('name')
                    ->pluck('name')
                    ->all();
            }

            return $this->steadfastGroupedCache = $grouped;
        }
    }

    public function getSteadfastDistrictsProperty(): array
    {
        return array_keys($this->steadfastGrouped());
    }

    public function getSteadfastThanasProperty(): array
    {
        if (! $this->steadfastDistrictName) {
            return [];
        }

        return $this->steadfastGrouped()[$this->steadfastDistrictName] ?? [];
    }

    public function getCarrybeeStoreOptionsProperty(): array
    {
        try {
            return app(CarrybeeService::class)->stores();
        } catch (\Throwable $e) {
            Log::warning('Could not read Carrybee stores: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * The chosen store must still exist in Settings; the client value is never
     * trusted on its own. Nothing chosen yet falls back to the default store.
     */
    private function resolveCarrybeeStore(): ?array
    {
        $stores = collect($this->carrybeeStoreOptions);

        if ($stores->isEmpty()) {
            return null;
        }

        if (! $this->carrybeeStoreId) {
            return $stores->first();
        }

        return $stores->firstWhere('store_id', (string) $this->carrybeeStoreId);
    }

    public function loadCarrybeeCities(): void
    {
        try {
            $this->carrybeeCities = app(CarrybeeService::class)->cities();
        } catch (\Throwable $e) {
            $this->carrybeeCities = [];
            session()->flash('error', 'Could not load Carrybee cities: ' . $e->getMessage());
        }
    }

    public function updatedCarrybeeCityId($value): void
    {
        $this->carrybeeZones  = [];
        $this->carrybeeAreas  = [];
        $this->carrybeeZoneId = null;
        $this->carrybeeAreaId = null;

        if (! $value) {
            return;
        }

        try {
            $this->carrybeeZones = app(CarrybeeService::class)->zones((int) $value);
        } catch (\Throwable $e) {
            session()->flash('error', 'Could not load Carrybee zones: ' . $e->getMessage());
        }
    }

    public function updatedCarrybeeZoneId($value): void
    {
        $this->carrybeeAreas  = [];
        $this->carrybeeAreaId = null;

        if (! $value || ! $this->carrybeeCityId) {
            return;
        }

        try {
            $this->carrybeeAreas = app(CarrybeeService::class)->areas((int) $this->carrybeeCityId, (int) $value);
        } catch (\Throwable $e) {
            session()->flash('error', 'Could not load Carrybee areas: ' . $e->getMessage());
        }
    }

    // ---------------------------------------------------------------
    // Carrybee: searchable text inputs resolve to IDs on each keystroke
    // ---------------------------------------------------------------

    public function updatedCarrybeeCityName($value): void
    {
        $match = collect($this->carrybeeCities)->first(
            fn ($c) => strcasecmp($c['name'], (string) $value) === 0
        );

        $this->carrybeeCityId   = $match['id'] ?? null;
        $this->carrybeeZoneName = '';
        $this->carrybeeAreaName = '';

        $this->updatedCarrybeeCityId($this->carrybeeCityId);
    }

    public function updatedCarrybeeZoneName($value): void
    {
        $match = collect($this->carrybeeZones)->first(
            fn ($z) => strcasecmp($z['name'], (string) $value) === 0
        );

        $this->carrybeeZoneId  = $match['id'] ?? null;
        $this->carrybeeAreaName = '';

        $this->updatedCarrybeeZoneId($this->carrybeeZoneId);
    }

    public function updatedCarrybeeAreaName($value): void
    {
        $match = collect($this->carrybeeAreas)->first(
            fn ($a) => strcasecmp($a['name'], (string) $value) === 0
        );

        $this->carrybeeAreaId = $match['id'] ?? null;
    }

    // ---------------------------------------------------------------
    // Courier: booking & sync
    // ---------------------------------------------------------------

    public function bookShipment(): void
    {
        $order = Order::with('items')->findOrFail($this->orderId);

        // Guard against double booking (double-click, second tab).
        if ($order->courier) {
            session()->flash('error', 'This order is already booked with ' . ucfirst($order->courier) . '.');
            return;
        }

        if ($order->isDirectDelivery()) {
            session()->flash('error', 'This order is set to Direct Delivery. Undo it first to book a courier.');
            return;
        }

        // Phone guard: auto-correct fixable numbers, block unfixable ones.
        $cleanPhone = \App\Support\BdPhone::normalize($order->customer_phone);

        if ($cleanPhone === null) {
            session()->flash('error', 'The customer phone "' . ($order->customer_phone ?: 'empty') . '" is invalid. Use an 11-digit mobile number like 01712345678, save it, then book again.');
            $this->startEditingCustomer();
            return;
        }

        if ($cleanPhone !== $order->customer_phone) {
            $order->update(['customer_phone' => $cleanPhone]);
            $this->edit_phone = $cleanPhone;
        }

        $this->persistCourierNote($order);

        $options   = [];
        $storeName = null;

        if ($this->selectedCourier === 'carrybee') {
            if (! $this->carrybeeCityId || ! $this->carrybeeZoneId) {
                session()->flash('error', 'Please select a City and Zone for Carrybee before booking.');
                return;
            }

            $store = $this->resolveCarrybeeStore();

            if (! $store) {
                session()->flash('error', 'Select a valid Carrybee pickup store (add stores in Settings → Courier).');
                return;
            }

            $storeName = $store['name'];

            $weight = (int) $this->courierWeightGrams;

            if ($weight < 1 || $weight > 25000) {
                $this->addError('courierWeightGrams', 'Parcel weight must be between 1 and 25,000 grams.');
                return;
            }

            $options = [
                'city_id'       => $this->carrybeeCityId,
                'zone_id'       => $this->carrybeeZoneId,
                'area_id'       => $this->carrybeeAreaId,
                'delivery_type' => $this->carrybeeDeliveryType,
                'store_id'      => $store['store_id'],
                'weight_grams'  => $weight,
            ];
        }

        if ($this->selectedCourier === 'pathao') {
            try {
                $options = $this->pathaoOptions();
            } catch (\DomainException $e) {
                session()->flash('error', $e->getMessage());
                return;
            }
        }

        if ($this->selectedCourier === 'steadfast') {
            if (! $this->steadfastDistrictName || ! $this->steadfastThanaName) {
                session()->flash('error', 'Please select a District and Thana for Steadfast before booking.');
                return;
            }

            // Guard against stale client state — re-validate against the current list.
            $thanas = $this->steadfastGrouped()[$this->steadfastDistrictName] ?? [];

            if (! in_array($this->steadfastThanaName, $thanas, true)) {
                session()->flash('error', 'That Thana is no longer valid for the selected District — please reselect.');
                return;
            }

            $options = [
                'district_name' => $this->steadfastDistrictName,
                'upazila_name'  => $this->steadfastThanaName,
            ];
        }

        try {
            $result = app(CourierService::class)->book($order, $this->selectedCourier, $options);

            $order->update([
                'courier'         => $result['courier'],
                'consignment_id'  => $result['consignment_id'],
                'tracking_number' => $result['tracking_number'],
                'tracking_url'    => $result['tracking_url'] ?? null,
                'courier_status'  => $result['courier_status'] ?? null,
                'courier_delivery_fee' => $result['delivery_fee'] ?? null,
                'courier_cod_fee'      => $result['cod_fee'] ?? null,
                'status'          => 'processing',
            ]);

            OrderStatusHistory::create([
                'order_id'   => $order->id,
                'status'     => 'processing',
                'note'       => ucfirst($result['courier']) . ' shipment booked. Consignment: ' . $result['consignment_id']
                                . ($storeName ? " (Store: {$storeName})" : ''),
                'created_at' => now(),
            ]);

            $this->edit_tracking_number = (string) $result['tracking_number'];
            $this->edit_tracking_url    = (string) ($result['tracking_url'] ?? '');

            session()->flash('success', ucfirst($result['courier']) . ' booked ✓ Tracking: ' . $result['tracking_number']);
        } catch (\Throwable $e) {
            Log::error('Courier booking failed', ['order' => $this->orderId, 'error' => $e->getMessage()]);
            session()->flash('error', 'Booking failed: ' . $e->getMessage());
        }

        $this->reset([
            'carrybeeCityId', 'carrybeeZoneId', 'carrybeeAreaId', 'carrybeeZones', 'carrybeeAreas',
            'carrybeeCityName', 'carrybeeZoneName', 'carrybeeAreaName',
            'steadfastDistrictName', 'steadfastThanaName',
        ]);
        $this->steadfastGroupedCache = null;
        $this->resetPathaoBooking();
    }

    /**
     * Deliver with our own team instead of a courier. Moves the order to
     * Processing; the admin then marks Shipped / Delivered manually.
     */
    public function markDirectDelivery(string $note = ''): void
    {
        abort_unless(auth()->user()->can('orders.edit'), 403);

        $note = trim($note);

        if (mb_strlen($note) > 200) {
            session()->flash('error', 'Delivery note must be 200 characters or fewer.');
            return;
        }

        try {
            DB::transaction(function () use ($note) {
                // Row lock: blocks a concurrent courier booking / second tab.
                $order = Order::lockForUpdate()->findOrFail($this->orderId);

                if ($order->courier) {
                    throw new \DomainException('This order is already booked with ' . ucfirst($order->courier) . '.');
                }

                if ($order->isDirectDelivery()) {
                    throw new \DomainException('This order is already set to Direct Delivery.');
                }

                if (! in_array($order->status, ['pending', 'processing'], true)) {
                    throw new \DomainException('Direct delivery can only be set while the order is Pending or Processing.');
                }

                $order->update([
                    'delivery_method' => Order::DELIVERY_DIRECT,
                    'status'          => 'processing',
                ]);

                OrderStatusHistory::create([
                    'order_id'   => $order->id,
                    'status'     => 'processing',
                    'note'       => 'Direct delivery selected (no courier)' . ($note !== '' ? " — {$note}" : ''),
                    'created_at' => now(),
                ]);
            });
        } catch (\DomainException $e) {
            session()->flash('error', $e->getMessage());
            return;
        } catch (\Throwable $e) {
            Log::error('Direct delivery set failed', ['order' => $this->orderId, 'error' => $e->getMessage()]);
            session()->flash('error', 'Could not set direct delivery: ' . $e->getMessage());
            return;
        }

        session()->flash('success', 'Order set to Direct Delivery. Mark it Shipped / Delivered when ready.');
    }

    /**
     * Link a parcel that was booked directly on the Steadfast website to this order,
     * so payout imports can match it by consignment ID. Nothing is sent to Steadfast.
     */
    public function linkSteadfastParcel(string $consignmentId, string $trackingCode = ''): void
    {
        abort_unless(auth()->user()->can('orders.edit'), 403);

        $consignmentId = trim($consignmentId);
        $trackingCode  = trim($trackingCode);

        if (! preg_match('/^\d{1,20}$/', $consignmentId)) {
            session()->flash('error', 'Enter the Steadfast consignment ID (digits only).');
            return;
        }

        if (mb_strlen($trackingCode) > 100) {
            session()->flash('error', 'Tracking code must be 100 characters or fewer.');
            return;
        }

        try {
            DB::transaction(function () use ($consignmentId, $trackingCode) {
                $order = Order::lockForUpdate()->findOrFail($this->orderId);

                if ($order->courier) {
                    throw new \DomainException('This order is already booked with ' . ucfirst($order->courier) . '.');
                }

                if ($order->isDirectDelivery()) {
                    throw new \DomainException('This order is set to Direct Delivery. Undo it first.');
                }

                $takenBy = Order::where('consignment_id', $consignmentId)
                    ->where('id', '!=', $order->id)
                    ->value('order_number');

                if ($takenBy) {
                    throw new \DomainException("Consignment {$consignmentId} is already linked to order #{$takenBy}.");
                }

                $order->update([
                    'courier'         => 'steadfast',
                    'consignment_id'  => $consignmentId,
                    'tracking_number' => $trackingCode !== '' ? $trackingCode : $order->tracking_number,
                ]);

                OrderStatusHistory::create([
                    'order_id'   => $order->id,
                    'status'     => $order->status,
                    'note'       => "Linked to Steadfast consignment {$consignmentId} (booked outside the system) by " . (auth()->user()->name ?? 'admin'),
                    'created_at' => now(),
                ]);
            });
        } catch (\DomainException $e) {
            session()->flash('error', $e->getMessage());
            return;
        } catch (\Throwable $e) {
            Log::error('Steadfast parcel link failed', ['order' => $this->orderId, 'error' => $e->getMessage()]);
            session()->flash('error', 'Could not link the parcel: ' . $e->getMessage());
            return;
        }

        $this->fillTrackingFields($this->findOrder());

        session()->flash('success', 'Steadfast parcel linked. Use Sync Status to pull its current status.');
    }

    /**
     * Undo direct delivery (only before it has been shipped) so a courier can be booked.
     */
    public function revertDirectDelivery(): void
    {
        abort_unless(auth()->user()->can('orders.edit'), 403);

        $order = $this->findOrder();

        if (! $order->isDirectDelivery()) {
            return;
        }

        if ($order->status !== 'processing') {
            session()->flash('error', 'Direct delivery can only be undone while the order is Processing.');
            return;
        }

        $order->update([
            'delivery_method' => null,
            'status'          => 'pending',
        ]);

        OrderStatusHistory::create([
            'order_id'   => $order->id,
            'status'     => 'pending',
            'note'       => 'Direct delivery undone by admin, back to pending',
            'created_at' => now(),
        ]);

        session()->flash('success', 'Direct delivery removed. You can now book a courier.');
    }

    /**
     * Ask Steadfast to bring this parcel back before delivery.
     */
    public function requestReturn(string $reason = ''): void
    {
        abort_unless(auth()->user()->can('orders.edit'), 403);

        $reason = trim($reason);

        if (mb_strlen($reason) > 500) {
            session()->flash('error', 'Return reason must be 500 characters or fewer.');
            return;
        }

        try {
            app(ReturnRequestService::class)->create($this->findOrder(), $reason !== '' ? $reason : null);
        } catch (\DomainException $e) {
            session()->flash('error', $e->getMessage());
            return;
        } catch (\Throwable $e) {
            Log::error('Steadfast return request failed', ['order' => $this->orderId, 'error' => $e->getMessage()]);
            session()->flash('error', 'Return request failed: ' . $e->getMessage());
            return;
        }

        session()->flash('success', 'Return request sent to Steadfast.');
    }

    public function syncReturnRequest(): void
    {
        try {
            $request = app(ReturnRequestService::class)->sync($this->findOrder());
        } catch (\Throwable $e) {
            Log::warning('Steadfast return request sync failed', ['order' => $this->orderId, 'error' => $e->getMessage()]);
            session()->flash('error', 'Could not fetch the return request: ' . $e->getMessage());
            return;
        }

        if (! $request) {
            session()->flash('error', 'No return request found for this parcel on Steadfast.');
            return;
        }

        session()->flash('success', 'Return request status: ' . ucfirst((string) ($request['status'] ?? 'unknown')));
    }

    /** Order statuses in which a booked Carrybee parcel may still be cancelled. */
    private const CARRYBEE_CANCELLABLE_STATUSES = ['processing', 'shipped', 'assigned_for_delivery'];

    /** Carrybee statuses after which cancelling makes no sense. */
    private const CARRYBEE_FINAL_COURIER_STATUSES = [
        'delivered', 'partial-delivery', 'returned', 'returned-at-sorting',
        'returned-in-transit', 'returned-to-merchant', 'paid-return', 'exchange', 'paid',
    ];

    private function canCancelCarrybeeParcel(Order $order): bool
    {
        return auth()->user()->can('orders.edit')
            && $order->courier === 'carrybee'
            && ! empty($order->consignment_id)
            && in_array($order->status, self::CARRYBEE_CANCELLABLE_STATUSES, true)
            && ! in_array((string) $order->courier_status, self::CARRYBEE_FINAL_COURIER_STATUSES, true);
    }

    /**
     * Cancel the Carrybee parcel, detach the courier from the order and send it
     * back to Pending so it can be rebooked or delivered directly.
     */
    public function cancelCarrybeeParcel(string $reason = ''): void
    {
        abort_unless(auth()->user()->can('orders.edit'), 403);

        $reason = trim($reason) !== '' ? trim($reason) : 'Cancelled by merchant';

        if (mb_strlen($reason) > 200) {
            session()->flash('error', 'Cancellation reason must be 200 characters or fewer.');
            return;
        }

        $order = $this->findOrder();

        if (! $this->canCancelCarrybeeParcel($order)) {
            session()->flash('error', 'This parcel can no longer be cancelled.');
            return;
        }

        $consignmentId = (string) $order->consignment_id;

        try {
            app(CourierService::class)->carrybee()->cancelOrder($consignmentId, $reason);
        } catch (\Throwable $e) {
            Log::warning('Carrybee cancel failed', ['order' => $this->orderId, 'error' => $e->getMessage()]);
            session()->flash('error', 'Carrybee did not cancel the parcel: ' . $e->getMessage());
            return;
        }

        DB::transaction(function () use ($consignmentId, $reason) {
            $order = Order::lockForUpdate()->findOrFail($this->orderId);

            // Booking changed while we were talking to Carrybee — leave it alone.
            if ((string) $order->consignment_id !== $consignmentId) {
                return;
            }

            $order->update([
                'courier'                  => null,
                'consignment_id'           => null,
                'tracking_number'          => null,
                'tracking_url'             => null,
                'courier_status'           => null,
                'courier_delivery_fee'     => null,
                'courier_cod_fee'          => null,
                'courier_collected_amount' => null,
                'courier_payout_status'    => null,
                'courier_invoice_id'       => null,
                'courier_paid_at'          => null,
                'status'                   => 'pending',
            ]);

            OrderStatusHistory::create([
                'order_id'   => $order->id,
                'status'     => 'pending',
                'note'       => 'Carrybee parcel ' . $consignmentId . ' cancelled by admin — ' . $reason,
                'created_at' => now(),
            ]);
        });

        $this->edit_tracking_number = '';
        $this->edit_tracking_url    = '';

        session()->flash('success', 'Carrybee parcel cancelled. The order is back to Pending.');
    }

    public function syncCourierStatus(): void
    {
        $order  = $this->findOrder();
        $status = app(CourierService::class)->syncStatus($order);

        if ($status) {
            $order->update(['courier_status' => $status]);
            session()->flash('success', 'Courier status synced: ' . $status);

            $resolved = match ($order->courier) {
                'carrybee' => Order::resolveCarrybeeStatus($status) ?? Order::resolveCourierStatus($status),
                'pathao'   => Order::resolveCourierStatusFor('pathao', $status),
                default    => Order::resolveCourierStatus($status),
            };

            // A finished parcel now awaits a payout from the courier (never downgrade a paid one).
            if (in_array($resolved, ['delivered', 'returned', 'cancelled'], true) && $order->courier_payout_status !== 'paid') {
                $order->update(['courier_payout_status' => 'unpaid']);
            }

            // Guarded: booked only, never overrides manual cancel/hold, forward-only.
            $allowed = $order->courierTransitionTo($resolved);

            if ($allowed) {
                $this->updateStatus($allowed, 'Auto-updated from courier sync (' . $status . ')');
            }
        } else {
            session()->flash('error', 'Could not fetch courier status.');
        }
    }

    // ---------------------------------------------------------------
    // Helpers
    // ---------------------------------------------------------------

    public function updateTrafficSource(string $source): void
    {
        abort_unless(auth()->user()->can('orders.edit'), 403);

        if (! array_key_exists($source, \App\Services\TrafficSource::SOURCES)) {
            session()->flash('error', 'Invalid order source.');
            return;
        }

        $order = $this->findOrder();

        if ($order->traffic_source === $source) {
            return;
        }

        $old = \App\Services\TrafficSource::label($order->traffic_source);

        $order->update(['traffic_source' => $source]);

        OrderStatusHistory::create([
            'order_id'   => $order->id,
            'status'     => $order->status,
            'note'       => 'Order source changed by admin: ' . $old . ' → ' . \App\Services\TrafficSource::label($source),
            'created_at' => now(),
        ]);

        session()->flash('success', 'Order source updated.');
    }

    /**
     * The posted courier settlement line for this order (null when not settled yet,
     * or when its settlement was reversed). Includes product cost and profit.
     *
     * @return array<string, mixed>|null
     */
    private function settlementSummary(Order $order): ?array
    {
        $line = CourierSettlementLine::with('settlement')
            ->where('order_id', $order->id)
            ->where('status', 'posted')
            ->latest('id')
            ->first();

        if (! $line) {
            return null;
        }

        $delivered = collect((array) $line->delivered_items);

        $financeItems = $delivered->isEmpty()
            ? collect()
            : OrderFinanceItem::whereIn('id', $delivered->pluck('finance_item_id')->all())
                ->get(['id', 'product_name', 'unit_cost'])
                ->keyBy('id');

        $cogs  = 0.0;
        $costs = [];

        foreach ($delivered as $row) {
            $fi  = $financeItems->get((int) ($row['finance_item_id'] ?? 0));
            $qty = (int) ($row['qty'] ?? 0);

            if (! $fi || $qty <= 0) {
                continue;
            }

            $cost  = round($qty * (float) $fi->unit_cost, 2);
            $cogs += $cost;

            $costs[] = ['name' => $fi->product_name, 'qty' => $qty, 'cost' => $cost];
        }

        $othersQuery = CourierSettlementLine::where('courier_settlement_id', $line->courier_settlement_id)
            ->where('status', 'posted')
            ->where('order_id', '!=', $order->id);

        $othersTotal = (clone $othersQuery)->count();
        $others      = $othersQuery->orderBy('id')->limit(15)->get(['order_id', 'order_number']);

        $collected = (float) $line->collected_amount;
        $charges   = (float) $line->charges;
        $net       = $collected - $charges;

        return [
            'line'      => $line,
            'settlement'=> $line->settlement,
            'others'       => $others,
            'others_total' => $othersTotal,
            'collected' => $collected,
            'delivery'  => (float) $line->delivery_charge,
            'cod'       => (float) $line->cod_fee,
            'return'    => (float) $line->return_charge,
            'charges'   => $charges,
            'net'       => round($net, 2),
            'cogs'      => round($cogs, 2),
            'costs'     => $costs,
            'profit'    => round($net - $cogs, 2),
        ];
    }

    public function toggleIpMap(): void
    {
        $this->showIpMap = ! $this->showIpMap;
    }

    private function sendStatusNotification(Order $order, string $status): void
    {
        if (! $order->customer_email) {
            return;
        }

        $notificationClass = match ($status) {
            'shipped'   => OrderShippedNotification::class,
            'delivered' => OrderDeliveredNotification::class,
            default     => null,
        };

        if (! $notificationClass) {
            return;
        }

        try {
            Notification::route('mail', $order->customer_email)->notify(new $notificationClass($order));
        } catch (\Throwable $e) {
            Log::warning('Status notification failed (order page): ' . $e->getMessage());
        }
    }

    private function normalizePhone(string $phone): string
    {
        $phone = preg_replace('/[\s\-\(\)]/', '', $phone);

        if (str_starts_with($phone, '+880')) {
            $phone = '0' . substr($phone, 4);
        }

        if (str_starts_with($phone, '880') && strlen($phone) === 13) {
            $phone = '0' . substr($phone, 3);
        }

        return $phone;
    }

    // ---------------------------------------------------------------
    // Render
    // ---------------------------------------------------------------

    public function render()
    {
        $order = Order::with(['items.product', 'statusHistory', 'shippingZone', 'purchaseConfirmedBy', 'confirmedBy', 'trackingEvents'])
            ->findOrFail($this->orderId);

        // Same-customer history by phone: a quick risk signal.
        $history = null;
        if ($order->customer_phone) {
            $row = Order::where('customer_phone', $order->customer_phone)
                ->where('id', '!=', $order->id)
                ->selectRaw("count(*) as total, sum(status = 'cancelled') as cancelled, sum(status = 'returned') as returned, sum(status = 'delivered') as delivered")
                ->first();

            $history = [
                'total'     => (int) ($row->total ?? 0),
                'cancelled' => (int) ($row->cancelled ?? 0),
                'returned'  => (int) ($row->returned ?? 0),
                'delivered' => (int) ($row->delivered ?? 0),
            ];
        }

        // IP location (only when the admin asked for it; results are cached for 30 days).
        $ipGeo     = null;
        $ipVerdict = null;

        if ($this->showIpMap && $order->ip_address) {
            $geoService = app(\App\Services\IpGeolocationService::class);
            $ipGeo      = $geoService->lookup($order->ip_address);
            $ipVerdict  = ($ipGeo['status'] ?? '') === 'success' ? $geoService->compare($ipGeo, $order) : null;
        }

        // Spatie permission names, synced from config/permissions.php as 'orders.notes' / 'orders.edit'.
        $canViewNotes = auth()->user()->can('orders.notes');

        return view('livewire.admin.order-show', [
            'order'        => $order,
            'history'      => $history,
            'canViewNotes' => $canViewNotes,
            'canAddNotes'  => $canViewNotes && auth()->user()->can('orders.edit'),
            'newerId'       => Order::where('id', '>', $order->id)->orderBy('id')->value('id'),
            'olderId'       => Order::where('id', '<', $order->id)->orderByDesc('id')->value('id'),
            'statuses'      => Order::STATUS_FLOW,
            'ipGeo'         => $ipGeo,
            'ipVerdict'     => $ipVerdict,
            'orderStatuses' => Order::STATUS_META,
            'canEditItems'  => $this->canEditItems($order),
            'canOverrideConfirm' => (bool) ($order->confirmed_at && $this->mayOverrideConfirmation()),
            'staffOptions'  => ($this->showConfirmOverride && $this->mayOverrideConfirmation())
                ? $this->staffQuery()->where('id', '!=', (int) $order->confirmed_by)->orderBy('name')->get(['id', 'name'])
                : collect(),
            'settlement'    => $this->settlementSummary($order),
            'previousOrders' => $order->customer_phone
                ? Order::where('customer_phone', $order->customer_phone)
                    ->where('id', '!=', $order->id)
                    ->latest()
                    ->limit(10)
                    ->get(['id', 'order_number', 'created_at', 'status', 'total'])
                : collect(),
            'duplicates'    => app(DuplicateOrderFinder::class)->forOrder($order),
            'canCancelCarrybee' => $this->canCancelCarrybeeParcel($order),
            'returnRequest'    => app(ReturnRequestService::class)->current($order),
            'canRequestReturn' => auth()->user()->can('orders.edit')
                && app(ReturnRequestService::class)->canRequest($order),
        ]);
    }
}
