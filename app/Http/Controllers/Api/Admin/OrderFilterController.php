<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Livewire\Admin\Orders;
use App\Models\Order;
use App\Models\Product;
use App\Models\ShippingZone;
use App\Models\User;

class OrderFilterController extends Controller
{
    public function options()
    {
        $distinct = fn (string $column) => Order::whereNotNull($column)
            ->where($column, '!=', '')
            ->distinct()
            ->orderBy($column)
            ->pluck($column);

        return response()->json(['data' => [
            'methods'          => $distinct('payment_method'),
            'courier_statuses' => $distinct('courier_status'),
            'zones'            => ShippingZone::orderBy('name')->get(['id', 'name']),
            'cities'           => Order::whereNotNull('city')->where('city', '!=', '')
                ->selectRaw('city, COUNT(*) as total')
                ->groupBy('city')
                ->orderByDesc('total')
                ->limit(200)
                ->pluck('city'),
            'confirmers'       => User::whereIn('id', Order::whereNotNull('confirmed_by')->select('confirmed_by'))
                ->orderBy('name')
                ->get(['id', 'name']),
            'products'         => Product::orderBy('name')->get(['id', 'name']),
            'stuck_rules'      => collect(Orders::STUCK_RULES)
                ->map(fn ($rule, $key) => ['id' => $key, 'name' => $rule['label']])
                ->values(),
        ]]);
    }
}
