<?php

namespace App\Livewire\Concerns;

use App\Services\RepeatOrderGuard;
use Illuminate\Contracts\Cache\Lock;
use Illuminate\Support\Facades\Cache;

trait HandlesRepeatOrders
{
    public ?array $repeatOrderPopup = null;

    protected ?Lock $repeatOrderLock = null;

    public function mountHandlesRepeatOrders(): void
    {
        app(RepeatOrderGuard::class)->deviceId();
    }

    public function closeRepeatOrderPopup(): void
    {
        $this->repeatOrderPopup = null;
    }

    /** False means the order must not be created. */
    protected function claimRepeatOrderSlot(?string $phone, array $productIds): bool
    {
        $guard = app(RepeatOrderGuard::class);

        if (! $guard->enabled()) {
            return true;
        }

        $deviceId = $guard->deviceId();

        // Stops two simultaneous submits (e.g. two tabs) both passing the check.
        $lock = Cache::lock('repeat-order:' . (RepeatOrderGuard::phoneKey($phone) ?? $deviceId), 15);

        if (! $lock->get()) {
            $this->addError('customer_name', 'আপনার অর্ডার প্রসেস হচ্ছে, একটু অপেক্ষা করুন।');

            return false;
        }

        if ($guard->isBlocked($phone, $deviceId, $productIds)) {
            $lock->release();
            $this->repeatOrderPopup = $guard->popupData();
            $this->saveIncompleteOrder('Repeat order blocked: customer needs a call back.');

            return false;
        }

        $this->repeatOrderLock = $lock;

        return true;
    }

    protected function releaseRepeatOrderSlot(): void
    {
        $this->repeatOrderLock?->release();
        $this->repeatOrderLock = null;
    }
}
