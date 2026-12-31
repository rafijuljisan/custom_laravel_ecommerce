<?php

namespace App\Livewire\Admin\Finance;

use App\Livewire\Concerns\AuthorizesFinance;
use App\Models\Finance\CourierPayoutCheck;
use Livewire\Attributes\On;
use App\Models\Finance\CourierSettlement;
use App\Models\Finance\CourierSettlementLine;
use App\Models\Finance\FinanceSetting;
use App\Models\Finance\FinancialAccount;
use App\Models\Finance\OrderFinance;
use App\Models\Order;
use App\Models\SteadfastPaymentRequest;
use App\Services\Finance\CourierPayoutImporter;
use App\Services\Finance\CourierSettlementService;
use App\Services\SteadfastService;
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
#[Title('Courier Settlements')]
class Settlements extends Component
{
    use AuthorizesFinance, WithPagination;
    use \App\Livewire\Concerns\WithPerPage;

    // ── Filters ───────────────────────────────────────────────
    public string  $courierFilter = '';
    public ?string $dateFrom      = null;
    public ?string $dateTo        = null;

    // ── Form ──────────────────────────────────────────────────
    public bool    $showForm        = false;
    public string  $token           = '';
    public string  $courier         = 'steadfast';
    public ?string $settlement_date = null;
    public string  $account_id      = '';
    public string  $statement_ref   = '';
    public string  $other_charge    = '';
    public string  $notes           = '';
    public string  $orderSearch     = '';
    public string  $payoutId        = '';
    public array   $lines           = [];
    public bool    $payoutImportIncomplete = false;
    public ?float   $payoutExpectedTotal = null;
    public array    $importIssues = [];

    // ── Details / reverse ─────────────────────────────────────
    #[Url(as: 'open', except: null)]
    public ?int    $viewId        = null;
    public ?int    $reversingId   = null;
    public string  $reverseReason = '';
    public ?string $reverseDate   = null;

    // ── Warnings ──────────────────────────────────────────────
    public array   $payoutRows    = [];
    public string  $formError     = '';

    public function mount(): void
    {
        $this->authorizeFinance('finance_settlements.view');
    }

    public function updated($property, $value = null): void
    {
        if (in_array($property, ['courierFilter', 'dateFrom', 'dateTo'], true)) {
            $this->resetPage();
            return;
        }

        // Changing a parcel's outcome pre-fills sensible amounts.
        if (preg_match('/^lines\.(\d+)\.outcome$/', (string) $property, $m)) {
            $i = (int) $m[1];

            if (! isset($this->lines[$i])) {
                return;
            }

            if ($value === 'returned') {
                $this->lines[$i]['collected_amount'] = '0';
            } elseif ($value === 'delivered') {
                $this->lines[$i]['collected_amount'] = number_format((float) $this->lines[$i]['total'], 2, '.', '');

                foreach ($this->lines[$i]['items'] as $j => $item) {
                    $this->lines[$i]['items'][$j]['delivered'] = (string) $item['qty'];
                }
            }
        }
    }

    public function clearFilters(): void
    {
        $this->reset(['courierFilter', 'dateFrom', 'dateTo']);
        $this->resetPage();
    }

    // ── Form actions ──────────────────────────────────────────

    public function startCreate(): void
    {
        $this->authorizeFinance('finance_settlements.create');

        $this->resetForm();
        $this->token           = (string) Str::uuid();
        $this->settlement_date = now()->toDateString();
        $this->showForm        = true;
    }

    public function cancel(): void
    {
        $this->resetForm();
    }

    public function addOrder(): void
    {
        $this->authorizeFinance('finance_settlements.create');
        $this->resetErrorBag('orderSearch');

        $term = trim($this->orderSearch);

        if ($term === '') {
            return;
        }

        $order = Order::with('items')
            ->where(fn ($q) => $q->where('order_number', $term)->orWhere('consignment_id', $term)->orWhere('tracking_number', $term))
            ->first();

        if (! $order) {
            $this->addError('orderSearch', "No order matches \"{$term}\".");
            return;
        }

        if ($error = $this->appendLine($order)) {
            $this->addError('orderSearch', $error);
            return;
        }

        $this->orderSearch = '';
    }

