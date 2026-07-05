<?php

namespace App\Livewire\Shop;

use Livewire\Component;
use Livewire\Attributes\On;
use App\Services\CartService;
use App\Services\FraudCheckService;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\OrderStatusHistory;
use App\Models\ShippingZone;
use App\Models\User;
use App\Notifications\OrderPlacedNotification;
use App\Notifications\NewOrderNotification;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class QuickCheckout extends Component
{
    /**
     * Re-render the sidebar (cart items, subtotal, shipping) whenever
     * the cart changes anywhere on the page — Add to Cart, Buy Now,
     * or quantity changes made inside this same sidebar.
     */
    #[On('cart-updated')]
    public function refreshCart(): void
    {
        $this->recalculateShipping();
    }
    public string $customer_name    = '';
    public string $customer_phone   = '';
    public string $shipping_address = '';

    public ?int  $selectedZoneId  = null;
    public float $shippingCharge  = 0;
    public bool  $submitting      = false;

    public function mount(): void
    {
        if (auth()->check()) {
            $this->customer_name = auth()->user()->name;
        }

        $firstZone = ShippingZone::active()->first();
        if ($firstZone) {
            $this->selectedZoneId = $firstZone->id;
            $this->recalculateShipping();
        }
    }

    public function updatedSelectedZoneId(): void
    {
        $this->recalculateShipping();
    }

    // ---------------------------------------------------------------
    // Quantity management
    // ---------------------------------------------------------------

    public function incrementQty(string $key): void
    {
        $item = app(CartService::class)->all()->get($key);
        if (! $item) {
            return;
        }

        app(CartService::class)->update($key, $item['quantity'] + 1);
        $this->recalculateShipping();
        $this->dispatch('cart-updated');
    }

    public function decrementQty(string $key): void
    {
        $item = app(CartService::class)->all()->get($key);
        if (! $item) {
            return;
        }

        $newQty = $item['quantity'] - 1;

        if ($newQty < 1) {
            $this->removeItem($key);
            return;
        }

        app(CartService::class)->update($key, $newQty);
        $this->recalculateShipping();
        $this->dispatch('cart-updated');
    }

    public function updateQty(string $key, int $quantity): void
    {
        if ($quantity < 1) {
            $this->removeItem($key);
            return;
        }

        app(CartService::class)->update($key, $quantity);
        $this->recalculateShipping();
        $this->dispatch('cart-updated');
    }

    public function removeItem(string $key): void
    {
        app(CartService::class)->remove($key);
        $this->recalculateShipping();
        $this->dispatch('cart-updated');
    }

    private function recalculateShipping(): void
    {
        if (! $this->selectedZoneId) {
            $this->shippingCharge = 0;
            return;
        }

        $zone = ShippingZone::find($this->selectedZoneId);
        if (! $zone) {
            $this->shippingCharge = 0;
            return;
        }

        $subtotal             = app(CartService::class)->subtotal();
        $this->shippingCharge = $zone->calculateCharge($subtotal, 1.0);
    }

    public function placeQuickOrder(): void
    {
        $this->validate([
            'customer_name'    => 'required|string|max:255',
            'customer_phone'   => 'required|string|max:20',
            'shipping_address' => 'required|string|max:500',
            'selectedZoneId'   => 'nullable|exists:shipping_zones,id',
        ]);

        if (app(CartService::class)->count() === 0) {
            $this->addError('shipping_address', 'Your cart is empty.');
            return;
        }

        $this->submitting = true;

        $cart     = app(CartService::class)->all();
        $subtotal = app(CartService::class)->subtotal();
        $total    = max(0, $subtotal + $this->shippingCharge);

        $order = Order::create([
            'user_id'          => auth()->id(),
            'fb_event_id'      => (string) Str::uuid(),
            'customer_name'    => $this->customer_name,
            'customer_phone'   => $this->customer_phone,
            'shipping_address' => $this->shipping_address,
            'shipping_zone_id' => $this->selectedZoneId,
            'weight_kg'        => 1.0,
            'subtotal'         => $subtotal,
            'shipping_cost'    => $this->shippingCharge,
            'total'            => $total,
            'payment_method'   => 'cod',
            'status'           => 'pending',
            'payment_status'   => 'unpaid',
        ]);

        // Fraud check (non-blocking)
        try {
            $fraud = app(FraudCheckService::class)->check($this->customer_phone);
            $order->update([
                'fraud_status'     => $fraud['status'],
                'fraud_score'      => $fraud['score'],
                'fraud_data'       => $fraud['raw'],
                'fraud_checked_at' => now(),
            ]);
        } catch (\Throwable $e) {
            Log::warning('Fraud check skipped: ' . $e->getMessage());
        }

        foreach ($cart as $item) {
            OrderItem::create([
                'order_id'     => $order->id,
                'product_id'   => $item['product_id'],
                'product_name' => $item['name'],
                'variant_name' => $item['variant'],
                'quantity'     => $item['quantity'],
                'unit_price'   => $item['price'],
                'subtotal'     => $item['price'] * $item['quantity'],
            ]);
        }

        if (! empty($order->customer_email)) {
            Notification::route('mail', $order->customer_email)
                ->notify(new OrderPlacedNotification($order));
        }

        OrderStatusHistory::create([
            'order_id'   => $order->id,
            'status'     => 'pending',
            'note'       => 'Order placed via quick checkout sidebar',
            'created_at' => now(),
        ]);

        $admins = User::where('is_admin', true)->get();
        foreach ($admins as $admin) {
            $admin->notify(new NewOrderNotification($order));
        }

        app(CartService::class)->clear();
        $this->dispatch('cart-updated');
        $this->dispatch('quick-order-placed');

        session()->put('guest_order_id', $order->id);

        $this->redirect(route('order.success', $order));
    }

    public function render()
    {
        $cart     = app(CartService::class)->all();
        $subtotal = app(CartService::class)->subtotal();
        $total    = max(0, $subtotal + $this->shippingCharge);
        $zones    = ShippingZone::active()->get();

        return view('livewire.shop.quick-checkout', compact('cart', 'subtotal', 'total', 'zones'));
    }
}
