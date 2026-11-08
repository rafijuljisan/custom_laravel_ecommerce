<?php

namespace App\Livewire\Concerns;

use App\Services\IncompleteOrderService;

/**
 * Adds incomplete-order capture to a checkout-style Livewire component.
 * The consuming component must define customer_name / customer_phone
 * properties, and implement ioSource() + ioCollectData().
 */
trait HasIncompleteOrderTracking
{
    protected function ioSource(): string
    {
        return 'checkout';
    }

    protected function ioLandingSlug(): ?string
    {
        return null;
    }

    /**
     * Override in the consuming component to supply extra fields
     * (address, cart snapshot, totals, etc).
     */
    protected function ioCollectData(): array
    {
        return [];
    }

    /**
     * Properties whose change triggers a lead save. Override to extend.
     */
    protected function ioTrackedProperties(): array
    {
        return ['customer_name', 'customer_phone'];
    }

    public function saveIncompleteOrder(?string $failedReason = null): void
    {
        // Cheap exit before collecting cart data: no valid phone, no lead yet.
        if (! IncompleteOrderService::isValidPhone((string) ($this->customer_phone ?? ''))) {
            return;
        }

        app(IncompleteOrderService::class)->save(
            source: $this->ioSource(),
            data: array_merge($this->ioCollectData(), [
                'name'  => $this->customer_name ?? '',
                'phone' => $this->customer_phone ?? '',
            ]),
            failedReason: $failedReason,
            landingSlug: $this->ioLandingSlug(),
        );
    }

    /**
     * Instant save, called from wire:blur on the contact inputs.
     */
    public function captureLead(): void
    {
        $this->saveIncompleteOrder();
    }

    /**
     * Call from the component's updated() hook.
     */
    protected function ioHandleUpdated(string $property): void
    {
        if (in_array($property, $this->ioTrackedProperties(), true)) {
            $this->saveIncompleteOrder();
        }
    }

    public function markIncompleteOrderRecovered(): void
    {
        app(IncompleteOrderService::class)->markRecovered($this->customer_phone ?? null);
    }
}
