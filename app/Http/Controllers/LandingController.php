<?php

namespace App\Http\Controllers;

use App\Models\Product;
use App\Models\Order;
use App\Models\OrderItem;
use App\Services\AnalyticsService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Cache;

class LandingController extends Controller
{
    public function show(string $slug)
    {
        $cacheKey = "landing_page:{$slug}";

        $product = Cache::remember($cacheKey, now()->addHours(6), function () use ($slug) {
            return Product::where('slug', $slug)
                ->where('is_active', true)
                ->where('has_landing_page', true)
                ->firstOrFail();
        });

        return view('landing.show', compact('product'));
    }

    public function placeOrder(Request $request, string $slug)
    {
        $validated = $request->validate([
            'name'     => 'required|string|max:255',
            'phone'    => 'required|string|max:20',
            'address'  => 'required|string|max:500',
            'quantity' => 'required|integer|min:1',
            'event_id' => 'required|uuid',
        ]);

        $product = Product::where('slug', $slug)->where('is_active', true)->firstOrFail();

        $order = Order::create([
            'fb_event_id'       => $validated['event_id'],
            'customer_name'     => $validated['name'],
            'customer_phone'    => $validated['phone'],
            'shipping_address'  => $validated['address'],
            'subtotal'          => $product->effective_price * $validated['quantity'],
            'total'             => $product->effective_price * $validated['quantity'],
            'status'            => 'pending',
            'payment_method'    => 'cod',
            'payment_status'    => 'unpaid',
        ]);

        OrderItem::create([
            'order_id'     => $order->id,
            'product_id'   => $product->id,
            'product_name' => $product->name,
            'quantity'     => $validated['quantity'],
            'unit_price'   => $product->effective_price,
            'subtotal'     => $order->total,
        ]);

        AnalyticsService::trackPurchase($order);

        session()->put('guest_order_id', $order->id);

        return response()->json([
            'redirect' => route('lp.thanks', [$slug, $order->id]),
            'total'    => $order->total,
        ]);
    }

    public function thankYou(string $slug, Order $order)
    {
        if (session('guest_order_id') !== $order->id && (!auth()->check() || $order->user_id !== auth()->id())) {
            abort(403);
        }

        return view('landing.thank-you', compact('order'));
    }
}
