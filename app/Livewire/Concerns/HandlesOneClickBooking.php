<?php

namespace App\Livewire\Concerns;

use App\Exceptions\CourierBookingException;
use App\Models\Order;
use App\Services\SteadfastOneClickService;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

trait HandlesOneClickBooking
{
    public function oneClickBook(int $orderId, string $token): void
    {
        abort_unless(auth()->user()->can('orders.edit'), 403);

        $order = Order::with('items')->findOrFail($orderId);

        try {
            $this->beforeOneClickBooking($order);

            $booked = app(SteadfastOneClickService::class)->book($order, $token);
        } catch (CourierBookingException|ValidationException $e) {
            session()->flash('error', $e->getMessage());

            return;
        } catch (\Throwable $e) {
            Log::error('One-click booking failed', ['order' => $orderId, 'error' => $e->getMessage()]);
            session()->flash('error', 'Booking failed: ' . $e->getMessage());

            return;
        }

        $this->afterOneClickBooking($booked);

        session()->flash('success', 'Steadfast booked ✓ Tracking: ' . $booked->tracking_number);
    }

    /** Pre-fills the manual pickers with whatever could be matched. */
    protected function prefillSteadfastPicker(Order $order): void
    {
        $match = app(SteadfastOneClickService::class)->resolve($order);

        $this->steadfastDistrictName = $match['district'];
        $this->steadfastThanaName    = $match['thana'];
    }
}
