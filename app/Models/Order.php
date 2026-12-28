<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use App\Notifications\OrderDeliveredNotification;
use App\Notifications\OrderShippedNotification;
use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

class Order extends Model
{
    use LogsActivity;

    protected $fillable = [
        'user_id', 'order_number', 'customer_name', 'customer_email',
        'customer_phone', 'shipping_address', 'city', 'postal_code',
        'subtotal', 'shipping_cost', 'total', 'status',
        'payment_status', 'payment_method', 'notes',
        'shipping_zone_id', 'weight_kg', 'tracking_number', 'tracking_url',
        'fraud_status', 'fraud_score', 'fraud_data', 'fraud_checked_at',
        'courier', 'consignment_id', 'courier_status', 'fb_event_id',
        'ip_address', 'user_agent', 'is_flagged', 'flag_reasons',
        'fb_purchase_sent_at', 'purchase_confirmed_by',
        'fbc', 'fbp', 'ttclid', 'ttp', 'landing_url',
        'sales_channel', 'address_verified_at', 'warehouse_note',
        'call_confirmed_at', 'call_confirmed_by',
        'ship_after', 'hold_reason', 'previous_status',
        'courier_delivery_fee', 'courier_cod_fee', 'courier_collected_amount',
        'courier_payout_status', 'courier_invoice_id', 'courier_paid_at',
        'steadfast_check_data', 'steadfast_checked_at', 'steadfast_check_error',
        'traffic_source', 'utm_source', 'utm_medium', 'utm_campaign', 'utm_term',
        'utm_content', 'utm_id', 'fbclid', 'gclid', 'referrer_host',
        'last_touch_source', 'last_touch',
        'confirmed_by', 'confirmed_at', 'confirmed_from',
        'delivery_method', 'cancel_reason', 'device_id',
    ];

    protected $casts = [
        'subtotal'      => 'decimal:2',
        'shipping_cost' => 'decimal:2',
        'total'         => 'decimal:2',
        'fraud_data'       => 'array',
        'fraud_checked_at' => 'datetime',
        'is_flagged'    => 'boolean',
        'flag_reasons'  => 'array',
        'fb_purchase_sent_at' => 'datetime',
        'address_verified_at' => 'datetime',
        'call_confirmed_at'   => 'datetime',
        'ship_after'          => 'datetime',
        'courier_delivery_fee'     => 'decimal:2',
        'courier_cod_fee'          => 'decimal:2',
        'courier_collected_amount' => 'decimal:2',
        'courier_paid_at'          => 'datetime',
        'steadfast_check_data'     => 'array',
        'steadfast_checked_at'     => 'datetime',
        'pathao_checked_at'        => 'datetime',
        'last_touch'               => 'array',
        'confirmed_at'             => 'datetime',
        'address_ai_data'          => 'array',
        'address_ai_at'            => 'datetime',
    ];

    /**
     * Canonical status list in pipeline order — single source of truth for
     * every dropdown/filter in the admin. 'courier_auto' marks which
     * statuses courier sync is allowed to set automatically. 'pending' is
     * excluded on purpose: Steadfast (and possibly others) reports
     * "pending" to mean "not yet delivered", which is not our internal
     * "not yet booked" pending, and must never be overwritten by sync.
     */
    public const STATUS_META = [
        'pending'               => ['label' => 'Pending',               'color' => 'amber',  'courier_auto' => false],
        'scheduled'             => ['label' => 'Scheduled',              'color' => 'sky',    'courier_auto' => false],
        'on_hold'               => ['label' => 'On Hold',                'color' => 'slate',  'courier_auto' => true],
        'processing'            => ['label' => 'Processing',             'color' => 'blue',   'courier_auto' => false],
        'shipped'               => ['label' => 'Shipped',                'color' => 'indigo', 'courier_auto' => true],
        'assigned_for_delivery' => ['label' => 'Assigned for Delivery',  'color' => 'purple', 'courier_auto' => true],
        'delivered'             => ['label' => 'Delivered',              'color' => 'green',  'courier_auto' => true],
        'returning'             => ['label' => 'Returning',              'color' => 'orange', 'courier_auto' => true],
        'returned'              => ['label' => 'Returned',               'color' => 'rose',   'courier_auto' => true],
        'cancelled'             => ['label' => 'Cancelled',              'color' => 'red',    'courier_auto' => false],
        'lost'                  => ['label' => 'Lost / Damaged',         'color' => 'red',    'courier_auto' => false],
    ];

