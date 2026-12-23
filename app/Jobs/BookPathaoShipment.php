<?php

namespace App\Jobs;

use App\Models\CourierBookingItem;
use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Services\CourierService;
use App\Support\BdPhone;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class BookPathaoShipment implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    /** Never retried automatically, so a parcel is not created twice. */
    public int $tries = 1;

    public int $timeout = 75;

    public function __construct(public int $itemId)
    {
    }

    public function handle(CourierService $courier): void
    {
        $claimed = CourierBookingItem::whereKey($this->itemId)
            ->where('status', CourierBookingItem::QUEUED)
            ->update(['status' => CourierBookingItem::BOOKING, 'updated_at' => now()]);

        if (! $claimed) {
            return;
        }

        $item  = CourierBookingItem::findOrFail($this->itemId);
        $order = Order::with('items')->find($item->order_id);

        $skip = match (true) {
            ! $order                  => 'Order no longer exists.',
            (bool) $order->courier    => 'Already booked with ' . ucfirst($order->courier) . '.',
            $order->isDirectDelivery() => 'Set to Direct Delivery.',
            ! in_array($order->status, ['pending', 'processing'], true)
                                      => 'Status is ' . $order->status_label . '.',
            default                   => null,
        };

        if ($skip) {
            $this->finish($item, CourierBookingItem::SKIPPED, $skip);
            return;
        }

        // So the confirmation record and activity log show who started the batch.
        Auth::onceUsingId($item->user_id);

        try {
            $result = $courier->book($order, 'pathao', $item->options ?? []);
        } catch (\Throwable $e) {
            Log::warning('Pathao bulk booking failed', ['order' => $order->id, 'error' => $e->getMessage()]);
            $this->finish($item, CourierBookingItem::FAILED, $e->getMessage());
            Auth::forgetUser();
            return;
        }

        try {
            DB::transaction(function () use ($order, $result) {
                $order->update([
                    'customer_phone'       => BdPhone::normalize($order->customer_phone),
                    'courier'              => $result['courier'],
                    'consignment_id'       => $result['consignment_id'],
                    'tracking_number'      => $result['tracking_number'],
                    'tracking_url'         => $result['tracking_url'],
                    'courier_status'       => $result['courier_status'],
                    'courier_delivery_fee' => $result['delivery_fee'],
                    'status'               => 'processing',
                ]);

                OrderStatusHistory::create([
                    'order_id'   => $order->id,
                    'status'     => 'processing',
                    'note'       => 'Pathao shipment booked (bulk). Consignment: ' . $result['consignment_id'],
                    'created_at' => now(),
                ]);
            });

            $this->finish($item, CourierBookingItem::BOOKED, 'Consignment ' . $result['consignment_id']);
        } catch (\Throwable $e) {
            Log::error('Pathao parcel created but not saved', [
                'order'          => $order->id,
                'consignment_id' => $result['consignment_id'],
                'error'          => $e->getMessage(),
            ]);
            $this->finish($item, CourierBookingItem::FAILED,
                'Parcel ' . $result['consignment_id'] . ' was created at Pathao but not saved here. Do not book again.');
        } finally {
            Auth::forgetUser();
        }
    }

    public function failed(?\Throwable $e): void
    {
        CourierBookingItem::whereKey($this->itemId)
            ->whereIn('status', CourierBookingItem::ACTIVE)
            ->update([
                'status'  => CourierBookingItem::FAILED,
                'message' => 'The job stopped unexpectedly. Check the Pathao panel before retrying.',
            ]);
    }

    private function finish(CourierBookingItem $item, string $status, string $message): void
    {
        $item->update(['status' => $status, 'message' => Str::limit($message, 490)]);
    }
}
