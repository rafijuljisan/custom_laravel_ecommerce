<?php

namespace App\Http\Controllers;

use App\Models\Coupon;
use App\Services\CouponService;
use App\Services\WishCardPdf;
use App\Support\WishCard;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class CouponCardController extends Controller
{
    private const MAX_CARDS = 300;

    public function print(Request $request, Coupon $coupon, WishCardPdf $pdf): Response
    {
        $coupon->load('products');

        $ids = collect(explode(',', (string) $request->query('ids')))
            ->map(fn ($id) => (int) $id)->filter()->unique()->take(self::MAX_CARDS)->values();

        if ($ids->isNotEmpty()) {
            $cards = $coupon->cards()->whereIn('id', $ids)->get()
                ->sortBy(fn ($card) => $ids->search($card->id))
                ->map(fn ($card) => [
                    'name' => $card->customer_name,
                    'code' => $coupon->isUnique() ? (string) $card->code : $coupon->code,
                    'starts_at'  => $coupon->isUnique() ? $card->starts_at : null,
                    'expires_at' => $coupon->isUnique() ? $card->expires_at : null,
                ])
                ->filter(fn ($card) => $card['code'] !== '')
                ->values()->all();
        } elseif ($request->boolean('preview')) {
            $dates = $request->validate(['from' => 'nullable|date', 'to' => 'nullable|date']);
            $cards = [[
                'name'       => null,
                'code'       => $coupon->isUnique() ? $coupon->code . '-SAMPLE' : $coupon->code,
                'starts_at'  => $coupon->isUnique() ? ($dates['from'] ?? null) : null,
                'expires_at' => $coupon->isUnique() ? ($dates['to'] ?? null) : null,
            ]];
        } else {
            abort_if($coupon->isUnique(), 422, 'Generate single-use cards from the coupon page first.');

            $quantity = min(self::MAX_CARDS, max(1, (int) $request->query('qty', 1)));
            $cards    = array_fill(0, $quantity, ['name' => null, 'code' => $coupon->code]);
        }

        abort_if(empty($cards), 404, 'No cards to print.');

        $filename = 'wish-cards-' . preg_replace('/[^A-Za-z0-9_-]+/', '-', $coupon->code) . '.pdf';

        return response($pdf->render($coupon, $cards, WishCard::options($request->query())), 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => 'inline; filename="' . $filename . '"',
        ]);
    }

    /** QR target: remembers the code so the cart and checkout apply it. */
    public function claim(string $code): RedirectResponse
    {
        session()->put(CouponService::SESSION_KEY, strtoupper($code));

        return redirect()->route('home');
    }
}
