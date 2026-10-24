<?php

namespace App\Livewire\Admin;

use App\Exceptions\Finance\PeriodClosedException;
use App\Models\Finance\FinanceSetting;
use App\Models\Finance\FinancialAccount;
use App\Models\Finance\StockIncident;
use App\Models\Order;
use App\Models\Product;
use App\Services\Finance\StockIncidentService;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.admin')]
#[Title('Stock Incidents')]
class StockIncidents extends Component
{
    use WithPagination;
    use \App\Livewire\Concerns\WithPerPage;

    // ── Filters ───────────────────────────────────────────────
    public string  $search       = '';
    public string  $typeFilter   = '';
    public string  $statusFilter = '';
    public string  $claimFilter  = '';
    public ?string $dateFrom     = null;
    public ?string $dateTo       = null;

    // ── Record form ───────────────────────────────────────────
    public bool    $showForm       = false;
    public string  $mode           = 'stock'; // stock | order
    public string  $token          = '';
    public string  $type           = 'internal_damaged';
    public ?string $incident_date  = null;
    public string  $reason         = '';
    public string  $note           = '';
    public string  $recipient_name = '';
    public string  $product_id     = '';
    public string  $quantity       = '1';
    public string  $orderSearch    = '';
    public ?int    $orderId        = null;
    public ?string $orderNumber    = null;
    public array   $orderLines     = [];

    // ── Claim ─────────────────────────────────────────────────
    public ?int    $claimingId       = null;
    public string  $claimAction      = 'file'; // file | pay
    public string  $claim_amount     = '';
    public string  $claim_account_id = '';
    public ?string $claim_date       = null;
    public string  $claim_ref        = '';
    public string  $claimToken       = '';

    // ── Reverse ───────────────────────────────────────────────
    public ?int    $reversingId   = null;
    public string  $reverseReason = '';
    public ?string $reverseDate   = null;

    public function mount(): void
    {
        abort_unless(auth()->user()->can('stock-incidents.view'), 403);

        // Opened from an order page: /admin/stock-incidents?order=123
        $orderId = (int) request()->query('order');

        if ($orderId && auth()->user()->can('stock-incidents.create')) {
            $this->startCreate('order');

            if ($order = Order::find($orderId)) {
                $this->prepareOrder($order);
            }
        }
    }

    public function updated($property): void
    {
        if (in_array($property, ['search', 'typeFilter', 'statusFilter', 'claimFilter', 'dateFrom', 'dateTo'], true)) {
            $this->resetPage();
        }
    }

    public function clearFilters(): void
    {
        $this->reset(['search', 'typeFilter', 'statusFilter', 'claimFilter', 'dateFrom', 'dateTo']);
        $this->resetPage();
    }

    // ── Record ────────────────────────────────────────────────

    public function startCreate(string $mode): void
    {
        abort_unless(auth()->user()->can('stock-incidents.create'), 403);

        $this->resetForm();
        $this->mode          = $mode === 'order' ? 'order' : 'stock';
        $this->type          = $this->mode === 'order' ? 'courier_lost' : 'internal_damaged';
        $this->token         = (string) Str::uuid();
        $this->incident_date = now()->toDateString();
        $this->showForm      = true;
    }

    public function cancel(): void
    {
        $this->resetForm();
    }

    public function loadOrder(): void
    {
        abort_unless(auth()->user()->can('stock-incidents.create'), 403);
        $this->resetErrorBag('orderSearch');

        $term = trim($this->orderSearch);

        if ($term === '') {
            return;
        }

        $order = Order::where(fn ($q) => $q->where('order_number', $term)
            ->orWhere('consignment_id', $term)
            ->orWhere('tracking_number', $term))->first();

        if (! $order) {
            $this->addError('orderSearch', "No order matches \"{$term}\".");
            return;
        }

        $this->prepareOrder($order);
    }

    private function prepareOrder(Order $order): void
    {
        try {
            $this->orderLines  = app(StockIncidentService::class)->pendingItems($order);
            $this->orderId     = $order->id;
            $this->orderNumber = $order->order_number;
            $this->orderSearch = '';
        } catch (DomainException $e) {
            $this->orderLines  = [];
            $this->orderId     = null;
            $this->orderNumber = null;
            $this->addError('orderSearch', $e->getMessage());
        }
    }

