<?php

namespace App\Services;

use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Models\User;
use App\Notifications\NewOrderNotification;
use App\Notifications\OrderPlacedNotification;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;

class OrderNotificationService
{
    /**
     * Run all post-order side effects for orders placed outside the cart
     * checkouts (landing pages): status history, customer confirmation
     * email, and admin "new order" notifications.
     *
     * Every step is isolated so a mail/queue failure can never break
     * order placement or block the remaining steps.
     */
    public function afterOrderPlaced(Order $order, string $historyNote = 'Order placed via landing page'): void
    {
        // 1. Status history (matches Checkout / QuickCheckout)
        try {
            OrderStatusHistory::create([
                'order_id'   => $order->id,
                'status'     => 'pending',
                'note'       => $historyNote,
                'created_at' => now(),
            ]);
        } catch (\Throwable $e) {
            Log::warning('Order status history skipped: ' . $e->getMessage(), [
                'order_id' => $order->id,
            ]);
        }

        // 2. Customer confirmation email (only if an email was given)
        if (! empty($order->customer_email)) {
            try {
                Notification::route('mail', $order->customer_email)
                    ->notify(new OrderPlacedNotification($order));
            } catch (\Throwable $e) {
                Log::warning('Customer order confirmation skipped: ' . $e->getMessage(), [
                    'order_id' => $order->id,
                ]);
            }
        }

        // 3. Admin notification (same recipient lookup as Checkout / QuickCheckout)
        try {
            $admins = User::where('is_admin', true)->get();

            if ($admins->isEmpty()) {
                Log::warning('New order notification: no admin users found.', [
                    'order_id' => $order->id,
                ]);
                return;
            }

            foreach ($admins as $admin) {
                try {
                    $admin->notify(new NewOrderNotification($order));
                } catch (\Throwable $e) {
                    Log::warning('Admin new order notification failed: ' . $e->getMessage(), [
                        'order_id' => $order->id,
                        'admin_id' => $admin->id,
                    ]);
                }
            }
        } catch (\Throwable $e) {
            Log::warning('Admin new order notification skipped: ' . $e->getMessage(), [
                'order_id' => $order->id,
            ]);
        }
    }
}
