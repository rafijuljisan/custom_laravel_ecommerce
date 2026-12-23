<?php

namespace App\Livewire\Admin\Finance;

use App\Livewire\Concerns\AuthorizesFinance;
use App\Models\Finance\CourierPayoutCheck;
use App\Services\Finance\PayoutReconciliationService;
use DomainException;
use Livewire\Attributes\On;
use Livewire\Component;

class PayoutReconciliation extends Component
{
    use AuthorizesFinance;

    private const BATCH = 5;

    /** @var array<int, string> check id => reason typed by the user */
    public array $reasons = [];

    public string $message = '';

    public function mount(): void
    {
        $this->authorizeFinance('finance_settlements.view');
    }

    #[On('settlement-posted')]
    public function reload(): void
    {
        $this->message = '';
    }

    public function fetchPayouts(PayoutReconciliationService $service): void
    {
        $this->authorizeFinance('finance_settlements.create');

        try {
            $count = $service->refreshList();
            $this->message = "Loaded {$count} paid payout(s) from Steadfast.";
        } catch (\Throwable $e) {
            $this->message = 'Could not load payouts: ' . $e->getMessage();
        }
    }

    public function checkNext(PayoutReconciliationService $service): void
    {
        $this->authorizeFinance('finance_settlements.create');

        $checks = CourierPayoutCheck::whereNotIn('payment_key', $service->postedKeys())
            ->orderByRaw('checked_at IS NOT NULL')
            ->orderBy('checked_at')
            ->limit(self::BATCH)
            ->get();

        foreach ($checks as $check) {
            $service->check($check);
        }

        $this->message = "Checked {$checks->count()} payout(s).";
    }

    public function check(int $id, PayoutReconciliationService $service): void
    {
        $this->authorizeFinance('finance_settlements.create');

        $service->check(CourierPayoutCheck::findOrFail($id));
        $this->message = '';
    }

    public function ignore(int $id, string $consignmentId, PayoutReconciliationService $service): void
    {
        $this->authorizeFinance('finance_settlements.create');

        try {
            $service->ignore(
                CourierPayoutCheck::findOrFail($id),
                $consignmentId,
                $this->reasons[$id] ?? '',
                auth()->user()->name
            );
        } catch (DomainException $e) {
            $this->message = $e->getMessage();

            return;
        }

        unset($this->reasons[$id]);
        $this->message = 'Parcel ignored.';
    }

    public function reconcile(int $id): void
    {
        $this->authorizeFinance('finance_settlements.create');

        $this->dispatch('reconcile-steadfast-payout', paymentId: CourierPayoutCheck::findOrFail($id)->payment_id);
        $this->message = 'The settlement form is open above. Choose the account, review and post.';
    }

    public function render(PayoutReconciliationService $service)
    {
        return view('livewire.admin.finance.payout-reconciliation', [
            'checks' => CourierPayoutCheck::whereNotIn('payment_key', $service->postedKeys())
                ->orderByDesc('payment_key')
                ->limit(30)
                ->get(),
        ]);
    }
}
