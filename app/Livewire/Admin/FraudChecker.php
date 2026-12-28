<?php

namespace App\Livewire\Admin;

use App\Models\FraudList;
use App\Models\Order;
use App\Services\CourierLookupService;
use App\Services\RepeatOrderGuard;
use App\Support\BdPhone;
use App\Support\CourierReport;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('components.layouts.admin')]
#[Title('Fraud Checker')]
class FraudChecker extends Component
{
    private const PERMISSION      = 'fraud-checker.view';
    private const MAX_PER_MINUTE  = 20;

    #[Url(as: 'phone', except: '')]
    public string $phone = '';

    #[Locked]
    public string $checkedPhone = '';

    #[Locked]
    public ?array $result = null;

    /** Runs after the page is shown, for links such as ?phone=017... */
    public function loadFromLink(): void
    {
        if ($this->phone !== '' && $this->result === null) {
            $this->search();
        }
    }

    public function search(): void
    {
        $this->runCheck($this->phone, false);
    }

    public function recheck(): void
    {
        if ($this->checkedPhone !== '') {
            $this->runCheck($this->checkedPhone, true);
        }
    }
    public function retryCourier(string $courier): void
    {
        abort_unless(auth()->user()->can(self::PERMISSION), 403);

        if ($this->result === null) {
            return;
        }

        $this->resetValidation();
        $service = app(CourierLookupService::class);

        if ($wait = $service->retryAfter(auth()->id(), $this->checkedPhone, true)) {
            $this->addError('phone', "Too many checks. Try again in {$wait} seconds.");
            return;
        }

        try {
            set_time_limit(60);
            $this->result = $service->retry($this->result, $this->checkedPhone, $courier);
        } catch (\DomainException $e) {
            $this->addError('phone', $e->getMessage());
        } catch (\Throwable $e) {
            Log::error('Courier re-check failed', ['courier' => $courier, 'error' => $e->getMessage()]);
            $this->addError('phone', 'Could not re-check this courier. Please try again.');
        }
    }

    private function runCheck(string $input, bool $fresh): void
    {
        abort_unless(auth()->user()->can(self::PERMISSION), 403);

        $this->resetValidation();

        $service = app(CourierLookupService::class);
        $phone   = $service->normalizeInput($input);

        if ($phone === null) {
            $this->reset(['checkedPhone', 'result']);
            $this->addError('phone', 'Enter a valid 11-digit mobile number, e.g. 01712345678.');
            return;
        }

        if ($wait = $service->retryAfter(auth()->id(), $phone, $fresh)) {
            $this->addError('phone', "Too many checks. Try again in {$wait} seconds.");
            return;
        }

        try {
            set_time_limit(90); // several courier APIs are called one after another
            $result = $service->lookup($phone, $fresh);
        } catch (\Throwable $e) {
            Log::error('Fraud checker lookup failed', ['error' => $e->getMessage()]);
            $this->addError('phone', 'Could not complete the check. Please try again.');
            return;
        }

        $this->phone        = $phone;
        $this->checkedPhone = $phone;
        $this->result       = $result;
    }

    /** @return array{counts: array<string, int>, orders: \Illuminate\Support\Collection}|null */
    private function shopHistory(): ?array
    {
        $key = RepeatOrderGuard::phoneKey($this->checkedPhone);

        if (! $key || ! auth()->user()->can('orders.view')) {
            return null;
        }

        $statuses = Order::where('phone_key', $key)
            ->toBase()
            ->selectRaw('status, count(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        return [
            'counts' => [
                'total'     => (int) $statuses->sum(),
                'delivered' => (int) $statuses->get('delivered', 0),
                'returned'  => (int) $statuses->get('returned', 0) + (int) $statuses->get('returning', 0),
                'cancelled' => (int) $statuses->get('cancelled', 0),
            ],
            'orders' => Order::where('phone_key', $key)
                ->latest()
                ->limit(10)
                ->get(['id', 'order_number', 'customer_name', 'status', 'total', 'created_at']),
        ];
    }

    public function render()
    {
        $report = null;
        $shop   = null;
        $listed = null;

        if ($this->result !== null) {
            $report = CourierReport::build(
                $this->result['fraud'],
                $this->result['steadfast'],
                $this->result['pathao_rating'],
                $this->result['errors']
            );

            $shop   = auth()->user()->can('orders.view')
                ? app(CourierLookupService::class)->shopHistory($this->checkedPhone)
                : null;
            $listed = FraudList::where('type', 'phone')->where('value', $this->checkedPhone)->first();
        }

        return view('livewire.admin.fraud-checker', [
            'report' => $report,
            'shop'   => $shop,
            'listed' => $listed,
        ]);
    }
}