    /** @var string[] Same keys as STATUS_META — for places that just need the ordered list. */
    public const STATUS_FLOW = [
        'pending', 'scheduled', 'on_hold', 'processing', 'shipped',
        'assigned_for_delivery', 'delivered', 'returning', 'returned', 'cancelled', 'lost',
    ];

    /**
     * Maps a raw courier_status string to one of our internal statuses using
     * config('courier_status_map'). Returns null — meaning "leave the
     * current status alone" — when nothing matches confidently, so an
     * unrecognized or ambiguous courier string never wrongly moves an
     * order. This method can never return 'pending' (see STATUS_META doc).
     */
    public static function resolveCourierStatus(?string $rawStatus): ?string
    {
        if (! $rawStatus) {
            return null;
        }

        // Steadfast "*_approval_pending" (delivered/cancelled/partial/unknown) is only the
        // rider's word until the accounts team confirms it. Never move the order on it;
        // the badge still shows it, and the confirmed status moves the order later.
        if (stripos($rawStatus, 'approval_pending') !== false) {
            return null;
        }

        $map = config('courier_status_map', []);

        // Priority matters: final/specific states are checked before
        // general/in-progress ones, so text matching both "returned" and
        // "returning" resolves to the final "returned" state.
        $priority = ['returned', 'returning', 'delivered', 'assigned_for_delivery', 'on_hold', 'cancelled'];

        foreach ($priority as $status) {
            foreach (($map[$status] ?? []) as $pattern) {
                if ($pattern !== '' && @preg_match('/' . $pattern . '/i', $rawStatus)) {
                    return $status;
                }
            }
        }

        return null;
    }

    /**
     * Courier-aware version of resolveCourierStatus(). Steadfast's "pending" means the
     * booked parcel has been received and is in progress, so for Steadfast ONLY it
     * resolves to "shipped". Every other courier/status goes through the config map.
     * Still guarded by courierTransitionTo() (booked, forward-only, never overrides
     * manual cancel/hold).
     */
    public static function resolveCourierStatusFor(?string $courier, ?string $rawStatus): ?string
    {
        if ($courier === 'pathao') {
            return app(\App\Services\PathaoStatusService::class)->internalStatus($rawStatus);
        }

        if ($courier === 'steadfast' && strtolower(trim((string) $rawStatus)) === 'pending') {
            return 'shipped';
        }

        return self::resolveCourierStatus($rawStatus);
    }

    /**
     * Progress order for courier-driven statuses. A courier event may only move an
     * order to a HIGHER rank, so a late "received at warehouse" message can never
     * drag a returning parcel back to shipped. 'pending' / 'on_hold' / 'cancelled'
     * are intentionally absent as targets — they are never set by a courier.
     */
    public const COURIER_STATUS_RANK = [
        'pending'               => 0,
        'processing'            => 1,
        'shipped'               => 2,
        'assigned_for_delivery' => 3,
        'returning'             => 4,
        'returned'              => 5,
        'delivered'             => 5,
    ];

    /** Statuses a courier event is allowed to change. Everything else is manual/final. */
    public const COURIER_MUTABLE_STATUSES = [
        'pending', 'processing', 'shipped', 'assigned_for_delivery', 'returning',
    ];

    /**
     * Maps one Steadfast tracking message (e.g. "Assigned to rider.") to an internal
     * status using config('courier_status_map.steadfast_tracking'). Rider notes are
     * free text and are ignored. Returns null when nothing matches.
     */
    public static function resolveSteadfastTracking(?string $message): ?string
    {
        $message = trim((string) $message);

        if ($message === '' || preg_match('/^rider\s*note/i', $message) === 1) {
            return null;
        }

        $map = config('courier_status_map.steadfast_tracking', []);

        foreach (['returned', 'returning', 'assigned_for_delivery', 'shipped'] as $status) {
            foreach (($map[$status] ?? []) as $pattern) {
                if ($pattern !== '' && @preg_match('/' . $pattern . '/i', $message) === 1) {
                    return $status;
                }
            }
        }

        return null;
    }

