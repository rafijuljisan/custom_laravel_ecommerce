<?php

namespace App\Services;

use App\Models\IncompleteOrder;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatusHistory;
use App\Models\Product;
use App\Models\ShippingZone;
use App\Models\User;
use App\Notifications\NewOrderNotification;
use App\Notifications\OrderPlacedNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;

/**
 * Admin-side order creation, used by the mobile API:
 *  - confirm an incomplete order (phone-confirmed) -> real order
 *  - create a manual order from scratch
 *
 * Mirrors Livewire Orders::icSubmit() step by step.
 */
class AdminOrderCreationService
{
    /**
     * @param  array<int, array<string, mixed>> $items
     * @return array<int, array{product_id: ?int, name: string, variant: ?string, price: float, quantity: int, is_free_shipping: bool}>
     */
    public function normalizeItems(array $items): array
    {
        $ids      = collect($items)->pluck('product_id')->filter()->unique()->all();
        $products = empty($ids) ? collect() : Product::whereIn('id', $ids)->get()->keyBy('id');

        return array_values(array_map(function ($item) use ($products) {
            $product = ! empty($item['product_id']) ? $products->get((int) $item['product_id']) : null;

            $name = trim((string) ($item['name'] ?? ''));
            if ($name === '') {
                $name = $product?->name ?? 'Unknown product';
            }

            return [
                'product_id'       => $product?->id,
                'name'             => $name,
                'variant'          => ! empty($item['variant']) ? (string) $item['variant'] : null,
                'price'            => round((float) $item['price'], 2),
                'quantity'         => (int) $item['quantity'],
                'is_free_shipping' => (bool) ($product?->is_free_shipping ?? false),
            ];
        }, $items));
    }

    public function subtotal(array $normalizedItems): float
    {
        return round(
            collect($normalizedItems)->sum(fn ($i) => $i['price'] * $i['quantity']),
            2
        );
    }

    /**
     * Same rule as Orders::icRecalculateShipping(): free when every item is
     * individually free-shipping, or the zone's free_above threshold is met.
     */
    public function quoteShipping(int $zoneId, array $items): float
    {
        $zone = ShippingZone::find($zoneId);

        if (! $zone) {
            return 0.0;
        }

        $items     = $this->normalizeItems($items);
        $forceFree = ! empty($items) && collect($items)->every(fn ($i) => $i['is_free_shipping']);

        return round($zone->calculateCharge($this->subtotal($items), 1.0, $forceFree), 2);
    }

