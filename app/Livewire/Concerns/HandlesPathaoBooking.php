<?php

namespace App\Livewire\Concerns;

use App\Models\Order;
use App\Services\PathaoBookingService;
use App\Services\PathaoService;
use Illuminate\Support\Facades\Log;

/**
 * Pathao booking form state. The host component must have $courierWeightGrams.
 */
trait HandlesPathaoBooking
{
    public ?string $pathaoStoreId = null;
    public bool $pathaoManual = false;

    public array $pathaoCities = [];
    public array $pathaoZones  = [];
    public array $pathaoAreas  = [];

    public ?int $pathaoCityId = null;
    public ?int $pathaoZoneId = null;
    public ?int $pathaoAreaId = null;

    public ?string $pathaoCityName = null;
    public ?string $pathaoZoneName = null;
    public ?string $pathaoAreaName = null;

    public int $pathaoDeliveryType = PathaoBookingService::DELIVERY_NORMAL;
    public int $pathaoItemType     = PathaoBookingService::ITEM_PARCEL;
    public string $pathaoInstruction = '';

    public ?float $pathaoPrice = null;
    public ?string $pathaoPriceError = null;

    public function getPathaoStoreOptionsProperty(): array
    {
        return app(PathaoService::class)->stores();
    }

    public function updatedPathaoManual(): void
    {
        $this->reset([
            'pathaoCityId', 'pathaoZoneId', 'pathaoAreaId',
            'pathaoCityName', 'pathaoZoneName', 'pathaoAreaName',
            'pathaoZones', 'pathaoAreas',
        ]);
        $this->clearPathaoPrice();

        if ($this->pathaoManual) {
            $this->pathaoCities = $this->loadPathaoList(fn (PathaoService $p) => $p->cities());
        }
    }

    public function updatedPathaoCityName($value): void
    {
        $this->pathaoCityId = $this->matchPathaoId($this->pathaoCities, $value);
        $this->reset(['pathaoZoneId', 'pathaoAreaId', 'pathaoZoneName', 'pathaoAreaName', 'pathaoAreas']);
        $this->clearPathaoPrice();

        $cityId = $this->pathaoCityId;
        $this->pathaoZones = $cityId
            ? $this->loadPathaoList(fn (PathaoService $p) => $p->zones($cityId))
            : [];
    }

    public function updatedPathaoZoneName($value): void
    {
        $this->pathaoZoneId = $this->matchPathaoId($this->pathaoZones, $value);
        $this->reset(['pathaoAreaId', 'pathaoAreaName']);
        $this->clearPathaoPrice();

        $zoneId = $this->pathaoZoneId;
        $this->pathaoAreas = $zoneId
            ? $this->loadPathaoList(fn (PathaoService $p) => $p->areas($zoneId))
            : [];
    }

    public function updatedPathaoAreaName($value): void
    {
        $this->pathaoAreaId = $this->matchPathaoId($this->pathaoAreas, $value);
    }

    public function updatedPathaoStoreId(): void      { $this->clearPathaoPrice(); }
    public function updatedPathaoDeliveryType(): void { $this->clearPathaoPrice(); }
    public function updatedPathaoItemType(): void     { $this->clearPathaoPrice(); }
    public function updatedCourierWeightGrams(): void { $this->clearPathaoPrice(); }

    public function checkPathaoPrice(int $orderId): void
    {
        abort_unless(auth()->user()->can('orders.edit'), 403);

        $this->clearPathaoPrice();

        try {
            $quote = app(PathaoBookingService::class)->price(
                Order::with('items')->findOrFail($orderId),
                $this->pathaoOptions()
            );

            $price = $quote['final_price'] ?? $quote['price'] ?? null;

            if (! is_numeric($price)) {
                throw new \RuntimeException('Pathao returned no price.');
            }

            $this->pathaoPrice = (float) $price;
        } catch (\Throwable $e) {
            Log::warning('Pathao price check failed', ['order' => $orderId, 'error' => $e->getMessage()]);
            $this->pathaoPriceError = $e->getMessage();
        }
    }

    protected function pathaoOptions(): array
    {
        if ($this->pathaoManual && (! $this->pathaoCityId || ! $this->pathaoZoneId)) {
            throw new \DomainException('Select a Pathao city and zone, or switch the location to automatic.');
        }

        return array_filter([
            'store_id'            => $this->pathaoStoreId,
            'city_id'             => $this->pathaoManual ? $this->pathaoCityId : null,
            'zone_id'             => $this->pathaoManual ? $this->pathaoZoneId : null,
            'area_id'             => $this->pathaoManual ? $this->pathaoAreaId : null,
            'delivery_type'       => $this->pathaoDeliveryType,
            'item_type'           => $this->pathaoItemType,
            'weight_grams'        => (int) $this->courierWeightGrams,
            'special_instruction' => trim($this->pathaoInstruction),
        ]);
    }

    protected function resetPathaoBooking(): void
    {
        $this->reset([
            'pathaoStoreId', 'pathaoManual', 'pathaoZones', 'pathaoAreas',
            'pathaoCityId', 'pathaoZoneId', 'pathaoAreaId',
            'pathaoCityName', 'pathaoZoneName', 'pathaoAreaName',
            'pathaoDeliveryType', 'pathaoItemType', 'pathaoInstruction',
        ]);
        $this->clearPathaoPrice();
    }

    private function clearPathaoPrice(): void
    {
        $this->pathaoPrice      = null;
        $this->pathaoPriceError = null;
    }

    private function matchPathaoId(array $list, $name): ?int
    {
        $match = collect($list)->first(fn ($row) => strcasecmp($row['name'], trim((string) $name)) === 0);

        return $match['id'] ?? null;
    }

    private function loadPathaoList(callable $loader): array
    {
        try {
            return $loader(app(PathaoService::class));
        } catch (\Throwable $e) {
            session()->flash('error', $e->getMessage());

            return [];
        }
    }
}