    /** Pull in every delivered parcel of this courier that has not been paid yet. */
    public function loadUnsettled(CourierSettlementService $service): void
    {
        $this->authorizeFinance('finance_settlements.create');

        $orders = $service->unsettledDeliveredQuery($this->courier)
            ->with('items')
            ->orderBy('created_at')
            ->limit(100)
            ->get();

        $added = 0;

        foreach ($orders as $order) {
            if ($this->appendLine($order) === null) {
                $added++;
            }
        }

        session()->flash($added > 0 ? 'success' : 'error', $added > 0
            ? "{$added} delivered parcel(s) added. Remove any that are not on the statement."
            : 'No unpaid delivered parcels found for this courier.');
    }

    #[On('reconcile-steadfast-payout')]
    public function reconcileFromList(CourierPayoutImporter $importer, string $paymentId): void
    {
        $this->importSteadfastPayout($importer, $paymentId);
    }

    /** Prefill the whole form from one Steadfast payout; posting requires a complete reconciliation. */
    public function importSteadfastPayout(CourierPayoutImporter $importer, ?string $paymentId = null): void
    {
        $this->authorizeFinance('finance_settlements.create');
        $this->resetErrorBag('payoutId');

        $id = trim($paymentId ?? $this->payoutId);
        $this->payoutId = $id;

        if ($id === '') {
            $this->addError('payoutId', 'Enter the Steadfast payout ID, e.g. SFC-32295295.');
            return;
        }

        try {
            $data = $importer->steadfastPrefill($id);
        } catch (\Throwable $e) {
            $this->addError('payoutId', 'Could not load that payout: ' . $e->getMessage());
            return;
        }

        if ($data['status'] !== 'paid') {
            $this->addError('payoutId', "Payout {$data['payment_id']} is \"{$data['status']}\", not paid yet. Import it once Steadfast has paid it.");
            return;
        }

        if (! $this->showForm) {
            $this->resetForm();
            $this->token    = (string) Str::uuid();
            $this->showForm = true;
        }

        $paidOn = $data['paid_at'] ? \Illuminate\Support\Carbon::parse($data['paid_at'])->toDateString() : now()->toDateString();

        $this->courier         = 'steadfast';
        $this->statement_ref   = $data['payment_id'];
        $this->settlement_date = min($paidOn, now()->toDateString());
        $this->other_charge    = number_format($data['payout_deductions'], 2, '.', '');
        $this->notes           = sprintf('Steadfast payout deductions: due_bills %s; collection charges %s.', number_format($data['due_bills'], 2, '.', ''), number_format($data['cod_charges'], 2, '.', ''));
        $this->payoutExpectedTotal = (float) $data['total'];
        $this->lines           = [];
        $this->payoutImportIncomplete = false;

         $added    = 0;
        $partials = 0;
        $issues   = [];

        $ignored = CourierPayoutCheck::ignoredFor($data['payment_id']);

        $this->payoutRows = collect($data['rows'])
            ->reject(fn ($r) => isset($ignored[$r['consignment_id']]) && $r['cod_amount'] == 0)
            ->map(fn ($r) => collect($r)->only(['invoice', 'consignment_id', 'recipient', 'phone', 'cod_amount'])->all())
            ->values()
            ->all();

        foreach ($data['rows'] as $row) {
            if (isset($ignored[$row['consignment_id']]) && $row['cod_amount'] == 0) {
                continue;
            }

            $label = $row['invoice'] !== ''
                ? $row['invoice']
                : trim("CN {$row['consignment_id']} ({$row['recipient']}, {$row['phone']}, {$row['cod_amount']})");

            if ($row['outcome'] === null) {
                $issues[] = "{$label} is \"{$row['status']}\" — add it by hand (courier collected {$row['cod_amount']}; parcel charges unavailable)";
                continue;
            }

            $order = Order::with('items')
                ->where(function ($q) use ($row) {
                    if ($row['invoice'] !== '') {
                        $q->orWhere('order_number', $row['invoice']);
                    }

                    if ($row['consignment_id'] !== '') {
                        $q->orWhere('consignment_id', $row['consignment_id']);
                    }
                })
                ->first();

            if (! $order) {
                $issues[] = $row['invoice'] === ''
                    ? "{$label} is not linked to any order — open the order, use \"Link Steadfast parcel\", then import again"
                    : "{$row['invoice']} was not found in your orders";
                continue;
            }

            if ($error = $this->appendLine($order)) {
                $issues[] = $error;
                continue;
            }

            $i = array_key_last($this->lines);

            $this->lines[$i]['outcome']          = $row['outcome'];
            $this->lines[$i]['collected_amount'] = number_format($row['collected'], 2, '.', '');
            $this->lines[$i]['delivery_charge']  = number_format($row['delivery_charge'], 2, '.', '');
            $this->lines[$i]['cod_fee']          = number_format($row['cod_fee'], 2, '.', '');
            $this->lines[$i]['return_charge']    = number_format($row['return_charge'] ?? 0, 2, '.', '');

            // Steadfast only reports the COD amount for a partial delivery, not
            // which items arrived, so the quantities must be confirmed by hand.
            if ($row['outcome'] === 'partial') {
                $units = collect($this->lines[$i]['items'])->sum(fn ($it) => (int) $it['qty']);

                // One unit: a partial can only mean it came back and just the courier
                // charge was collected, so 0 delivered is certain. With several units
                // Steadfast does not say which arrived, so leave blank to be confirmed.
                foreach ($this->lines[$i]['items'] as $j => $item) {
                    $this->lines[$i]['items'][$j]['delivered'] = $units === 1 ? '0' : '';
                }

                if ($units > 1) {
                    $partials++;
                }
            }

            $added++;
        }

        $this->payoutImportIncomplete = ! empty($issues);
        $this->importIssues           = $issues;
        $net     = $this->formTotals()['net'];
        $message = "Imported {$added} parcel(s) from {$data['payment_id']}. Net {$net} vs Steadfast total {$data['total']}.";

        if (abs($net - $data['total']) >= 0.5) {
            $message .= ' The two do not match — check the skipped parcels before saving.';
        }



        if ($partials > 0) {
            $message .= " {$partials} partial delivery parcel(s) need the delivered item quantities confirmed before posting.";
        }

        if (! empty($issues)) {
            $message .= ' Skipped: ' . implode('; ', $issues) . '.';
        }

        session()->flash($added > 0 && empty($issues) ? 'success' : 'error', $message);
    }

