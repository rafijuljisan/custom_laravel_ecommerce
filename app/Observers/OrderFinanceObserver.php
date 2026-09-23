<?php

namespace App\Observers;

use App\Models\Finance\OrderFinance;
use App\Models\Order;
use App\Services\Finance\OrderCostingService;

class OrderFinanceObserver
{
    /** Fires for every $order->update(), including courier webhooks and bulk status changes. */
    public function updated(Order $order): void
    {
        if ($order->wasChanged('status')) {
            app(OrderCostingService::class)->handleStatusChange($order);
        }
    }

    /** An order with finance records is part of the books: cancel it, don't delete it. */
    public function deleting(Order $order): ?bool
    {
        if (OrderFinance::where('order_id', $order->id)->whereHas('items')->exists()) {
            return false;
        }

        return null;
    }
}
