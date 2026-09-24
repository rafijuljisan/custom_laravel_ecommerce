<?php

namespace App\Livewire\Shop;

use Livewire\Component;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use App\Models\Order;

#[Layout('components.layouts.shop')]
#[Title('Track Your Order')]
class OrderTracking extends Component
{
    public string $query = ''; // single input — order number OR phone number, auto-detected

    public ?Order $order        = null; // single order result
    public $orders              = null; // collection (phone search, multiple results)

    public ?string $errorMessage = null;

    public function mount(?string $orderNumber = null): void
    {
        if ($orderNumber) {
            $this->query = $orderNumber;
            $this->track();
        }
    }

    public function track(): void
    {
        $this->order        = null;
        $this->orders       = null;
        $this->errorMessage = null;

        $this->validate([
            'query' => 'required|string|min:3',
        ], [], [
            'query' => 'order number or phone number',
        ]);

        $input = trim($this->query);

        if ($this->looksLikePhone($input)) {
            $this->trackByPhone($input);
        } else {
            $this->trackByOrderNumber($input);
        }
    }

    /**
     * Heuristic: strip spaces/dashes/plus signs. If what remains is
     * 10–14 digits and nothing else, treat the input as a phone number.
     * Order numbers in this app always contain letters (e.g. "ORD-ABC123",
     * "LS2609723714"), so a pure-digit run of typical BD phone length is
     * an unambiguous signal.
     */
    private function looksLikePhone(string $input): bool
    {
        $stripped = preg_replace('/[\s\-\+]/', '', $input);

        return (bool) preg_match('/^[0-9]{10,14}$/', $stripped);
    }

    private function trackByPhone(string $rawPhone): void
    {
        $normalized = $this->normalizePhone($rawPhone);

        $orders = Order::with(['items.product', 'statusHistory', 'shippingZone'])
            ->whereRaw(
                "REPLACE(REPLACE(REPLACE(customer_phone, ' ', ''), '-', ''), '+', '') LIKE ?",
                ['%' . $normalized . '%']
            )
            ->latest()
            ->get();

        if ($orders->isEmpty()) {
            $this->errorMessage = 'No orders found with that phone number.';
            return;
        }

        if ($orders->count() === 1) {
            $this->order = $orders->first();
        } else {
            $this->orders = $orders;
        }
    }

    private function trackByOrderNumber(string $orderNumber): void
    {
        $order = Order::with(['items.product', 'statusHistory', 'shippingZone'])
            ->where('order_number', $orderNumber)
            ->first();

        if (! $order) {
            $this->errorMessage = 'No order found. Please check your order number or phone number and try again.';
            return;
        }

        $this->order = $order;
    }

    /**
     * Select a specific order from the multi-result phone search list.
     */
    public function selectOrder(int $orderId): void
    {
        $this->orders = null;
        $this->order = Order::with(['items.product', 'statusHistory', 'shippingZone'])->find($orderId);
    }

    private function normalizePhone(string $phone): string
    {
        $digits = preg_replace('/[^0-9]/', '', $phone);

        // Normalize country code variants: 8801XXXXXXXXX -> 01XXXXXXXXX
        if (str_starts_with($digits, '880')) {
            $digits = '0' . substr($digits, 3);
        }

        return $digits;
    }

    public function render()
    {
        return view('livewire.shop.order-tracking');
    }
}
