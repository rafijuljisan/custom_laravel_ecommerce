<?php

namespace App\Livewire\Admin\Finance;

use App\Livewire\Concerns\AuthorizesFinance;
use App\Models\Finance\FinanceSetting;
use App\Models\Finance\FinancialAccount;
use App\Models\Finance\ProductBundleItem;
use App\Models\Finance\Purchase;
use App\Models\Finance\PurchasePayment;
use App\Models\Finance\Vendor;
use App\Models\Product;
use App\Services\Finance\PurchaseService;
use DomainException;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use InvalidArgumentException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.admin')]
#[Title('Purchases')]
class Purchases extends Component
{
    use AuthorizesFinance, WithPagination;
    use \App\Livewire\Concerns\WithPerPage;

    // ── Filters ───────────────────────────────────────────────
    #[Url(as: 'payment')]
    public string  $paymentStatus = '';
    public ?string $dateFrom      = null;
    public ?string $dateTo        = null;
    public string  $vendorId      = '';
    public string  $search        = '';

    // ── New purchase form ─────────────────────────────────────
    public bool    $showForm      = false;
    public string  $purchaseToken = '';
    public ?string $purchase_date = null;
    public string  $vendor_id     = '';
    public string  $reference_no  = '';
    public string  $extra_cost    = '';
    public string  $notes         = '';
    public array   $lines         = [];

    public bool    $pay_now        = false;
    public string  $pay_amount     = '';
    public string  $pay_account_id = '';
    public string  $pay_reference  = '';

    // ── Details / payment / reversal / void ───────────────────
    public ?int    $viewId = null;

    public ?int    $payingId     = null;
    public string  $pm_amount    = '';
    public string  $pm_account_id = '';
    public ?string $pm_date      = null;
    public string  $pm_reference = '';

    public ?int    $reversingPaymentId = null;
    public string  $rp_reason          = '';
    public ?string $rp_date            = null;

    public ?int    $voidingId  = null;
    public string  $voidReason = '';

    public function mount(): void
    {
        $this->authorizeFinance('finance_purchases.view');
    }

    public function updated($property): void
    {
        if (in_array($property, ['paymentStatus', 'dateFrom', 'dateTo', 'vendorId', 'search'], true)) {
            $this->resetPage();
        }
    }

    public function clearFilters(): void
    {
        $this->reset(['paymentStatus', 'dateFrom', 'dateTo', 'vendorId', 'search']);
        $this->resetPage();
    }

    // ── New purchase ──────────────────────────────────────────

    public function startCreate(): void
    {
        $this->authorizeFinance('finance_purchases.create');

        $this->resetForm();
        $this->purchaseToken = (string) Str::uuid();
        $this->purchase_date = now()->toDateString();
        $this->lines         = [['product_id' => '', 'quantity' => '1', 'unit_cost' => '']];
        $this->showForm      = true;
    }

    public function cancel(): void
    {
        $this->resetForm();
    }

    public function addLine(): void
    {
        $this->lines[] = ['product_id' => '', 'quantity' => '1', 'unit_cost' => ''];
    }

    public function removeLine(int $index): void
    {
        unset($this->lines[$index]);
        $this->lines = array_values($this->lines);

        if (empty($this->lines)) {
            $this->lines = [['product_id' => '', 'quantity' => '1', 'unit_cost' => '']];
        }
    }

