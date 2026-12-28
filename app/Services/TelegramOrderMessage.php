<?php

namespace App\Services;

use App\Models\Order;
use App\Support\CourierReport;
use Illuminate\Support\Str;

class TelegramOrderMessage
{
    public const CANCEL_REASONS = [
        'Customer asked to cancel',
        'Phone not reachable',
        'Duplicate order',
        'Fake order',
    ];

    private const ACTION_STATUSES = [
        'p' => Order::CONFIRMABLE_FROM,
        'h' => ['pending', 'scheduled', 'processing'],
        'c' => ['pending', 'scheduled', 'on_hold', 'processing'],
    ];

    public function allows(Order $order, string $action): bool
    {
        return ! $order->courier && in_array($order->status, self::ACTION_STATUSES[$action] ?? [], true);
    }

    public function text(Order $order, ?string $footer = null): string
    {
        $order->loadMissing('items');

        $items = $order->items->take(15)->map(fn ($item) => '• ' . Str::limit($item->product_name, 80)
            . ($item->variant_name ? " ({$item->variant_name})" : '')
            . ' × ' . $item->quantity)->implode("\n");

        if ($order->items->count() > 15) {
            $items .= "\n• …and " . ($order->items->count() - 15) . ' more';
        }

        $report = CourierReport::forOrder($order);

        $courier = ['Overall: ' . CourierReport::badgeLabel($report)];

        if ($report['total'] > 0) {
            $courier[] = "Total: {$report['total']} · Delivered: {$report['success']} · Cancelled: {$report['cancel']}";
            $courier[] = "Success rate: {$report['rate']}%";
        }

        $courier = array_merge($courier, CourierReport::lines($report));

        $lines = [
            "🛒 Order #{$order->order_number}",
            "Customer: {$order->customer_name}",
            'Phone: ' . ($order->customer_phone ?: '-'),
            'Address: ' . Str::limit(implode(', ', array_filter([$order->shipping_address, $order->city])), 300),
            '',
            'Items:',
            $items ?: '-',
            '',
            'Total: ৳' . number_format((float) $order->total, 2),
            "Source: {$order->sales_channel_label}",
            "Status: {$order->status_label}",
        ];

        if ($order->cancel_reason) {
            $lines[] = "Cancel reason: {$order->cancel_reason}";
        }

        if ($order->courier) {
            $lines[] = 'Booked with: ' . ucfirst($order->courier);
        }

        $lines = array_merge($lines, ['', '📦 Courier history'], $courier);

        if ($footer) {
            $lines = array_merge($lines, ['', $footer]);
        }

        return implode("\n", $lines);
    }

    public function keyboard(Order $order): array
    {
        $buttons = [];

        foreach (['p' => '✅ Processing', 'h' => '⏸ Hold', 'c' => '❌ Cancel'] as $action => $label) {
            if ($this->allows($order, $action)) {
                $buttons[] = ['text' => $label, 'callback_data' => "o:{$order->id}:{$action}"];
            }
        }

        $rows = $buttons ? [$buttons] : [];
        $url  = route('admin.orders.show', $order);

        // Telegram rejects local URLs in buttons.
        if (str_starts_with($url, 'https://')) {
            $rows[] = [['text' => '🔗 View order', 'url' => $url]];
        }

        return ['inline_keyboard' => $rows];
    }

    public function cancelKeyboard(Order $order): array
    {
        $rows = [];

        foreach (self::CANCEL_REASONS as $index => $reason) {
            $rows[] = [['text' => $reason, 'callback_data' => "o:{$order->id}:r:{$index}"]];
        }

        $rows[] = [['text' => '✍️ Type a reason', 'callback_data' => "o:{$order->id}:t"]];
        $rows[] = [['text' => '⬅️ Back', 'callback_data' => "o:{$order->id}:b"]];

        return ['inline_keyboard' => $rows];
    }
}
