<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderNote;
use App\Services\AddressAiService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Mobile version of App\Livewire\Concerns\HandlesAddressSuggestion. */
class AddressSuggestionController extends Controller
{
    public function __construct(private AddressAiService $ai)
    {
    }

    public function show(Request $request, Order $order)
    {
        return $this->payload($request, $order);
    }

    public function accept(Request $request, Order $order)
    {
        try {
            DB::transaction(function () use ($request, $order) {
                $locked = Order::lockForUpdate()->findOrFail($order->id);
                $data   = $locked->address_ai_data ?? [];

                if ($locked->address_ai_status !== 'ready' || empty($data['address'])) {
                    throw new \DomainException('There is no suggestion to accept.');
                }

                if ($locked->courier) {
                    throw new \DomainException('A courier parcel is already booked, so the address cannot be changed here.');
                }

                if (trim((string) $locked->shipping_address) !== $data['source']) {
                    throw new \DomainException('The address changed after this suggestion was made. Press Retry.');
                }

                $old = $this->fullAddress($locked);

                $locked->forceFill([
                    'shipping_address'  => $data['address'],
                    'city'              => $data['district'] ?: $locked->city,
                    'postal_code'       => $data['thana'] ?: $locked->postal_code,
                    'address_ai_status' => 'accepted',
                ])->save();

                OrderNote::create([
                    'order_id' => $locked->id,
                    'user_id'  => $request->user()->id,
                    'body'     => Str::limit("AI address accepted.\nBefore: {$old}\nAfter: {$this->fullAddress($locked)}", 2000, '…'),
                ]);
            });
        } catch (\DomainException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return $this->payload($request, $order->fresh());
    }

    public function reject(Request $request, Order $order)
    {
        Order::whereKey($order->id)->where('address_ai_status', 'ready')
            ->update(['address_ai_status' => 'rejected']);

        return $this->payload($request, $order->fresh());
    }

    public function retry(Request $request, Order $order)
    {
        if ($order->courier) {
            return response()->json(['message' => 'A courier parcel is already booked.'], 422);
        }

        if (! $this->ai->queue($order)) {
            return response()->json(['message' => 'Could not start. Check the AI Address settings and that the order has an address.'], 422);
        }

        return $this->payload($request, $order->fresh());
    }

    private function fullAddress(Order $order): string
    {
        return collect([$order->shipping_address, $order->city, $order->postal_code])->filter()->implode(', ');
    }

    private function payload(Request $request, Order $order)
    {
        $data   = $order->address_ai_data ?? [];
        $status = $order->address_ai_status;

        return response()->json(['data' => [
            'status'      => $status,
            'enabled'     => $this->ai->enabled(),
            'booked'      => (bool) $order->courier,
            'has_address' => trim((string) $order->shipping_address) !== '',
            'polling'     => $status === 'queued' && (bool) $order->address_ai_at?->gt(now()->subMinutes(5)),
            'can_edit'    => $request->user()->can('orders.edit'),
            'suggestion'  => $data,
        ]]);
    }
}