    public function removeLine(int $index): void
    {
        unset($this->lines[$index]);
        $this->lines = array_values($this->lines);
    }

    public function save(CourierSettlementService $service): void
    {
        $this->authorizeFinance('finance_settlements.create');

        if ($missing = $this->missingParcels()) {
            session()->flash('error', count($missing) . ' parcel(s) missing from this settlement. See the red list.');
            return;
        }

        if ($this->payoutImportIncomplete) {
            session()->flash('error', 'This payout has unmatched or unsupported parcels. Cancel this form and reconcile every parcel before posting.');
            return;
        }

        if ($this->payoutExpectedTotal !== null && abs($this->formTotals()['net'] - $this->payoutExpectedTotal) >= 0.5) {
            session()->flash('error', 'Settlement net does not match the Steadfast payout total. Adjust the aggregate deduction only after checking the payout statement.');
            return;
        }

        $this->validate([
            'courier'                        => ['required', Rule::in(array_keys(config('finance.couriers')))],
            'settlement_date'                => ['required', 'date', 'before_or_equal:today'],
            'account_id'                     => ['nullable', Rule::exists('financial_accounts', 'id')->where('is_active', true)],
            'statement_ref'                  => ['nullable', 'string', 'max:100'],
            'other_charge'                   => ['nullable', 'numeric', 'min:0', 'max:999999999'],
            'notes'                          => ['nullable', 'string', 'max:500'],
            'lines'                          => ['required', 'array', 'min:1', 'max:200'],
            'lines.*.order_id'               => ['required', 'integer'],
            'lines.*.outcome'                => ['required', Rule::in(array_keys(config('finance.settlement_outcomes')))],
            'lines.*.collected_amount'       => ['required', 'numeric', 'min:0', 'max:99999999'],
            'lines.*.delivery_charge'        => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'lines.*.cod_fee'                => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'lines.*.return_charge'          => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'lines.*.items.*.delivered'      => ['nullable', 'integer', 'min:0', 'max:100000'],
        ], [
            'lines.required' => 'Add at least one parcel.',
        ]);

        foreach ($this->lines as $line) {
            if (($line['outcome'] ?? null) !== 'partial') {
                continue;
            }

            foreach ($line['items'] ?? [] as $item) {
                $raw = trim((string) ($item['delivered'] ?? ''));

                if ($raw === '') {
                    $this->addError('lines', "{$line['order_number']}: enter how many of \"{$item['name']}\" were delivered (0 if it came back).");
                    return;
                }

                if ((int) $raw > (int) $item['qty']) {
                    $this->addError('lines', "{$line['order_number']}: delivered quantity for \"{$item['name']}\" cannot exceed {$item['qty']}.");
                    return;
                }
            }
        }

        if (abs($this->formTotals()['net']) >= 0.005 && $this->account_id === '') {
            $this->addError('account_id', 'Choose the account that received the payout.');
            return;
        }

        $payload = array_map(fn ($l) => [
            'order_id'         => $l['order_id'],
            'outcome'          => $l['outcome'],
            'collected_amount' => $l['collected_amount'] ?: 0,
            'delivery_charge'  => $l['delivery_charge'] ?: 0,
            'cod_fee'          => $l['cod_fee'] ?: 0,
            'return_charge'    => $l['return_charge'] ?: 0,
            'delivered_items'  => collect($l['items'] ?? [])
                ->mapWithKeys(fn ($i) => [$i['order_item_id'] => (int) ($i['delivered'] ?: 0)])
                ->all(),
        ], $this->lines);

        try {
            $settlement = $service->create([
                'idempotency_key'      => $this->token,
                'courier'              => $this->courier,
                'settlement_date'      => $this->settlement_date,
                'financial_account_id' => $this->account_id ?: null,
                'statement_ref'        => trim($this->statement_ref) ?: null,
                'other_charge'         => $this->other_charge === '' ? 0 : $this->other_charge,
                'notes'                => trim($this->notes) ?: null,
            ], $payload, auth()->user());
        } catch (\App\Exceptions\Finance\PeriodClosedException $e) {
            session()->flash('error', $e->getMessage() . ' Reopen it in Periods, or use today\'s date instead.');
            return;
        } catch (DomainException|InvalidArgumentException $e) {
            session()->flash('error', $e->getMessage());
            return;
        }

        $this->resetForm();
        $this->dispatch('settlement-posted');
        session()->flash('success', "Settlement {$settlement->number} posted: revenue, cost of goods, courier charges and the payout are in the ledger.");
    }