    /**
     * @param  array<string, mixed> $data  validated AdminOrderPayloadRequest data
     * @return array{order: Order, message: string, warnings: array<int, string>, purchase_sent: bool}
     *
     * @throws \DomainException when the incomplete order was already converted
     */
    public function create(array $data, ?IncompleteOrder $incomplete, User $admin): array
    {
        $items    = $this->normalizeItems($data['items']);
        $subtotal = $this->subtotal($items);
        $shipping = round((float) $data['shipping_cost'], 2);
        $discount = round((float) ($data['discount'] ?? 0), 2);
        $total    = max(0, round($subtotal + $shipping - $discount, 2));

        $customer = [
            'name'    => trim($data['name']),
            'phone'   => $data['phone'],
            'email'   => ! empty($data['email']) ? $data['email'] : null,
            'address' => $data['address'],
            'city'    => ! empty($data['city']) ? $data['city'] : null,
            'postal'  => ! empty($data['postal']) ? $data['postal'] : null,
            'notes'   => ! empty($data['notes']) ? $data['notes'] : null,
        ];

        $paymentMethod = $data['payment_method'];
        $zoneId        = ! empty($data['zone_id']) ? (int) $data['zone_id'] : null;
        $manualSource  = $data['traffic_source'] ?? null;

        // Never fall back to the admin's id: the logged-in user is the ADMIN, not the buyer.
        $customerId = $this->resolveCustomerId($customer);

        [$order, $io] = DB::transaction(function () use (
            $incomplete, $items, $subtotal, $shipping, $total, $customer, $paymentMethod, $zoneId, $customerId, $manualSource
        ) {
            $io = null;

            if ($incomplete) {
                // Row lock: a double tap / second device blocks here, then sees
                // status = recovered and exits instead of creating a duplicate order.
                $io = IncompleteOrder::lockForUpdate()->findOrFail($incomplete->id);

                if ($io->status === 'recovered') {
                    throw new \DomainException('This incomplete order was already converted into an order.');
                }
            }

            $order = Order::create([
                'user_id'          => $customerId,
                'fb_event_id'      => (string) Str::uuid(),
                // Attribution comes from the CUSTOMER's session (incomplete order only).
                'fbc'              => $io?->fbc,
                'fbp'              => $io?->fbp,
                'ttclid'           => $io?->ttclid,
                'ttp'              => $io?->ttp,
                'landing_url'      => $io ? ($io->landing_url ?: $this->fallbackUrl($io)) : route('home'),
                'customer_name'    => $customer['name'],
                'customer_email'   => $customer['email'],
                'customer_phone'   => $customer['phone'],
                'shipping_address' => $customer['address'],
                'city'             => $customer['city'],
                'postal_code'      => $customer['postal'],
                'shipping_zone_id' => $zoneId,
                'weight_kg'        => 1.0,
                'subtotal'         => $subtotal,
                'shipping_cost'    => $shipping,
                'total'            => $total,
                'payment_method'   => $paymentMethod,
                'payment_status'   => $paymentMethod === 'cod' ? 'unpaid' : 'paid',
                'status'           => 'pending',
                'notes'            => $customer['notes'],
                // Manual orders: null on purpose, so the admin's IP never counts
                // toward the "too many orders from this IP" fraud flag.
                'ip_address'       => $io?->ip_address,
                'user_agent'       => $io?->user_agent ? mb_substr($io->user_agent, 0, 255) : null,
                ...($io ? TrafficSource::fromIncomplete($io) : TrafficSource::forManual($manualSource)),
            ]);

            foreach ($items as $item) {
                OrderItem::create([
                    'order_id'     => $order->id,
                    'product_id'   => $item['product_id'],
                    'product_name' => $item['name'],
                    'variant_name' => $item['variant'],
                    'quantity'     => $item['quantity'],
                    'unit_price'   => $item['price'],
                    'subtotal'     => round($item['price'] * $item['quantity'], 2),
                ]);
            }

            OrderStatusHistory::create([
                'order_id'   => $order->id,
                'status'     => 'pending',
                'note'       => $io
                    ? 'Confirmed by phone and created from incomplete order by admin (mobile app)'
                    : 'Order created manually by admin (mobile app)',
                'created_at' => now(),
            ]);

            $io?->update(['status' => 'recovered']);

            return [$order, $io];
        });

        // ── Everything below runs AFTER commit; none of it may undo the order ──

        $this->runFraudCheck($order);
        $blacklisted = $this->runFraudGuard($order, $io);

        $order->load('items');

        $this->sendNotifications($order, $admin);

        return $this->finish($order, $io, $blacklisted, $admin);
    }