    public function save(PurchaseService $service): void
    {
        $this->authorizeFinance('finance_purchases.create');

        $rules = [
            'purchase_date'          => ['required', 'date', 'before_or_equal:today'],
            'vendor_id'              => ['required', Rule::exists('vendors', 'id')->where('is_active', true)],
            'reference_no'           => ['nullable', 'string', 'max:100'],
            'extra_cost'             => ['nullable', 'numeric', 'min:0', 'max:999999999'],
            'notes'                  => ['nullable', 'string', 'max:500'],
            'lines'                  => ['required', 'array', 'min:1', 'max:50'],
            'lines.*.product_id'     => ['required', 'integer', 'exists:products,id'],
            'lines.*.quantity'       => ['required', 'integer', 'min:1', 'max:1000000'],
            'lines.*.unit_cost'      => ['required', 'numeric', 'min:0', 'max:99999999'],
        ];

        if ($this->pay_now) {
            $rules['pay_amount']     = ['required', 'numeric', 'gt:0', 'max:999999999'];
            $rules['pay_account_id'] = ['required', Rule::exists('financial_accounts', 'id')->where('is_active', true)];
            $rules['pay_reference']  = ['nullable', 'string', 'max:100'];
        }

        $this->validate($rules, [
            'lines.*.product_id.required' => 'Select a product on every line.',
            'lines.*.unit_cost.required'  => 'Enter the unit cost on every line.',
        ]);

        [$subtotal, $total] = $this->formTotals();

        if ($this->pay_now && (float) $this->pay_amount - $total > 0.004) {
            $this->addError('pay_amount', 'The payment cannot be more than the purchase total (' . number_format($total, 2) . ').');
            return;
        }

        try {
            $purchase = $service->create([
                'idempotency_key' => $this->purchaseToken,
                'vendor_id'       => $this->vendor_id,
                'purchase_date'   => $this->purchase_date,
                'reference_no'    => trim($this->reference_no) ?: null,
                'extra_cost'      => $this->extra_cost === '' ? 0 : $this->extra_cost,
                'notes'           => trim($this->notes) ?: null,
            ], $this->lines, $this->pay_now ? [
                'amount'               => $this->pay_amount,
                'financial_account_id' => $this->pay_account_id,
                'payment_date'         => $this->purchase_date,
                'reference'            => trim($this->pay_reference) ?: null,
            ] : null, auth()->user());
        } catch (\App\Exceptions\Finance\PeriodClosedException $e) {
            session()->flash('error', $e->getMessage() . ' Reopen it in Periods, or use today\'s date instead.');
            return;
        } catch (DomainException|InvalidArgumentException $e) {
            session()->flash('error', $e->getMessage());
            return;
        }

        $this->resetForm();
        session()->flash('success', "Purchase {$purchase->number} recorded. Stock and average cost were updated.");
    }

    // ── Details ───────────────────────────────────────────────

    public function view(int $id): void
    {
        $this->viewId = Purchase::findOrFail($id)->id;
    }

    public function closeView(): void
    {
        $this->viewId = null;
    }

    // ── Payments ──────────────────────────────────────────────

    public function startPay(int $id): void
    {
        $this->authorizeFinance('finance_purchases.pay');

        $purchase = Purchase::findOrFail($id);

        if ($purchase->balance_due <= 0) {
            session()->flash('error', 'Nothing is owed on this purchase.');
            return;
        }

        $this->payingId      = $purchase->id;
        $this->pm_amount     = number_format($purchase->balance_due, 2, '.', '');
        $this->pm_account_id = '';
        $this->pm_date       = now()->toDateString();
        $this->pm_reference  = '';
        $this->resetValidation();
    }

    public function cancelPay(): void
    {
        $this->reset(['payingId', 'pm_amount', 'pm_account_id', 'pm_date', 'pm_reference']);
        $this->resetValidation();
    }

    public function savePayment(PurchaseService $service): void
    {
        $this->authorizeFinance('finance_purchases.pay');

        $this->validate([
            'pm_amount'     => ['required', 'numeric', 'gt:0', 'max:999999999'],
            'pm_account_id' => ['required', Rule::exists('financial_accounts', 'id')->where('is_active', true)],
            'pm_date'       => ['required', 'date', 'before_or_equal:today'],
            'pm_reference'  => ['nullable', 'string', 'max:100'],
        ]);

        try {
            $service->addPayment(Purchase::findOrFail($this->payingId), [
                'amount'               => $this->pm_amount,
                'financial_account_id' => $this->pm_account_id,
                'payment_date'         => $this->pm_date,
                'reference'            => trim($this->pm_reference) ?: null,
            ], auth()->user());
        } catch (DomainException|InvalidArgumentException $e) {
            $this->addError('pm_amount', $e->getMessage());
            return;
        }

        $this->cancelPay();
        session()->flash('success', 'Payment recorded and posted to the ledger.');
    }

    public function startReversePayment(int $paymentId): void
    {
        $this->authorizeFinance('finance_purchases.void');

        $this->reversingPaymentId = PurchasePayment::findOrFail($paymentId)->id;
        $this->rp_reason          = '';
        $this->rp_date            = now()->toDateString();
        $this->resetValidation();
    }

    public function cancelReversePayment(): void
    {
        $this->reset(['reversingPaymentId', 'rp_reason', 'rp_date']);
        $this->resetValidation();
    }

    public function confirmReversePayment(PurchaseService $service): void
    {
        $this->authorizeFinance('finance_purchases.void');

        $this->validate([
            'rp_reason' => ['required', 'string', 'min:5', 'max:400'],
            'rp_date'   => ['required', 'date'],
        ], [
            'rp_reason.required' => 'A reason is required to reverse a payment.',
            'rp_reason.min'      => 'Please describe the reason in a few words.',
        ]);

        try {
            $service->reversePayment(PurchasePayment::findOrFail($this->reversingPaymentId), $this->rp_reason, $this->rp_date, auth()->user());
        } catch (DomainException|InvalidArgumentException $e) {
            $this->addError('rp_date', $e->getMessage());
            return;
        }

        $this->cancelReversePayment();
        session()->flash('success', 'Payment reversed.');
    }