    // ── Details / reverse ─────────────────────────────────────

    public function view(int $id): void
    {
        $this->viewId = CourierSettlement::findOrFail($id)->id;
    }

    public function closeView(): void
    {
        $this->viewId = null;
    }

    public function startReverse(int $id): void
    {
        $this->authorizeFinance('finance_settlements.reverse');

        $this->reversingId   = CourierSettlement::findOrFail($id)->id;
        $this->reverseReason = '';
        $this->reverseDate   = now()->toDateString();
        $this->resetValidation();
    }

    public function cancelReverse(): void
    {
        $this->reset(['reversingId', 'reverseReason', 'reverseDate']);
        $this->resetValidation();
    }

    public function confirmReverse(CourierSettlementService $service): void
    {
        $this->authorizeFinance('finance_settlements.reverse');

        $this->validate([
            'reverseReason' => ['required', 'string', 'min:5', 'max:400'],
            'reverseDate'   => ['required', 'date'],
        ], [
            'reverseReason.required' => 'A reason is required to reverse a settlement.',
            'reverseReason.min'      => 'Please describe the reason in a few words.',
        ]);

        try {
            $service->reverse(CourierSettlement::findOrFail($this->reversingId), $this->reverseReason, $this->reverseDate, auth()->user());
        } catch (DomainException|InvalidArgumentException $e) {
            $this->addError('reverseDate', $e->getMessage());
            return;
        }

        $this->cancelReverse();
        $this->viewId = null;
        session()->flash('success', 'Settlement reversed. The parcels are back to awaiting payout.');
    }

