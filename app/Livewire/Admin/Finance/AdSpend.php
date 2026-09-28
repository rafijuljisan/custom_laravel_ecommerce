<?php

namespace App\Livewire\Admin\Finance;

use App\Livewire\Concerns\AuthorizesFinance;
use App\Models\Finance\FinanceSetting;
use App\Models\Finance\FinancialAccount;
use App\Models\Finance\MarketingCampaign;
use App\Models\Finance\MarketingSpend;
use App\Services\Finance\MarketingService;
use DomainException;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use InvalidArgumentException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.admin')]
#[Title('Ad Spend')]
class AdSpend extends Component
{
    use AuthorizesFinance, WithPagination;
    use \App\Livewire\Concerns\WithPerPage;

    // Filters
    public string  $campaignFilter = '';
    public ?string $dateFrom       = null;
    public ?string $dateTo         = null;

    // Spend form
    public bool    $showForm             = false;
    public string  $token                = '';
    public string  $marketing_campaign_id = '';
    public ?string $spend_date           = null;
    public string  $amount               = '';
    public string  $amount_usd           = '';
    public string  $financial_account_id = '';
    public string  $reference            = '';
    public string  $notes                = '';

    // Top-up form
    public bool    $showTopUp        = false;
    public string  $tu_from          = '';
    public string  $tu_to            = '';
    public string  $tu_amount        = '';
    public ?string $tu_date          = null;
    public string  $tu_reference     = '';

    // Reverse
    public ?int    $reversingId   = null;
    public string  $reverseReason = '';
    public ?string $reverseDate   = null;

    public function mount(): void
    {
        $this->authorizeFinance('finance_marketing.view');
    }

    public function updated($property): void
    {
        if (in_array($property, ['campaignFilter', 'dateFrom', 'dateTo'], true)) {
            $this->resetPage();
        }
    }

    public function clearFilters(): void
    {
        $this->reset(['campaignFilter', 'dateFrom', 'dateTo']);
        $this->resetPage();
    }

    // ── Spend ─────────────────────────────────────────────────

    public function startCreate(): void
    {
        $this->authorizeFinance('finance_marketing.create');
        $this->resetForm();
        $this->token      = (string) Str::uuid();
        $this->spend_date = now()->toDateString();
        $this->showForm   = true;
    }

    public function cancel(): void
    {
        $this->resetForm();
    }