    // ── Void ──────────────────────────────────────────────────

    public function startVoid(int $id): void
    {
        $this->authorizeFinance('finance_purchases.void');

        $this->voidingId  = Purchase::findOrFail($id)->id;
        $this->voidReason = '';
        $this->resetValidation();
    }

    public function cancelVoid(): void
    {
        $this->reset(['voidingId', 'voidReason']);
        $this->resetValidation();
    }

    public function confirmVoid(PurchaseService $service): void
    {
        $this->authorizeFinance('finance_purchases.void');

        $this->validate(['voidReason' => ['required', 'string', 'min:5', 'max:400']], [
            'voidReason.required' => 'A reason is required to void a purchase.',
            'voidReason.min'      => 'Please describe the reason in a few words.',
        ]);

        try {
            $service->void(Purchase::findOrFail($this->voidingId), $this->voidReason, auth()->user());
        } catch (DomainException|InvalidArgumentException $e) {
            $this->addError('voidReason', $e->getMessage());
            return;
        }

        $this->cancelVoid();
        $this->viewId = null;
        session()->flash('success', 'Purchase voided and its stock removed.');
    }

    // ── Helpers ───────────────────────────────────────────────

    /** @return array{0: float, 1: float} [subtotal, total] */
    private function formTotals(): array
    {
        $subtotal = 0.0;

        foreach ($this->lines as $line) {
            $subtotal += round((int) ($line['quantity'] ?? 0) * (float) ($line['unit_cost'] ?? 0), 2);
        }

        return [round($subtotal, 2), round($subtotal + (float) ($this->extra_cost ?: 0), 2)];
    }

    private function resetForm(): void
    {
        $this->reset([
            'showForm', 'purchaseToken', 'purchase_date', 'vendor_id', 'reference_no', 'extra_cost', 'notes',
            'lines', 'pay_now', 'pay_amount', 'pay_account_id', 'pay_reference',
        ]);
        $this->resetValidation();
    }

    public function render()
    {
        $purchases = Purchase::query()
            ->with('vendor')
            ->withCount('items')
            ->when($this->paymentStatus !== '', fn ($q) => $q->where('payment_status', $this->paymentStatus)->where('status', Purchase::STATUS_RECEIVED))
            ->when($this->dateFrom, fn ($q, $v) => $q->whereDate('purchase_date', '>=', $v))
            ->when($this->dateTo, fn ($q, $v) => $q->whereDate('purchase_date', '<=', $v))
            ->when($this->vendorId !== '', fn ($q) => $q->where('vendor_id', (int) $this->vendorId))
            ->when($this->search !== '', fn ($q) => $q->where('reference_no', 'like', '%' . str_replace(['%', '_'], ['\%', '\_'], $this->search) . '%'))
            ->orderByDesc('purchase_date')
            ->orderByDesc('id')
            ->paginate($this->perPage);

        $due = Purchase::where('status', Purchase::STATUS_RECEIVED)
            ->selectRaw('COALESCE(SUM(total - paid_amount), 0) AS due, COUNT(CASE WHEN total - paid_amount > 0.004 THEN 1 END) AS open_count')
            ->first();

        [$formSubtotal, $formTotal] = $this->showForm ? $this->formTotals() : [0.0, 0.0];

        return view('livewire.admin.finance.purchases', [
            'purchases'      => $purchases,
            'totalDue'       => (float) $due->due,
            'openCount'      => (int) $due->open_count,
            'formSubtotal'   => $formSubtotal,
            'formTotal'      => $formTotal,
            'vendors'        => Vendor::orderBy('name')->get(['id', 'name', 'is_active']),
            'accounts'       => FinancialAccount::active()->orderBy('name')->get(['id', 'name']),
            'productOptions' => $this->showForm
                ? Product::whereNotIn('id', ProductBundleItem::select('bundle_product_id'))->orderBy('name')->get(['id', 'name'])
                : collect(),
            'viewing'        => $this->viewId ? Purchase::with(['items', 'payments.account', 'vendor'])->find($this->viewId) : null,
            'payingPurchase' => $this->payingId ? Purchase::with('vendor')->find($this->payingId) : null,
            'voidingPurchase' => $this->voidingId ? Purchase::find($this->voidingId) : null,
            'symbol'         => FinanceSetting::get('currency_symbol', '৳'),
        ]);
    }
}
