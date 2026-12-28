<?php

namespace App\Livewire\Concerns;

use App\Models\Coupon;
use App\Models\CouponCard;
use App\Models\Order;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Computed;

/** Prints personalised wish cards for the selected orders. */
trait HandlesWishCards
{
    use HandlesCardPrintOptions;

    public $wishCouponId = '';

    #[Computed]
    public function wishCoupons()
    {
        return Coupon::latest()->get()
            ->filter(fn (Coupon $c) => $this->isPrintable($c));
    }

    /** Single-use cards can carry their own dates, so only the on/off switch matters. */
    private function isPrintable(Coupon $coupon): bool
    {
        return $coupon->isUnique()
            ? $coupon->is_active
            : in_array($coupon->status(), ['active', 'scheduled'], true);
    }

    public function printWishCards(): void
    {
        abort_unless(auth()->user()?->can('coupons.view'), 403);

        $coupon = Coupon::find((int) $this->wishCouponId);

        if (! $coupon || ! $this->isPrintable($coupon)) {
            session()->flash('error', 'Choose an active coupon for the wish cards.');
            return;
        }

        if (empty($this->selectedOrders) || count($this->selectedOrders) > 300) {
            session()->flash('error', 'Select between 1 and 300 orders.');
            return;
        }

        $window = $coupon->isUnique() ? $this->cardWindow() : ['starts_at' => null, 'expires_at' => null];

        if ($coupon->isUnique() && ! $window['expires_at'] && $coupon->status() === 'expired') {
            session()->flash('error', 'The coupon dates have passed. Choose a validity period.');
            return;
        }

        $selected = array_map('intval', $this->selectedOrders);
        $orders   = Order::whereIn('id', $selected)->get(['id', 'customer_name', 'customer_phone'])
            ->sortBy(fn ($order) => array_search($order->id, $selected));

        // One card per order and coupon, so reprinting keeps the same code.
        $ids = DB::transaction(fn () => $orders->map(function (Order $order) use ($coupon, $window) {
            $card = CouponCard::firstOrNew(['coupon_id' => $coupon->id, 'order_id' => $order->id]);

            // A reprint keeps the dates the customer was already given.
            if (! $card->exists) {
                $card->fill($window);
            }

            $card->customer_name  = $order->customer_name;
            $card->customer_phone = $order->customer_phone;

            if ($coupon->isUnique() && ! $card->code) {
                $card->code = CouponCard::generateCode($coupon->code);
            }

            $card->save();

            return $card->id;
        })->values()->all());

        if (empty($ids)) {
            session()->flash('error', 'The selected orders were not found.');
            return;
        }

        $this->dispatch('open-new-tab', url: route('admin.coupons.cards.print', [
            'coupon' => $coupon->id,
            'ids'    => implode(',', $ids),
        ] + $this->cardQuery()));
    }
}
