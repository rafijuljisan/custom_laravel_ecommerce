<?php

namespace App\Livewire\Concerns;

use App\Models\Order;
use App\Models\OrderNote;
use App\Services\AddressAiService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

trait HandlesAddressSuggestion
{
    public function acceptAddressSuggestion(): void
    {
        abort_unless(auth()->user()->can('orders.edit'), 403);

        try {
            DB::transaction(function () {
                $order = Order::lockForUpdate()->findOrFail($this->orderId);
                $data  = $order->address_ai_data ?? [];

                if ($order->address_ai_status !== 'ready' || empty($data['address'])) {
                    throw new \DomainException('There is no suggestion to accept.');
                }

                if ($order->courier) {
                    throw new \DomainException('A courier parcel is already booked, so the address cannot be changed here.');
                }

                if (trim((string) $order->shipping_address) !== $data['source']) {
                    throw new \DomainException('The address changed after this suggestion was made. Press Retry.');
                }

                $old = collect([$order->shipping_address, $order->city, $order->postal_code])->filter()->implode(', ');

                $order->forceFill([
                    'shipping_address'  => $data['address'],
                    'city'              => $data['district'] ?: $order->city,
                    'postal_code'       => $data['thana'] ?: $order->postal_code,
                    'address_ai_status' => 'accepted',
                ])->save();

                $new = collect([$order->shipping_address, $order->city, $order->postal_code])->filter()->implode(', ');

                OrderNote::create([
                    'order_id' => $order->id,
                    'user_id'  => auth()->id(),
                    'body'     => Str::limit("AI address accepted.\nBefore: {$old}\nAfter: {$new}", 2000, '…'),
                ]);
            });
        } catch (\DomainException $e) {
            session()->flash('error', $e->getMessage());

            return;
        }

        $this->fillCustomerFields(Order::findOrFail($this->orderId));
        session()->flash('success', 'Address updated.');
    }

    public function rejectAddressSuggestion(): void
    {
        abort_unless(auth()->user()->can('orders.edit'), 403);

        Order::whereKey($this->orderId)->where('address_ai_status', 'ready')
            ->update(['address_ai_status' => 'rejected']);

        session()->flash('success', 'Suggestion rejected.');
    }

    public function retryAddressSuggestion(): void
    {
        abort_unless(auth()->user()->can('orders.edit'), 403);

        $order = Order::findOrFail($this->orderId);

        if ($order->courier) {
            session()->flash('error', 'A courier parcel is already booked.');

            return;
        }

        if (! app(AddressAiService::class)->queue($order)) {
            session()->flash('error', 'Could not start. Check the AI Address settings and that the order has an address.');
        }
    }
}
