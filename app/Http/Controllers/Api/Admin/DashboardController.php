<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\OrderStatsService;

class DashboardController extends Controller
{
    public function __construct(private OrderStatsService $stats) {}

    public function index()
    {
        return response()->json([
            'stats'    => $this->stats->getStats(),
            'statuses' => Order::STATUS_META,
        ]);
    }
}