    /**
     * Carrybee event / transfer_status (normalised: no "order." prefix, hyphenated,
     * lowercase) => internal status. Events not listed (pickup-*, delivery-on-hold,
     * delivery-failed, exchange, paid...) never move the order status.
     */
    public const CARRYBEE_STATUS_MAP = [
        'picked'                          => 'shipped',
        'at-the-sorting-hub'              => 'shipped',
        'on-the-way-to-central-warehouse' => 'shipped',
        'at-central-warehouse'            => 'shipped',
        'in-transit'                      => 'shipped',
        'received-at-last-mile-hub'       => 'shipped',
        'assigned-for-delivery'           => 'assigned_for_delivery',
        'delivered'                       => 'delivered',
        'partial-delivery'                => 'delivered',
        'returned'                        => 'returning',
        'returned-at-sorting'             => 'returning',
        'returned-in-transit'             => 'returning',
        'returned-to-merchant'            => 'returned',
        'paid-return'                     => 'returned',
    ];

    /**
     * Maps a Carrybee webhook event ("order.in-transit") or order-details
     * transfer_status ("In Transit") to an internal status. Null = leave alone.
     */
    public static function resolveCarrybeeStatus(?string $value): ?string
    {
        $key = strtolower(trim((string) $value));

        if ($key === '') {
            return null;
        }

        $key = preg_replace('/^order\./', '', $key);
        $key = trim((string) preg_replace('/[\s_]+/', '-', $key), '-');

        return self::CARRYBEE_STATUS_MAP[$key] ?? null;
    }

    /**
     * The single guard for every courier-driven status change (webhook, manual
     * sync, bulk sync). Returns the status to apply, or null to leave the order alone.
     * Requires a booked parcel, never touches manual/final statuses, forward-only.
     */
    public function courierTransitionTo(?string $resolved): ?string
    {
        if (! $resolved || ! $this->courier || ! $this->consignment_id) {
            return null;
        }

        if (! in_array($this->status, self::COURIER_MUTABLE_STATUSES, true)) {
            return null;
        }

        $newRank = self::COURIER_STATUS_RANK[$resolved] ?? null;

        if ($newRank === null) {
            return null;
        }

        $currentRank = self::COURIER_STATUS_RANK[$this->status] ?? 0;

        return $newRank > $currentRank ? $resolved : null;
    }

    /**
     * Applies a synced courier status: guarded by courierTransitionTo(), writes the
     * history line and emails the customer. An automatic Steadfast "shipped" sends
     * no email. Returns the new status, or null when the order was left alone.
     */
    public function applyCourierTransition(?string $resolved, string $note): ?string
    {
        $newStatus = DB::transaction(function () use ($resolved, $note) {
            // Row lock: a webhook and a button click cannot apply the same move twice.
            $locked    = static::lockForUpdate()->findOrFail($this->id);
            $newStatus = $locked->courierTransitionTo($resolved);

            if (! $newStatus) {
                return null;
            }

            $locked->update(['status' => $newStatus, 'cancel_reason' => null]);

            OrderStatusHistory::create([
                'order_id'   => $locked->id,
                'status'     => $newStatus,
                'note'       => $note,
                'created_at' => now(),
            ]);

            return $newStatus;
        });

        if (! $newStatus) {
            return null;
        }

        $this->refresh();

        $notificationClass = match (true) {
            $newStatus === 'delivered'                                => OrderDeliveredNotification::class,
            $newStatus === 'shipped' && $this->courier !== 'steadfast' => OrderShippedNotification::class,
            default                                                   => null,
        };

        if ($notificationClass && $this->customer_email) {
            try {
                Notification::route('mail', $this->customer_email)->notify(new $notificationClass($this));
            } catch (\Throwable $e) {
                Log::warning('Courier status email failed for order ' . $this->id . ': ' . $e->getMessage());
            }
        }

        return $newStatus;
    }

