<?php

namespace App\Services;

use App\Models\Order;
use Illuminate\Support\Collection;

/**
 * Finds other orders from the same phone number or the same address
 * within WINDOW_DAYS of an order. Cancelled and lost orders are ignored.
 */
class DuplicateOrderFinder
{
    public const WINDOW_DAYS = 7;
    public const IGNORED     = ['cancelled', 'lost'];

    /** Shorter addresses (e.g. "Dhaka") are too generic to count as a match. */
    public const MIN_ADDRESS_LENGTH = 10;

    public static function normalizeAddress(?string $address): string
    {
        $address = mb_strtolower(trim((string) $address));

        return preg_replace('/[\s,.\-]+/u', ' ', $address) ?? '';
    }

    /**
     * Other orders that look like duplicates of $order.
     * Each returned order has a `dup_reason` attribute: phone, address or phone & address.
     */
    public function forOrder(Order $order): Collection
    {
        $phone   = trim((string) $order->customer_phone);
        $address = trim((string) $order->shipping_address);
        $useAddr = mb_strlen($address) >= self::MIN_ADDRESS_LENGTH;

        if ($phone === '' && ! $useAddr) {
            return collect();
        }

        $days = self::WINDOW_DAYS;

        $candidates = Order::query()
            ->where('id', '!=', $order->id)
            ->whereNotIn('status', self::IGNORED)
            ->whereBetween('created_at', [$order->created_at->copy()->subDays($days), $order->created_at->copy()->addDays($days)])
            ->where(function ($q) use ($phone, $address, $useAddr) {
                if ($phone !== '') {
                    $q->where('customer_phone', $phone);
                }

                if ($useAddr) {
                    $q->orWhere('shipping_address', $address);
                }
            })
            ->orderByDesc('created_at')
            ->limit(10)
            ->get(['id', 'order_number', 'status', 'total', 'created_at', 'customer_phone', 'shipping_address']);

        $mine = self::normalizeAddress($address);

        return $candidates
            ->map(function (Order $c) use ($phone, $useAddr, $mine) {
                $samePhone   = $phone !== '' && (string) $c->customer_phone === $phone;
                $sameAddress = $useAddr && self::normalizeAddress($c->shipping_address) === $mine;

                if (! $samePhone && ! $sameAddress) {
                    return null;
                }

                $c->setAttribute('dup_reason', $samePhone && $sameAddress ? 'phone & address' : ($samePhone ? 'phone' : 'address'));

                return $c;
            })
            ->filter()
            ->values();
    }

    /**
     * Duplicate count for each order on a page (one query).
     *
     * @return array<int, int> order id => number of duplicates
     */
    public function countsFor(Collection $orders): array
    {
        if ($orders->isEmpty()) {
            return [];
        }

        $phones = $orders->pluck('customer_phone')->filter()->unique()->values()->all();

        $addresses = $orders
            ->map(fn ($o) => trim((string) $o->shipping_address))
            ->filter(fn ($a) => mb_strlen($a) >= self::MIN_ADDRESS_LENGTH)
            ->unique()
            ->values()
            ->all();

        if (empty($phones) && empty($addresses)) {
            return [];
        }

        $days   = self::WINDOW_DAYS;
        $sorted = $orders->sortBy('created_at');

        $candidates = Order::query()
            ->whereNotIn('status', self::IGNORED)
            ->whereBetween('created_at', [
                $sorted->first()->created_at->copy()->subDays($days),
                $sorted->last()->created_at->copy()->addDays($days),
            ])
            ->where(function ($q) use ($phones, $addresses) {
                if (! empty($phones)) {
                    $q->whereIn('customer_phone', $phones);
                }

                if (! empty($addresses)) {
                    $q->orWhereIn('shipping_address', $addresses);
                }
            })
            ->get(['id', 'customer_phone', 'shipping_address', 'created_at']);

        $limit  = $days * 86400;
        $counts = [];

        foreach ($orders as $order) {
            $phone   = trim((string) $order->customer_phone);
            $address = self::normalizeAddress($order->shipping_address);
            $useAddr = mb_strlen(trim((string) $order->shipping_address)) >= self::MIN_ADDRESS_LENGTH;

            $n = $candidates->filter(function ($c) use ($order, $phone, $address, $useAddr, $limit) {
                if ($c->id === $order->id) {
                    return false;
                }

                if (abs($c->created_at->diffInSeconds($order->created_at)) > $limit) {
                    return false;
                }

                $samePhone   = $phone !== '' && (string) $c->customer_phone === $phone;
                $sameAddress = $useAddr && self::normalizeAddress($c->shipping_address) === $address;

                return $samePhone || $sameAddress;
            })->count();

            if ($n > 0) {
                $counts[$order->id] = $n;
            }
        }

        return $counts;
    }
}
