<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use App\Models\Product;

class OrderSeeder extends Seeder
{
    public function run(): void
    {
        $customer = User::where('is_admin', false)->first();
        $product = Product::first();

        if (!$customer || !$product) return;

        $order = Order::create([
            'order_number' => 'ORD-' . strtoupper(uniqid()),
            'user_id' => $customer->id,
            'customer_name' => $customer->name,
            'customer_email' => $customer->email,
            'customer_phone' => '+8801900000000',
            'shipping_address' => '456 Test Street',
            'city' => 'Dhaka',
            'postal_code' => '1200',
            'subtotal' => $product->base_price,
            'shipping_cost' => 60,
            'total' => $product->base_price + 60,
            'payment_method' => 'cod',
            'status' => 'pending',
            'payment_status' => 'unpaid',
        ]);

        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'product_name' => $product->name,
            'variant_name' => 'Default',
            'quantity' => 1,
            'unit_price' => $product->base_price,
            'subtotal' => $product->base_price,
        ]);
    }
}
