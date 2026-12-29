<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Notifications\OrderDeliveredNotification;
use App\Notifications\OrderShippedNotification;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;

class OrderStatusService
{
    /**
     * @return bool False when the order already has this status.
     * @throws \DomainException When the change is not allowed.
     */
    public function change(Order $order, string $status, string $note = 'Status updated by admin', ?string $cancelReason = null): bool
    {
        if (! array_key_exists($status, Order::STATUS_META)) {
            throw new \DomainException('Invalid status.');
        }

        if ($order->status === $status) {
            return false;
        }
        if ($status === 'on_hold') {
            throw new \DomainException('A hold reason is required.');
        }

        if ($status === 'lost') {
            throw new \DomainException('Use "Report lost / damaged" to mark a parcel lost.');
        }

        if ($order->status === 'lost') {
            throw new \DomainException('This order was written off as lost. Reverse the incident in Stock Incidents first.');
        }

        $cancelReason = trim((string) $cancelReason);

        if ($status === 'cancelled' && $cancelReason === '') {
            throw new \DomainException('A cancel reason is required.');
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

        $this->history($order, $status, $note);
        $this->notifyCustomer($order->fresh(), $status);

        return true;
    }

    public function hold(Order $order, string $reason, ?string $note = null): bool
    {
        $reason = trim($reason);

        if ($reason === '') {
            throw new \DomainException('Please provide a reason for the hold.');
        }

        if ($order->status === 'on_hold') {
            return false;
        }

        if ($order->status === 'lost') {
            throw new \DomainException('This order was written off as lost.');
        }

        $order->update([
            'previous_status' => $order->status,
            'status'          => 'on_hold',
            'hold_reason'     => $reason,
        ]);

        $this->history($order, 'on_hold', $note ?? 'Put on hold: ' . $reason);

        return true;
    }

    public function notifyCustomer(Order $order, string $status): void
    {
        if (! $order->customer_email) {
            return;
        }

        $class = match ($status) {
            'shipped'   => OrderShippedNotification::class,
            'delivered' => OrderDeliveredNotification::class,
            default     => null,
        };

        if (! $class) {
            return;
        }

        try {
            Notification::route('mail', $order->customer_email)->notify(new $class($order));
        } catch (\Throwable $e) {
            Log::warning('Status notification failed: ' . $e->getMessage(), ['order' => $order->id]);
        }
    }

    private function history(Order $order, string $status, string $note): void
    {
        OrderStatusHistory::create([
            'order_id'   => $order->id,
            'status'     => $status,
            'note'       => Str::limit($note, 250, '…'),
            'created_at' => now(),
        ]);
    }
}
