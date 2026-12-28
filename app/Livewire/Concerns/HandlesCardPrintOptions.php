<?php

namespace App\Livewire\Concerns;

use App\Models\CouponCardBackground;
use App\Support\WishCard;
use Livewire\Attributes\Computed;

trait HandlesCardPrintOptions
{
    public string $cardSize       = 'visiting';
    public $cardWidth             = 90;
    public $cardHeight            = 55;
    public string $cardLayout     = 'a4';
    public string $cardMode       = 'color';
    public string $cardTheme      = 'royal';
    public string $cardStyle      = 'panel';
    public $cardBackground        = '';
    public bool $cardBanglaDigits = true;
    public string $cardTextSize   = 'large';

    // Validity period, used by single-use cards only. 'coupon' = the coupon's own dates.
    public string $cardPeriod = 'coupon';
    public string $cardFrom   = '';
    public string $cardTo     = '';

    /** @return array{starts_at: ?string, expires_at: ?string} */
    protected function cardWindow(): array
    {
        if ($this->cardPeriod === 'custom') {
            $this->validate([
                'cardFrom' => 'required|date',
                'cardTo'   => 'required|date|after_or_equal:cardFrom|after_or_equal:today',
            ], [], ['cardFrom' => 'start date', 'cardTo' => 'end date']);

            return ['starts_at' => $this->cardFrom, 'expires_at' => $this->cardTo];
        }

        if (! array_key_exists($this->cardPeriod, WishCard::PERIODS)) {
            return ['starts_at' => null, 'expires_at' => null];
        }

        return [
            'starts_at'  => today()->toDateString(),
            'expires_at' => WishCard::periodEnd(today(), $this->cardPeriod)->toDateString(),
        ];
    }

    #[Computed]
    public function cardBackgrounds()
    {
        return CouponCardBackground::latest()->get();
    }

    protected function cardQuery(): array
    {
        return [
            'size'   => $this->cardSize,
            'w'      => $this->cardWidth,
            'h'      => $this->cardHeight,
            'layout' => $this->cardLayout,
            'mode'   => $this->cardMode,
            'theme'  => $this->cardTheme,
            'style'  => $this->cardStyle,
            'bg'     => (int) $this->cardBackground,
            'bn'     => (int) $this->cardBanglaDigits,
            'text'   => $this->cardTextSize,
        ];
    }
}
