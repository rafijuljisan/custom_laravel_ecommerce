<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Services\OrderStatsService;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __construct(private OrderStatsService $stats) {}

    public function index(Request $request)
    {
        $validated = $request->validate([
            'date_start' => 'nullable|date_format:Y-m-d',
            'date_end'   => 'nullable|date_format:Y-m-d|after_or_equal:date_start',
        ]);

        [$from, $to] = Order::dhakaBounds(
            $validated['date_start'] ?? null,
            $validated['date_end'] ?? null
        );

        return response()->json([
            'stats'    => $this->stats->getStats($from, $to),
            'statuses' => Order::STATUS_META,
        ]);
    }
}