    public function save(MarketingService $service): void
    {
        $this->authorizeFinance('finance_marketing.create');

        $this->validate([
            'marketing_campaign_id' => ['required', Rule::exists('marketing_campaigns', 'id')->where('is_active', true)],
            'spend_date'            => ['required', 'date', 'before_or_equal:today'],
            'amount'                => ['required', 'numeric', 'gt:0', 'max:99999999'],
            'amount_usd'            => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'financial_account_id'  => ['required', Rule::exists('financial_accounts', 'id')->where('is_active', true)],
            'reference'             => ['nullable', 'string', 'max:100'],
            'notes'                 => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $service->logSpend([
                'idempotency_key'      => $this->token,
                'marketing_campaign_id' => $this->marketing_campaign_id,
                'spend_date'            => $this->spend_date,
                'amount'                => $this->amount,
                'amount_usd'            => $this->amount_usd,
                'financial_account_id'  => $this->financial_account_id,
                'reference'             => trim($this->reference) ?: null,
                'notes'                 => trim($this->notes) ?: null,
            ], auth()->user());
        } catch (DomainException|InvalidArgumentException $e) {
            session()->flash('error', $e->getMessage());
            return;
        }

        $this->resetForm();
        session()->flash('success', 'Spend logged and split across the campaign\'s products.');
    }

    // ── Top-up ────────────────────────────────────────────────

    public function startTopUp(): void
    {
        $this->authorizeFinance('finance_marketing.create');
        $this->reset(['tu_from', 'tu_to', 'tu_amount', 'tu_reference']);
        $this->tu_date  = now()->toDateString();
        $this->showTopUp = true;
    }

    public function cancelTopUp(): void
    {
        $this->showTopUp = false;
        $this->resetValidation();
    }

    public function saveTopUp(MarketingService $service): void
    {
        $this->authorizeFinance('finance_marketing.create');

        $this->validate([
            'tu_from'      => ['required', Rule::exists('financial_accounts', 'id')->where('is_active', true)],
            'tu_to'        => ['required', 'different:tu_from', Rule::exists('financial_accounts', 'id')->where('is_active', true)],
            'tu_amount'    => ['required', 'numeric', 'gt:0', 'max:99999999'],
            'tu_date'      => ['required', 'date', 'before_or_equal:today'],
            'tu_reference' => ['nullable', 'string', 'max:100'],
        ], [
            'tu_to.different' => 'Choose two different accounts.',
        ]);

        try {
            $service->topUp([
                'transfer_date'   => $this->tu_date,
                'from_account_id' => $this->tu_from,
                'to_account_id'   => $this->tu_to,
                'amount'          => $this->tu_amount,
                'reference'       => trim($this->tu_reference) ?: null,
            ], auth()->user());
        } catch (DomainException|InvalidArgumentException $e) {
            session()->flash('error', $e->getMessage());
            return;
        }

        $this->cancelTopUp();
        session()->flash('success', 'Wallet topped up.');
    }

    // ── Reverse ───────────────────────────────────────────────

    public function startReverse(int $id): void
    {
        $this->authorizeFinance('finance_marketing.reverse');

        $this->reversingId   = MarketingSpend::findOrFail($id)->id;
        $this->reverseReason = '';
        $this->reverseDate   = now()->toDateString();
        $this->resetValidation();
    }

    public function cancelReverse(): void
    {
        $this->reset(['reversingId', 'reverseReason', 'reverseDate']);
        $this->resetValidation();
    }

    public function confirmReverse(MarketingService $service): void
    {
        $this->authorizeFinance('finance_marketing.reverse');

        $this->validate([
            'reverseReason' => ['required', 'string', 'min:5', 'max:400'],
            'reverseDate'   => ['required', 'date'],
        ], [
            'reverseReason.required' => 'A reason is required to reverse a spend entry.',
            'reverseReason.min'      => 'Please describe the reason in a few words.',
        ]);

        try {
            $service->reverseSpend(MarketingSpend::findOrFail($this->reversingId), $this->reverseReason, $this->reverseDate, auth()->user());
        } catch (DomainException|InvalidArgumentException $e) {
            $this->addError('reverseDate', $e->getMessage());
            return;
        }

        $this->cancelReverse();
        session()->flash('success', 'Spend entry reversed.');
    }

    // ── Helpers ───────────────────────────────────────────────

    private function resetForm(): void
    {
        $this->reset([
            'showForm', 'token', 'marketing_campaign_id', 'spend_date', 'amount', 'amount_usd',
            'financial_account_id', 'reference', 'notes',
        ]);
        $this->resetValidation();
    }

    public function render()
    {
        $spends = MarketingSpend::query()
            ->with(['campaign.platform', 'account'])
            ->when($this->campaignFilter !== '', fn ($q) => $q->where('marketing_campaign_id', (int) $this->campaignFilter))
            ->when($this->dateFrom, fn ($q, $v) => $q->whereDate('spend_date', '>=', $v))
            ->when($this->dateTo, fn ($q, $v) => $q->whereDate('spend_date', '<=', $v))
            ->orderByDesc('spend_date')
            ->orderByDesc('id')
            ->paginate($this->perPage);

        $total = MarketingSpend::query()
            ->where('status', MarketingSpend::STATUS_POSTED)
            ->when($this->campaignFilter !== '', fn ($q) => $q->where('marketing_campaign_id', (int) $this->campaignFilter))
            ->when($this->dateFrom, fn ($q, $v) => $q->whereDate('spend_date', '>=', $v))
            ->when($this->dateTo, fn ($q, $v) => $q->whereDate('spend_date', '<=', $v))
            ->sum('amount');

        return view('livewire.admin.finance.ad-spend', [
            'spends'    => $spends,
            'total'     => (float) $total,
            'campaigns' => MarketingCampaign::where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'accounts'  => FinancialAccount::active()->orderBy('name')->get(['id', 'name']),
            'reversing' => $this->reversingId ? MarketingSpend::find($this->reversingId) : null,
            'symbol'    => FinanceSetting::get('currency_symbol', '৳'),
        ]);
    }
}