    public function save(StockIncidentService $service): void
    {
        abort_unless(auth()->user()->can('stock-incidents.create'), 403);
        $this->resetErrorBag('form');

        $kinds = collect(config('finance.incident_types'))->filter(fn ($d) => $d['kind'] === $this->mode)->keys()->all();

        $rules = [
            'type'          => ['required', 'in:' . implode(',', $kinds)],
            'incident_date' => ['required', 'date', 'before_or_equal:today'],
            'reason'        => ['nullable', 'string', 'max:255'],
            'note'          => ['nullable', 'string', 'max:1000'],
        ];

        if ($this->mode === 'order') {
            $rules['orderId']          = ['required', 'integer'];
            $rules['orderLines.*.qty'] = ['nullable', 'integer', 'min:0', 'max:100000'];
        } else {
            $rules['product_id']     = ['required', 'exists:products,id'];
            $rules['quantity']       = ['required', 'integer', 'min:1', 'max:100000'];
            $rules['recipient_name'] = ['nullable', 'string', 'max:150'];
        }

        $this->validate($rules, ['orderId.required' => 'Find the order first.']);

        try {
            if ($this->mode === 'order') {
                $rows = $service->recordOrderIncident(
                    Order::findOrFail($this->orderId),
                    $this->type,
                    collect($this->orderLines)->mapWithKeys(fn ($l) => [$l['id'] => (int) ($l['qty'] ?: 0)])->all(),
                    $this->incident_date,
                    $this->reason,
                    trim($this->note) ?: null,
                    $this->token,
                    auth()->user()
                );
            } else {
                $rows = $service->recordStockIncident(
                    $this->type,
                    (int) $this->product_id,
                    (int) $this->quantity,
                    $this->incident_date,
                    $this->reason,
                    trim($this->note) ?: null,
                    $this->recipient_name,
                    $this->token,
                    auth()->user()
                );
            }
        } catch (PeriodClosedException $e) {
            $this->addError('form', $e->getMessage() . ' Reopen it in Periods, or use a date in an open period.');
            return;
        } catch (DomainException|InvalidArgumentException $e) {
            $this->addError('form', $e->getMessage());
            return;
        }

        $this->resetForm();
        session()->flash('success', 'Recorded ' . $rows->pluck('number')->implode(', ') . '. Stock, ledger and order status are updated.');
    }

    // ── Claims ────────────────────────────────────────────────

    public function startClaim(int $id, string $action): void
    {
        abort_unless(auth()->user()->can('stock-incidents.claim'), 403);

        $incident = StockIncident::findOrFail($id);

        $this->claimingId       = $incident->id;
        $this->claimAction      = $action === 'pay' ? 'pay' : 'file';
        $this->claimToken       = (string) Str::uuid();
        $this->claim_date       = now()->toDateString();
        $this->claim_account_id = '';
        $this->claim_ref        = '';
        $this->claim_amount     = $this->claimAction === 'pay'
            ? number_format($incident->claim_outstanding, 2, '.', '')
            : number_format((float) $incident->total_cost, 2, '.', '');
        $this->resetValidation();
    }

    public function cancelClaim(): void
    {
        $this->reset(['claimingId', 'claim_amount', 'claim_account_id', 'claim_date', 'claim_ref', 'claimToken']);
        $this->resetValidation();
    }

    public function saveClaim(StockIncidentService $service): void
    {
        abort_unless(auth()->user()->can('stock-incidents.claim'), 403);

        $this->validate([
            'claim_amount' => ['required', 'numeric', 'min:0.01', 'max:99999999'],
            'claim_date'   => ['nullable', 'date', 'before_or_equal:today'],
            'claim_ref'    => ['nullable', 'string', 'max:100'],
        ]);

        $incident = StockIncident::findOrFail($this->claimingId);

        try {
            if ($this->claimAction === 'file') {
                $service->fileClaim($incident, (float) $this->claim_amount, auth()->user());
                $message = 'Claim filed.';
            } else {
                $this->validate(['claim_account_id' => ['required', 'exists:financial_accounts,id']], [
                    'claim_account_id.required' => 'Choose the account that received the money.',
                ]);

                $service->recordClaimPayment(
                    $incident, (float) $this->claim_amount, (int) $this->claim_account_id,
                    $this->claim_date, $this->claim_ref, $this->claimToken, auth()->user()
                );
                $message = 'Compensation recorded.';
            }
        } catch (PeriodClosedException $e) {
            $this->addError('claim_amount', $e->getMessage());
            return;
        } catch (DomainException|InvalidArgumentException $e) {
            $this->addError('claim_amount', $e->getMessage());
            return;
        }

        $this->cancelClaim();
        session()->flash('success', $message);
    }

    public function rejectClaim(int $id, StockIncidentService $service): void
    {
        abort_unless(auth()->user()->can('stock-incidents.claim'), 403);

        try {
            $service->rejectClaim(StockIncident::findOrFail($id), auth()->user());
        } catch (DomainException $e) {
            session()->flash('error', $e->getMessage());
            return;
        }

        session()->flash('success', 'Claim marked as rejected. The loss stays written off.');
    }