    // ── Helpers ───────────────────────────────────────────────

    /** @return string|null an error message, or null when the parcel was added */
    private function appendLine(Order $order): ?string
    {
        if (collect($this->lines)->contains('order_id', $order->id)) {
            return "{$order->order_number} is already in this settlement.";
        }

        if (CourierSettlementLine::where('order_id', $order->id)->where('status', 'posted')->exists()) {
            return "{$order->order_number} is already on another settlement.";
        }

        $finance = OrderFinance::with('items')->where('order_id', $order->id)->first();

        if ($finance && $finance->items->isNotEmpty()) {
            $items = $finance->items
                ->filter(fn ($i) => $i->pendingUnits() > 0)
                ->map(fn ($i) => [
                    'order_item_id' => $i->order_item_id,
                    'name'          => $i->product_name,
                    'qty'           => $i->pendingUnits(),
                    'delivered'     => (string) $i->pendingUnits(),
                ])
                ->values()
                ->all();
        } else {
            $items = $order->items
                ->map(fn ($i) => [
                    'order_item_id' => $i->id,
                    'name'          => $i->product_name,
                    'qty'           => (int) $i->quantity,
                    'delivered'     => (string) $i->quantity,
                ])
                ->values()
                ->all();
        }

        if (empty($items)) {
            return "{$order->order_number} has no units left to settle.";
        }

        $outcome = in_array($order->status, ['cancelled', 'returned'], true) ? 'returned' : 'delivered';

        $this->lines[] = [
            'order_id'         => $order->id,
            'order_number'     => $order->order_number,
            'customer'         => $order->customer_name,
            'status'           => $order->status,
            'courier'          => $order->courier ?: ($order->isDirectDelivery() ? 'direct' : null),
            'consignment'      => $order->consignment_id,
            'total'            => (float) $order->total,
            'legacy'           => ! $finance,
            'outcome'          => $outcome,
            'collected_amount' => $outcome === 'returned'
                ? '0'
                : number_format((float) ($order->courier_collected_amount ?? $order->total), 2, '.', ''),
            'delivery_charge'  => $order->courier_delivery_fee !== null ? number_format((float) $order->courier_delivery_fee, 2, '.', '') : '',
            'cod_fee'          => $order->courier_cod_fee !== null ? number_format((float) $order->courier_cod_fee, 2, '.', '') : '',
            'return_charge'    => '',
            'items'            => $items,
        ];

        return null;
    }

    /** @return array{collected: float, charges: float, other: float, net: float} */
    private function formTotals(): array
    {
        $collected = 0.0;
        $charges   = 0.0;

        foreach ($this->lines as $l) {
            $collected += (float) ($l['collected_amount'] ?: 0);
            $charges   += (float) ($l['delivery_charge'] ?: 0) + (float) ($l['cod_fee'] ?: 0) + (float) ($l['return_charge'] ?: 0);
        }

        $other = (float) ($this->other_charge ?: 0);

        return [
            'collected' => round($collected, 2),
            'charges'   => round($charges, 2),
            'other'     => round($other, 2),
            'net'       => round($collected - $charges - $other, 2),
        ];
    }