    /** Statuses that count as "confirming" when a person moves the order to Processing. */
    public const CONFIRMABLE_FROM = ['pending', 'on_hold', 'scheduled'];

    public function confirmedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'confirmed_by');
    }

    /**
     * Runs inside the "updating" event. Records the FIRST confirmation only and
     * never overwrites it. Courier webhooks, sync and queue jobs have no logged-in
     * user, so they are ignored automatically.
     */
    protected function captureConfirmation(): void
    {
        if (! $this->isDirty('status') || $this->status !== 'processing') {
            return;
        }

        if ($this->confirmed_at) {
            return;
        }

        $from = $this->getOriginal('status');

        if (! in_array($from, self::CONFIRMABLE_FROM, true)) {
            return;
        }

        $userId = auth()->id();

        if (! $userId) {
            return;
        }

        $this->confirmed_by   = (int) $userId;
        $this->confirmed_at   = now();
        $this->confirmed_from = $from;
    }

    /**
     * Runs inside the "updated" event. Writes the Internal Note only when this very
     * save recorded the confirmation. Created directly (no notification service), so
     * the team is not notified on every confirmation. A failure here never breaks the status change.
     */
    protected function writeConfirmationNote(): void
    {
        if (! $this->wasChanged('confirmed_at') || ! $this->confirmed_at || ! $this->confirmed_by) {
            return;
        }

        try {
            $name      = auth()->user()?->name ?? 'Admin';
            $fromLabel = self::STATUS_META[$this->confirmed_from]['label'] ?? (string) $this->confirmed_from;

            OrderNote::create([
                'order_id' => $this->id,
                'user_id'  => $this->confirmed_by,
                'body'     => "✅ Order confirmed by {$name} ({$fromLabel} → Processing)",
            ]);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Order confirmation note failed: ' . $e->getMessage());
        }
    }

    /** Returns a valid Y-m-d string or null, so tampered URL values never throw. */
    public static function cleanDate($value): ?string
    {
        $value = trim((string) $value);

        if (! preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $value, $m)) {
            return null;
        }

        return checkdate((int) $m[2], (int) $m[3], (int) $m[1]) ? $value : null;
    }

    /**
     * Shared by the Livewire list, the mobile API and the report page.
     * $by: '' = anyone, 'none' = no confirmation recorded, or a user id.
     * Dates are inclusive Dhaka calendar days.
     */
    public function scopeConfirmationFilter($query, $by = null, $from = null, $to = null)
    {
        $by = trim((string) $by);

        [$start, $end] = self::dhakaBounds(self::cleanDate($from), self::cleanDate($to));

        return $query
            ->when($by === 'none', fn ($q) => $q->whereNull('confirmed_at'))
            ->when($by !== '' && ctype_digit($by), fn ($q) => $q->where('confirmed_by', (int) $by))
            ->when($start, fn ($q) => $q->where('confirmed_at', '>=', $start))
            ->when($end, fn ($q) => $q->where('confirmed_at', '<=', $end));
    }

    public function scopeScheduled($query)
    {
        return $query->where('status', 'scheduled');
    }

    public function scopeReadyToRelease($query)
    {
        return $query->where('status', 'scheduled')
            ->whereNotNull('ship_after')
            ->where('ship_after', '<=', now());
    }

    public function scopeOnHold($query)
    {
        return $query->where('status', 'on_hold');
    }

    /** Delivered by our own team — no courier is booked for this order. */
    public const DELIVERY_DIRECT = 'direct';

    public function isDirectDelivery(): bool
    {
        return $this->delivery_method === self::DELIVERY_DIRECT;
    }

    public function scopeDirectDelivery($query)
    {
        return $query->where('delivery_method', self::DELIVERY_DIRECT);
    }

    /**
     * How the courier column should read in lists:
     *  booked   – a courier parcel exists
     *  direct   – explicitly set to Direct Delivery
     *  unbooked – still open and needs a courier / direct decision
     *  none     – finished or cancelled with no courier (e.g. older orders)
     */
    public function getCourierStateAttribute(): string
    {
        if ($this->courier) {
            return 'booked';
        }

        if ($this->isDirectDelivery()) {
            return 'direct';
        }

        return in_array($this->status, ['pending', 'scheduled', 'on_hold', 'processing'], true)
            ? 'unbooked'
            : 'none';
    }

    // Auto-generate order number: {prefix}{YY}{MM}{6-digit random}
    // e.g. order_prefix "LS" placed in Sep 2026 -> LS2609483027
    protected static function booted(): void
    {
        // Normalised phone for repeat-order matching, whichever path saves the order.
        static::saving(function (Order $order) {
            if (! $order->exists || $order->isDirty('customer_phone')) {
                $order->phone_key = \App\Services\RepeatOrderGuard::phoneKey($order->customer_phone);
            }
        });

        // Confirmation: first time a logged-in person moves the order into Processing.
        static::updating(function (Order $order) {
            $order->captureConfirmation();
        });

        static::updated(function (Order $order) {
            $order->writeConfirmationNote();
        });

        static::creating(function ($order) {
            if (! $order->order_number) {
                $order->order_number = static::generateOrderNumber();
            }
        });

        // A saved Pathao rating belongs to the old number.
        static::updating(function (Order $order) {
            if (! $order->isDirty('customer_phone')) {
                return;
            }

            $old = \App\Support\BdPhone::normalize($order->getOriginal('customer_phone'));
            $new = \App\Support\BdPhone::normalize($order->customer_phone);

            if ($old !== $new) {
                $order->pathao_rating      = null;
                $order->pathao_checked_at  = null;
                $order->pathao_check_error = null;
            }
        });

        // Pathao customer rating (display only). Never breaks order placement.
        static::created(function (Order $order) {
            if (! $order->customer_phone) {
                return;
            }

            try {
                \App\Jobs\CheckPathaoCustomerRating::dispatch($order->id)->afterCommit();
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('Could not queue Pathao rating check: ' . $e->getMessage());
            }
        });

        // Telegram alert. The delay lets order items and courier checks finish first.
        static::created(function (Order $order) {
            try {
                if (app(\App\Services\TelegramService::class)->isEnabled()) {
                    \App\Jobs\SendTelegramNewOrder::dispatch($order->id)
                        ->delay(now()->addSeconds(45))
                        ->afterCommit();
                }
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('Could not queue Telegram alert: ' . $e->getMessage());
            }
        });

        // AI address suggestion for every new order; does nothing when switched off.
        static::created(function (Order $order) {
            app(\App\Services\AddressAiService::class)->queue($order);
        });

        // Look up the customer's Steadfast delivery history (display only).
        // Wrapped so a queue problem can never break order placement.
        static::created(function ($order) {
            if (! $order->customer_phone) {
                return;
            }

            try {
                \App\Jobs\CheckSteadfastCourierHistory::dispatch($order->id)->afterCommit();
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('Could not queue Steadfast history check: ' . $e->getMessage());
            }
        });
    }

    public static function generateOrderNumber(): string
    {
        $prefix = strtoupper((string) \App\Models\Setting::get('order_prefix', 'ORD'));
        $yearMonth = now()->format('ym'); // e.g. "2609" for Sep 2026

        do {
            $random = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
            $candidate = $prefix . $yearMonth . $random;
        } while (static::where('order_number', $candidate)->exists());

        return $candidate;
    }

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()
            ->logOnly([
                'order_number', 'customer_name', 'customer_phone',
                'status', 'payment_status', 'payment_method', 'total',
                'tracking_number', 'courier', 'courier_status', 'consignment_id',
                'fraud_status', 'is_flagged', 'hold_reason', 'delivery_method', 'cancel_reason',
                'traffic_source',
            ])
            ->logOnlyDirty()
            ->dontSubmitEmptyLogs()
            ->useLogName('order');
    }
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function adjustments(): HasMany
    {
        return $this->hasMany(OrderAdjustment::class)->latest('id');
    }

    // Named internalNotes() (not notes()) because 'notes' is already a column
    // on this model (the customer-facing order note) — a same-named relation
    // method would be shadowed by that column and silently return null.
    public function internalNotes(): \Illuminate\Database\Eloquent\Relations\HasMany
    {
        return $this->hasMany(OrderNote::class)->latest('created_at');
    }

    public function statusHistory(): HasMany
    {
        return $this->hasMany(OrderStatusHistory::class)->orderBy('created_at');
    }

    public function trackingEvents(): HasMany
    {
        return $this->hasMany(CourierTrackingEvent::class)->orderBy('event_at');
    }

    /** Newest tracking message, eager-loaded by the orders list (no N+1). */
    public function latestTrackingEvent(): \Illuminate\Database\Eloquent\Relations\HasOne
    {
        return $this->hasOne(CourierTrackingEvent::class)
            ->ofMany(['event_at' => 'max', 'id' => 'max']);
    }
    public function shippingZone(): BelongsTo
    {
        return $this->belongsTo(ShippingZone::class);
    }

    public function purchaseConfirmedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'purchase_confirmed_by');
    }

    public function callConfirmedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'call_confirmed_by');
    }

    /**
     * Parcel weight in grams for courier booking: sum of (product weight × quantity).
     * Falls back to the order's stored weight_kg when no item has a weight set,
     * so products without a weight behave exactly as before.
     * Clamped to Carrybee's allowed range (1–25,000 g).
     */
    public function calculateParcelWeightGrams(): int
    {
        $this->loadMissing('items.product');

        $grams = $this->items->sum(
            fn ($item) => (int) ($item->product?->weight_grams ?? 0) * (int) $item->quantity
        );

        if ($grams <= 0) {
            $grams = (int) round(((float) ($this->weight_kg ?: 1.0)) * 1000);
        }

        return max(1, min(25000, (int) $grams));
    }

    /**
     * Marks a COD order paid because the money has actually reached us
     * (settlement posted / courier payout paid). Only touches unpaid COD
     * orders, never overrides "refunded". Leaves a history line that
     * revertPaidByCourierPayout() uses to undo exactly this change.
     */
    public function markPaidByCourierPayout(string $source): bool
    {
        if ($this->payment_method !== 'cod' || $this->payment_status !== 'unpaid') {
            return false;
        }

        $this->update(['payment_status' => 'paid']);

        OrderStatusHistory::create([
            'order_id'   => $this->id,
            'status'     => $this->status,
            'note'       => 'Payment marked paid: ' . $source,
            'created_at' => now(),
        ]);

        return true;
    }

    /**
     * Undo markPaidByCourierPayout() for the same $source, but only if that call
     * is what marked the order paid (never undoes a manual or other-source payment).
     */
    public function revertPaidByCourierPayout(string $source): bool
    {
        if ($this->payment_status !== 'paid') {
            return false;
        }

        $markedBySource = OrderStatusHistory::where('order_id', $this->id)
            ->where('note', 'Payment marked paid: ' . $source)
            ->exists();

        if (! $markedBySource) {
            return false;
        }

        $this->update(['payment_status' => 'unpaid']);

        OrderStatusHistory::create([
            'order_id'   => $this->id,
            'status'     => $this->status,
            'note'       => 'Payment reverted to unpaid: ' . $source . ' was reversed',
            'created_at' => now(),
        ]);

        return true;
    }

    public const COURIER_NOTE_MAX = 500;

    /** Joins notes with " | " and drops blanks and repeats. */
    public static function mergeCourierNotes(?string ...$notes): string
    {
        $parts = [];

        foreach ($notes as $note) {
            foreach (explode('|', (string) $note) as $part) {
                $part = trim((string) preg_replace('/\s+/u', ' ', $part));

                if ($part !== '') {
                    $parts[mb_strtolower($part)] ??= $part;
                }
            }
        }

        return implode(' | ', $parts);
    }

    /** The saved rules of the products in this parcel. */
    public function productCourierNote(): string
    {
        $this->loadMissing('items.product');

        return self::mergeCourierNotes(
            ...$this->items->map(fn ($item) => $item->product?->courier_note)->values()->all()
        );
    }

    /** What the courier receives: the order note (or $base) plus product rules. */
    public function courierNote(?string $base = null): string
    {
        return \Illuminate\Support\Str::limit(
            self::mergeCourierNotes($base ?? $this->notes, $this->productCourierNote()),
            self::COURIER_NOTE_MAX,
            ''
        );
    }

    public function scopeFlagged($query)
    {
        return $query->where('is_flagged', true);
    }

    /**
     * This customer's other Pathao parcels from OUR shop, matched by phone.
     * Pathao does not give us its own delivery counts. Null = no usable phone.
     *
     * @return array{total: int, delivered: int, returned: int, other: int, success_ratio: ?int}|null
     */
    public function pathaoShopHistory(): ?array
    {
        if (! $this->phone_key) {
            return null;
        }

        $counts = static::query()
            ->where('phone_key', $this->phone_key)
            ->whereKeyNot($this->getKey())
            ->where('courier', 'pathao')
            ->whereNotNull('consignment_id')
            ->toBase()
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $total     = (int) $counts->sum();
        $delivered = (int) $counts->get('delivered', 0);
        $returned  = (int) $counts->get('returning', 0) + (int) $counts->get('returned', 0);
        $finished  = $delivered + $returned;

        return [
            'total'         => $total,
            'delivered'     => $delivered,
            'returned'      => $returned,
            'other'         => $total - $finished,
            'success_ratio' => $finished > 0 ? (int) round(($delivered / $finished) * 100) : null,
        ];
    }

    /**
     * Converts inclusive Dhaka calendar dates (Y-m-d) into exact start/end-of-day
     * bounds expressed in the app timezone, so range filters follow Dhaka days
     * regardless of config('app.timezone'). Either bound may be null (open-ended).
     *
     * @return array{0: ?\Illuminate\Support\Carbon, 1: ?\Illuminate\Support\Carbon}
     */
    public static function dhakaBounds(?string $start, ?string $end): array
    {
        $tz = config('app.timezone');

        $from = $start
            ? \Illuminate\Support\Carbon::parse($start, 'Asia/Dhaka')->startOfDay()->setTimezone($tz)
            : null;

        $to = $end
            ? \Illuminate\Support\Carbon::parse($end, 'Asia/Dhaka')->endOfDay()->setTimezone($tz)
            : null;

        return [$from, $to];
    }

    /**
     * Shared list-filtering logic for the admin order list — used by the
     * mobile API (Api\Admin\OrderController::index()) and available for
     * the web Livewire component to adopt later, so filter behavior can
     * never drift between surfaces. Filters map 1:1 to Orders::$search,
     * $statusFilter, $flaggedOnly, $methodFilter, $courierFilter,
     * $channelFilter, $dateStart, $dateEnd, $orderLimitFilter.
     */
    public function scopeAdminFilter($query, array $filters = [])
    {
        return $query
            ->when($filters['search'] ?? null, fn ($q, $search) =>
                $q->where(fn ($q2) =>
                    $q2->where('order_number', 'like', "%{$search}%")
                       ->orWhere('customer_name', 'like', "%{$search}%")
                       ->orWhere('customer_email', 'like', "%{$search}%")
                       ->orWhere('customer_phone', 'like', "%{$search}%")
                )
            )
            ->when($filters['status'] ?? null, fn ($q, $status) => $q->where('status', $status))
            ->when($filters['flagged'] ?? null, fn ($q) => $q->where('is_flagged', true))
            ->when($filters['method'] ?? null, fn ($q, $method) => $q->where('payment_method', $method))
            ->when($filters['courier'] ?? null, fn ($q, $courier) => $courier === self::DELIVERY_DIRECT
                ? $q->where('delivery_method', self::DELIVERY_DIRECT)
                : $q->where('courier', $courier))
            ->when($filters['channel'] ?? null, fn ($q, $channel) => $q->where('sales_channel', $channel))
            ->when($filters['source'] ?? null, fn ($q, $source) => $source === 'unknown'
                ? $q->whereNull('traffic_source')
                : $q->where('traffic_source', $source))
            ->confirmationFilter($filters['confirmed_by'] ?? null, $filters['confirmed_from'] ?? null, $filters['confirmed_to'] ?? null)
            ->when($filters['date_start'] ?? null, fn ($q, $date) => $q->whereDate('created_at', '>=', $date))
            ->when($filters['date_end'] ?? null, fn ($q, $date) => $q->whereDate('created_at', '<=', $date))
            ->when($filters['created_from'] ?? null, fn ($q, $from) => $q->where('created_at', '>=', $from))
            ->when($filters['created_to'] ?? null, fn ($q, $to) => $q->where('created_at', '<=', $to))
            ->when($filters['order_limit'] ?? null, function ($q) use ($filters) {
                match ($filters['order_limit']) {
                    'lt500'     => $q->where('total', '<', 500),
                    '500-1000'  => $q->whereBetween('total', [500, 1000]),
                    '1000-5000' => $q->whereBetween('total', [1000, 5000]),
                    'gt5000'    => $q->where('total', '>', 5000),
                    default     => null,
                };
            });
    }

    /**
     * "Needs booking" row highlight (design: amber row + "Verify Phone" tag) —
     * pending, COD, not yet booked with a courier, and address not yet verified.
     */
    public function scopeNeedsAttention($query)
    {
        return $query->where('status', 'pending')
            ->where('payment_method', 'cod')
            ->whereNull('courier')
            ->whereNull('delivery_method');
    }

    public function getNeedsAttentionAttribute(): bool
    {
        return $this->status === 'pending'
            && $this->payment_method === 'cod'
            && ! $this->courier
            && ! $this->isDirectDelivery();
    }

    /**
     * "1st", "2nd", "3rd", "4th"... — used for the "Nth order" badge.
     * Framework-independent (Str::ordinal() doesn't exist; Number::ordinal()
     * is Laravel 9.32+ only), so implemented directly here.
     */
    public static function ordinal(int $number): string
    {
        if (in_array($number % 100, [11, 12, 13], true)) {
            return $number . 'th';
        }

        return $number . match ($number % 10) {
            1       => 'st',
            2       => 'nd',
            3       => 'rd',
            default => 'th',
        };
    }

    /**
     * Human label for the sales-channel badge shown in the orders table.
     */
    public function getSalesChannelLabelAttribute(): string
    {
        return match ($this->sales_channel) {
            'facebook_shop' => 'Facebook Shop',
            'manual'        => 'Manual Order',
            default         => 'Online Store',
        };
    }

    /**
     * Best-guess channel at creation time when not explicitly set:
     * fbc/fbp/landing_url present → Facebook Shop, otherwise Online Store.
     * Manual orders set 'manual' explicitly in Orders::icSubmit(), so this
     * is only used as a fallback resolver (e.g. for a future backfill command).
     */
    public function resolveSalesChannel(): string
    {
        if ($this->fbc || $this->fbp) {
            return 'facebook_shop';
        }

        return 'online_store';
    }

    /**
     * Courier suggested for this order's shipping zone (design: "Suggested: Pathao Express").
     * Falls back to a global default when the zone has none configured.
     */
    public function suggestedCourier(): ?string
    {
        return $this->shippingZone?->default_courier ?? config('courier.default', 'steadfast');
    }

    public function getTrafficSourceLabelAttribute(): string
    {
        return \App\Services\TrafficSource::label($this->traffic_source);
    }

    public function getStatusColorAttribute(): string
    {
        return self::STATUS_META[$this->status]['color'] ?? 'gray';
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUS_META[$this->status]['label'] ?? ucfirst(str_replace('_', ' ', (string) $this->status));
    }

    public function getPaymentColorAttribute(): string
    {
        return match($this->payment_status) {
            'paid'     => 'green',
            'unpaid'   => 'red',
            'refunded' => 'yellow',
            default    => 'gray',
        };
    }
}