    private function finish(Order $order, ?IncompleteOrder $io, bool $blacklisted, User $admin): array
    {
        $label    = $order->order_number ?? $order->id;
        $warnings = [];

        // Manual order: no Meta Purchase (no ad attribution available).
        if (! $io) {
            try {
                app(IncompleteOrderService::class)->markRecovered($order->customer_phone);
            } catch (\Throwable $e) {
                Log::warning('markRecovered skipped (manual order, API): ' . $e->getMessage());
            }

            if ($blacklisted) {
                $warnings[] = 'This phone number is blacklisted, so the order was flagged for review.';
            }

            return [
                'order'         => $order,
                'message'       => "Order #{$label} created. To send the Purchase event to Meta, use \"Confirm Purchase\" on the order.",
                'warnings'      => $warnings,
                'purchase_sent' => false,
            ];
        }

        // Incomplete order: Purchase fires automatically (admin verified by phone),
        // skipped for blacklisted phones so they can't pollute ad optimization.
        $purchaseSent = false;

        if (! $blacklisted) {
            try {
                AnalyticsService::trackPurchase($order->fresh('items'), force: false, confirmedByUserId: $admin->id);
                $purchaseSent = true;
            } catch (\Throwable $e) {
                Log::error('Purchase event failed (incomplete confirm, API)', [
                    'order' => $order->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        if ($blacklisted) {
            $warnings[] = 'Purchase event NOT sent: this phone number is blacklisted. Review the order, then use "Confirm Purchase" if it is genuine.';
        } elseif (! $purchaseSent) {
            $warnings[] = 'Order created, but the Purchase event failed to send. Check or resend it from the order.';
        }

        return [
            'order'         => $order,
            'message'       => "Order #{$label} created from incomplete order." . ($purchaseSent ? ' Purchase event sent to Meta.' : ''),
            'warnings'      => $warnings,
            'purchase_sent' => $purchaseSent,
        ];
    }

    private function runFraudCheck(Order $order): void
    {
        try {
            $fraud = app(FraudCheckService::class)->check($order->customer_phone);

            $order->update([
                'fraud_status'     => $fraud['status'],
                'fraud_score'      => $fraud['score'],
                'fraud_data'       => $fraud['raw'],
                'fraud_checked_at' => now(),
            ]);
        } catch (\Throwable $e) {
            Log::warning('Fraud check skipped (admin order, API): ' . $e->getMessage());
        }
    }

    /** Flag-only: IP limit / duplicate / blacklist. Returns true when the phone is blacklisted. */
    private function runFraudGuard(Order $order, ?IncompleteOrder $io): bool
    {
        try {
            $guard = app(OrderFraudGuardService::class)->evaluate([
                'phone'            => $order->customer_phone,
                'address'          => $order->shipping_address,
                'ip'               => (string) ($io->ip_address ?? ''),
                'exclude_order_id' => $order->id,
            ]);

            if ($guard['flagged']) {
                $order->update([
                    'is_flagged'   => true,
                    'flag_reasons' => $guard['reasons'],
                ]);
            }

            return (bool) $guard['blacklisted'];
        } catch (\Throwable $e) {
            Log::warning('Order fraud guard skipped (admin order, API): ' . $e->getMessage());

            return false;
        }
    }

    private function sendNotifications(Order $order, User $admin): void
    {
        try {
            if ($order->customer_email) {
                Notification::route('mail', $order->customer_email)
                    ->notify(new OrderPlacedNotification($order));
            }

            User::where('is_admin', true)
                ->where('id', '!=', $admin->id)
                ->get()
                ->each(fn ($other) => $other->notify(new NewOrderNotification($order)));
        } catch (\Throwable $e) {
            Log::warning('Notifications skipped (admin order, API): ' . $e->getMessage());
        }
    }

    private function resolveCustomerId(array $customer): ?int
    {
        try {
            $resolver   = app(CustomerResolverService::class);
            $resolution = $resolver->resolve($customer['name'], $customer['email'], $customer['phone'] ?: null, null);

            // Admin can't answer the "existing email?" prompt; treat as a new customer.
            if (($resolution['status'] ?? null) === 'conflict') {
                $resolution = $resolver->resolve($customer['name'], $customer['email'], $customer['phone'] ?: null, 'new');
            }

            return isset($resolution['user']) ? (int) $resolution['user']->id : null;
        } catch (\Throwable $e) {
            Log::warning('Customer resolve skipped (admin order, API): ' . $e->getMessage());

            return null;
        }
    }

    /** Old rows have no landing_url; never fall back to the admin panel URL. */
    private function fallbackUrl(IncompleteOrder $io): string
    {
        return $io->landing_slug ? url('/' . $io->landing_slug) : route('checkout');
    }
}