    /** Ignore a 0 COD parcel that is not a sale (such as a Steadfast return parcel), then reload the payout. */
    public function ignoreNonOrderParcel(CourierPayoutImporter $importer, string $consignmentId): void
    {
        $this->authorizeFinance('finance_settlements.create');

        $row = collect($this->payoutRows)->firstWhere('consignment_id', $consignmentId);
        $key = CourierPayoutCheck::keyFor($this->statement_ref);

        if (! $row || $consignmentId === '' || $key === '' || (float) $row['cod_amount'] != 0) {
            session()->flash('error', 'Only a payout parcel with 0 COD can be ignored.');
            return;
        }

        $check = CourierPayoutCheck::firstOrCreate(
            ['payment_key' => $key],
            ['payment_id' => $this->statement_ref]
        );

        $ignored = $check->ignored ?? [];
        $ignored[$consignmentId] = [
            'reason' => 'Not a customer order (return parcel)',
            'by'     => auth()->user()->name,
            'at'     => now()->toDateTimeString(),
        ];

        $check->update([
            'ignored' => $ignored,
            'issues'  => collect($check->issues ?? [])->where('consignment_id', '!=', $consignmentId)->values()->all(),
        ]);

        activity('finance')
            ->performedOn($check)
            ->withProperties(['consignment_id' => $consignmentId])
            ->log('payout_parcel_ignored');

        $this->formError = '';
        $this->importSteadfastPayout($importer, $this->statement_ref);
    }

    /** Payout parcels that are not in the form. */
    private function missingParcels(): array
    {
        $numbers      = array_column($this->lines, 'order_number');
        $consignments = array_map('strval', array_filter(array_column($this->lines, 'consignment')));

        return array_values(array_filter($this->payoutRows, fn ($r) => ! in_array($r['invoice'], $numbers, true)
            && ! in_array($r['consignment_id'], $consignments, true)));
    }

    private function resetForm(): void
    {
        $this->reset(['payoutRows', 'formError']);
        $this->reset([
            'showForm', 'token', 'courier', 'settlement_date', 'account_id', 'statement_ref', 'payoutImportIncomplete', 'payoutExpectedTotal', 'importIssues',
            'other_charge', 'notes', 'orderSearch', 'lines',
        ]);
        $this->resetValidation();
    }

    public function render(CourierSettlementService $service)
    {
        $settlements = CourierSettlement::query()
            ->with('account')
            ->when($this->courierFilter !== '', fn ($q) => $q->where('courier', $this->courierFilter))
            ->when($this->dateFrom, fn ($q, $v) => $q->whereDate('settlement_date', '>=', $v))
            ->when($this->dateTo, fn ($q, $v) => $q->whereDate('settlement_date', '<=', $v))
            ->orderByDesc('settlement_date')
            ->orderByDesc('id')
            ->paginate($this->perPage);

        $steadfastPayments = [];
        $steadfastPaymentsError = null;

        try {
            $steadfastPayments = app(SteadfastService::class)->payments(1);
        } catch (\Throwable $e) {
            $steadfastPaymentsError = $e->getMessage();
        }

        $owed = $service->unsettledDeliveredQuery()
            ->selectRaw('COUNT(*) AS parcels, COALESCE(SUM(total), 0) AS amount')
            ->first();

        $steadfastBalance = null;
        $steadfastBalanceError = null;

        try {
            $steadfastBalance = app(SteadfastService::class)->getBalance();
        } catch (\Throwable $e) {
            $steadfastBalanceError = $e->getMessage();
        }

        // Keep the last error on screen after the toast disappears.
        if (session()->has('error')) {
            $this->formError = (string) session('error');
        } elseif (session()->has('success')) {
            $this->formError = '';
        }

        return view('livewire.admin.finance.settlements', [
            'missingParcels' => $this->missingParcels(),
            'paymentRequests' => SteadfastPaymentRequest::latest('updated_at')->limit(10)->get(),
            'settlements' => $settlements,
            'parcelsOwed' => (int) ($owed->parcels ?? 0),
            'amountOwed'  => (float) ($owed->amount ?? 0),
            'steadfastPayments' => $steadfastPayments,
            'steadfastPaymentsError' => $steadfastPaymentsError,
            'steadfastBalance' => $steadfastBalance,
            'steadfastBalanceError' => $steadfastBalanceError,
            'totals'      => $this->showForm ? $this->formTotals() : null,
            'accounts'    => FinancialAccount::active()->orderBy('name')->get(['id', 'name']),
            'viewing'     => $this->viewId ? CourierSettlement::with(['lines', 'account', 'creator'])->find($this->viewId) : null,
            'reversing'   => $this->reversingId ? CourierSettlement::find($this->reversingId) : null,
            'symbol'      => FinanceSetting::get('currency_symbol', '৳'),
        ]);
    }
}