    // ── Reverse ───────────────────────────────────────────────

    public function startReverse(int $id): void
    {
        abort_unless(auth()->user()->can('stock-incidents.reverse'), 403);

        $this->reversingId   = StockIncident::findOrFail($id)->id;
        $this->reverseReason = '';
        $this->reverseDate   = now()->toDateString();
        $this->resetValidation();
    }

    public function cancelReverse(): void
    {
        $this->reset(['reversingId', 'reverseReason', 'reverseDate']);
        $this->resetValidation();
    }

    public function confirmReverse(StockIncidentService $service): void
    {
        abort_unless(auth()->user()->can('stock-incidents.reverse'), 403);

        $this->validate([
            'reverseReason' => ['required', 'string', 'min:5', 'max:400'],
            'reverseDate'   => ['required', 'date', 'before_or_equal:today'],
        ], [
            'reverseReason.required' => 'A reason is required to reverse an incident.',
            'reverseReason.min'      => 'Please describe the reason in a few words.',
        ]);

        try {
            $service->reverse(StockIncident::findOrFail($this->reversingId), $this->reverseReason, $this->reverseDate, auth()->user());
        } catch (PeriodClosedException $e) {
            $this->addError('reverseDate', $e->getMessage());
            return;
        } catch (DomainException|InvalidArgumentException $e) {
            $this->addError('reverseDate', $e->getMessage());
            return;
        }

        $this->cancelReverse();
        session()->flash('success', 'Incident reversed. Stock, ledger entries and order status are restored.');
    }

    // ── Helpers / render ──────────────────────────────────────

    private function resetForm(): void
    {
        $this->reset([
            'showForm', 'token', 'reason', 'note', 'recipient_name', 'product_id',
            'orderSearch', 'orderId', 'orderNumber', 'orderLines', 'incident_date',
        ]);
        $this->quantity = '1';
        $this->resetValidation();
    }

    private function baseQuery()
    {
        return StockIncident::query()
            ->when($this->search !== '', fn ($q) => $q->where(fn ($q2) => $q2
                ->where('number', 'like', "%{$this->search}%")
                ->orWhere('order_number', 'like', "%{$this->search}%")
                ->orWhere('product_name', 'like', "%{$this->search}%")
                ->orWhere('recipient_name', 'like', "%{$this->search}%")))
            ->when($this->typeFilter !== '', fn ($q) => $q->where('type', $this->typeFilter))
            ->when($this->statusFilter !== '', fn ($q) => $q->where('status', $this->statusFilter))
            ->when($this->claimFilter !== '', fn ($q) => $q->where('claim_status', $this->claimFilter))
            ->when($this->dateFrom, fn ($q, $v) => $q->whereDate('incident_date', '>=', $v))
            ->when($this->dateTo, fn ($q, $v) => $q->whereDate('incident_date', '<=', $v));
    }

    public function render()
    {
        $user    = auth()->user();
        $canCost = $user->can('finance_sensitive.view_cost');

        $incidents = $this->baseQuery()
            ->orderByDesc('incident_date')
            ->orderByDesc('id')
            ->paginate($this->perPage);

        $posted = (clone $this->baseQuery())->where('status', StockIncident::STATUS_POSTED);

        $stats = [
            'loss'    => $canCost ? (float) (clone $posted)->where('type', '!=', 'sample')->sum('total_cost') : null,
            'samples' => $canCost ? (float) (clone $posted)->where('type', 'sample')->sum('total_cost') : null,
            'claims'  => (float) (clone $posted)->whereIn('claim_status', ['filed', 'partial'])->sum(DB::raw('claim_amount - claim_received')),
        ];

        return view('livewire.admin.stock-incidents', [
            'incidents'  => $incidents,
            'stats'      => $stats,
            'canCost'    => $canCost,
            'types'      => config('finance.incident_types'),
            'formTypes'  => collect(config('finance.incident_types'))->filter(fn ($d) => $d['kind'] === $this->mode),
            'products'   => $this->showForm && $this->mode === 'stock' ? Product::orderBy('name')->get(['id', 'name']) : collect(),
            'accounts'   => $this->claimingId && $this->claimAction === 'pay' ? FinancialAccount::active()->orderBy('name')->get(['id', 'name']) : collect(),
            'reversing'  => $this->reversingId ? StockIncident::find($this->reversingId) : null,
            'claiming'   => $this->claimingId ? StockIncident::find($this->claimingId) : null,
            'symbol'     => FinanceSetting::get('currency_symbol', '৳'),
        ]);
    }
}
