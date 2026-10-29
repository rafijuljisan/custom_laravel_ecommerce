<?php

namespace App\Livewire\Admin;

use Livewire\Component;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\WithPagination;
use App\Models\Order;
use App\Models\OrderStatusHistory;
use App\Notifications\OrderShippedNotification;
use App\Notifications\OrderDeliveredNotification;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Log;
use App\Services\FraudCheckService;
use App\Services\CourierService;
use App\Services\CarrybeeService;
use App\Services\AnalyticsService;
use App\Services\CustomerResolverService;
use App\Services\TrafficSource;
use App\Models\IncompleteOrder;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ShippingZone;
use App\Models\User;
use App\Notifications\NewOrderNotification;
use App\Notifications\OrderPlacedNotification;
use App\Rules\ValidBangladeshiPhone;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

#[Layout('components.layouts.admin')]
#[Title('Manage Orders')]
class Orders extends Component
{
    use WithPagination;
    use \App\Livewire\Concerns\WithPerPage {
        updatedPerPage as protected traitUpdatedPerPage;
    }

    public function updatedPerPage($value): void
    {
        $this->perPage = in_array((int) $value, $this->perPageOptions(), true) ? (int) $value : 15;
        $this->resetPage();
        $this->resetPage('incompletePage');
    }

    public string $mainTab = 'orders';

    /**
     * Single source of truth for the group tabs. Every order status appears in
     * exactly one group, so the tab counts always add up to the "All" total.
     * Flagged orders are NOT a group; they use the separate $flaggedOnly filter.
     */
    public const MACRO_GROUPS = [
        'pending'       => ['pending'],
        'processing'    => ['processing'],
        'schedule_hold' => ['scheduled', 'on_hold'],
        'transit'       => ['shipped', 'assigned_for_delivery'],
        'returns'       => ['returning', 'returned'],
        'cancelled'     => ['cancelled', 'lost'],
        'delivered'     => ['delivered'],
    ];

    public const SORTABLE_FIELDS = ['order_number', 'created_at', 'customer_name', 'payment_method', 'total', 'status'];

    /** Multi-select group tabs. Empty array = "All Orders". */
    public array $macroFilters = [];

    /**
     * Structured call outcomes for the Incomplete Orders tab. Key = stored value,
     * label/color used by the view for the badge + dropdown.
     */
    public const CALL_STATUSES = [
        // ── Start ─────────────────────────────────────────────────────────
        'not_called'       => ['label' => 'Not Contacted',     'color' => 'gray',   'group' => 'Start',    'attempt' => false],

        // ── Calls ─────────────────────────────────────────────────────────
        'answered'         => ['label' => 'Call Answered',     'color' => 'green',  'group' => 'Calls',    'attempt' => true],
        'no_answer'        => ['label' => 'No Answer',         'color' => 'amber',  'group' => 'Calls',    'attempt' => true],
        'busy'             => ['label' => 'Busy',              'color' => 'amber',  'group' => 'Calls',    'attempt' => true],
        'switched_off'     => ['label' => 'Switched Off',      'color' => 'red',    'group' => 'Calls',    'attempt' => true],
        'wrong_number'     => ['label' => 'Wrong Number',      'color' => 'red',    'group' => 'Calls',    'attempt' => true],
        'call_back_later'  => ['label' => 'Call Back Later',   'color' => 'blue',   'group' => 'Calls',    'attempt' => true],

        // ── Messages ──────────────────────────────────────────────────────
        'sms_sent'         => ['label' => 'SMS Sent',          'color' => 'sky',    'group' => 'Messages', 'attempt' => true],
        'whatsapp_sent'    => ['label' => 'WhatsApp Sent',     'color' => 'teal',   'group' => 'Messages', 'attempt' => true],
        'messenger_sent'   => ['label' => 'Messenger Sent',    'color' => 'purple', 'group' => 'Messages', 'attempt' => true],
        'msg_seen'         => ['label' => 'Message Seen',      'color' => 'sky',    'group' => 'Messages', 'attempt' => false],
        'msg_replied'      => ['label' => 'Replied',           'color' => 'green',  'group' => 'Messages', 'attempt' => false],
        'msg_no_reply'     => ['label' => 'No Reply',          'color' => 'amber',  'group' => 'Messages', 'attempt' => false],

        // ── Result ────────────────────────────────────────────────────────
        'will_order_later' => ['label' => 'Will Order Later',  'color' => 'blue',   'group' => 'Result',   'attempt' => false],
        'not_interested'   => ['label' => 'Not Interested',    'color' => 'rose',   'group' => 'Result',   'attempt' => false],
        'already_ordered'  => ['label' => 'Already Ordered',   'color' => 'teal',   'group' => 'Result',   'attempt' => false],
    ];
    public string $search        = '';
    public string $statusFilter  = '';
    public bool   $flaggedOnly   = false;
    public ?int   $viewingOrder  = null;

    // Quick-view drawer (separate from the full Details modal above — see viewOrder())
    public ?int   $quickViewOrderId = null;
    public string $quickViewWarehouseNote = '';

    // Table filters (new)
    public string $dateStart        = '';
    public string $dateEnd          = '';
    public string $orderLimitFilter = ''; // '', 'lt500', '500-1000', '1000-5000', 'gt5000'
    public string $methodFilter     = '';
    public string $courierFilter    = ''; // '', 'steadfast', 'pathao', 'redx', 'carrybee'
    public string $channelFilter    = ''; // '', 'online_store', 'facebook_shop', 'manual'
    public string $sourceFilter     = ''; // '', a TrafficSource key, or 'unknown'

    /** @var array<int, string> Product IDs (strings, as sent by the checkboxes). An order matches if it contains ANY of them. */
    public array  $productFilter    = [];
    public string $productSearch    = ''; // search box inside the Product dropdown; not a filter itself

    // Table sorting (new)
    #[Locked]
    public string $sortField     = 'created_at';
    #[Locked]
    public string $sortDirection = 'desc';

    // Incomplete Orders tab
    public string $incompleteSearch = '';

    // Customer / address edit fields
    public $edit_name    = '';
    public $edit_email   = '';
    public $edit_phone   = '';
    public $edit_address = '';
    public $edit_city    = '';
    public $edit_postal  = '';

    // Tracking fields
    public string $edit_tracking_number = '';
    public string $edit_tracking_url    = '';

    // Bulk selection
    public array  $selectedOrders = [];
    public bool   $selectAll      = false;
    public string $bulkStatus     = '';
    public string $selectedCourier = 'steadfast';

    // Bulk dispatch (design: sticky bar "Dispatch to Steadfast").
    // Carrybee/Pathao need per-order city/zone/area/store data that can't
    // be safely guessed for a whole batch, so bulk dispatch only supports
    // Steadfast and RedX (no extra location picker needed for RedX/Pathao —
    // matches the single-order bookShipment() logic already in this file).
    public string $bulkDispatchCourier = 'steadfast';

    // Thermal label print size: '2x3' or '3x3' (inches)
    public string $labelSize = '2x3';

    // Carrybee city/zone/area picker (only relevant when selectedCourier = 'carrybee')
    public array   $carrybeeCities  = [];
    public array   $carrybeeZones   = [];
    public array   $carrybeeAreas   = [];
    public ?int    $carrybeeCityId  = null;
    public ?int    $carrybeeZoneId  = null;
    public ?int    $carrybeeAreaId  = null;

    // Free-typed search text for the searchable City/Zone/Area inputs.
    // Resolved back to the numeric IDs above via the updated*Name() hooks.
    public ?string $carrybeeCityName = null;
    public ?string $carrybeeZoneName = null;
    public ?string $carrybeeAreaName = null;

    public int     $carrybeeDeliveryType = 1; // 1=Normal, 2=Express
    public ?string $carrybeeStoreId      = null; // pickup store chosen for this booking
    public $courierWeightGrams           = null; // parcel weight for this booking (grams)

    // Steadfast district/thana picker (only relevant when selectedCourier = 'steadfast').
    // Steadfast has no city/zone/area hierarchy — its ONLY location reference data is
    // /police_stations (district + thana). We pull that list live (cached) so the
    // picker always matches what Steadfast actually delivers to. If the API/cache is
    // unavailable, we fall back to the local BdDistrict/BdUpazila tables and flag it
    // in the UI so the admin knows the list may not be authoritative.
    public ?string $steadfastDistrictName = null;
    public ?string $steadfastThanaName    = null;
    public bool    $steadfastUsingFallback = false;

    /** @var array<string, array<int, string>>|null Cached per-request; district => [thanas] */
    private ?array $steadfastGroupedCache = null;

    // Confirm an incomplete order by phone → convert into a real order.
    // Only the incomplete order's ID is trusted from the client; everything
    // sensitive (IP, user agent, fbc, fbp, landing URL) is re-read from the DB.
    public ?int   $confirmingIncomplete = null;
    public string $ic_name      = '';
    public string $ic_phone     = '';
    public string $ic_email     = '';
    public string $ic_address   = '';
    public string $ic_city      = '';
    public string $ic_postal    = '';
    public string $ic_notes     = '';
    public ?int   $ic_zone_id   = null;
    public array  $ic_items     = [];
    public $ic_shipping_cost    = 0;
    public $ic_discount         = 0;
    public $ic_add_product_id   = null;
    public string $ic_payment_method = 'cod';
    public string $ic_traffic_source = 'messenger'; // manual orders only
    public bool   $manualOrder       = false; // true = "Create Order" modal (no incomplete order behind it)

    // Steadfast pickup request modal
    public bool   $showPickupModal = false;
    public string $pickupQty       = '';
    public string $pickupNote      = '';
    public string $pickupSummary   = '';

    // Cancel-reason popup (used by every cancel entry point)
    public bool   $showCancelModal = false;
    public string $cancelReason    = '';
    /** Bumped when the popup closes so status <select>s re-render and snap back. */
    public int    $statusSelectNonce = 0;

    /** @var array<int, int> */
    #[Locked]
    public array  $cancelOrderIds  = [];
    /** 'status' | 'flag_fraud' | 'bulk' */
    #[Locked]
    public string $cancelMode      = 'status';

    // ---------------------------------------------------------------
    // Pagination reset
    // ---------------------------------------------------------------

    public function updatingSearch(): void            { $this->resetPage(); }
    public function updatingStatusFilter(): void       { $this->resetPage(); }
    public function updatingFlaggedOnly(): void        { $this->resetPage(); }
    public function updatingDateStart(): void          { $this->resetPage(); }
    public function updatingDateEnd(): void            { $this->resetPage(); }
    public function updatingOrderLimitFilter(): void   { $this->resetPage(); }
    public function updatingMethodFilter(): void       { $this->resetPage(); }
    public function updatingCourierFilter(): void      { $this->resetPage(); }
    public function updatingChannelFilter(): void      { $this->resetPage(); }
    public function updatingSourceFilter(): void       { $this->resetPage(); }
    /**
     * Any filter change invalidates the current selection, otherwise bulk
     * actions could affect orders that are no longer visible.
     */
    public function updated($name): void
    {
        if (in_array($name, [
            'search', 'statusFilter', 'flaggedOnly', 'dateStart', 'dateEnd',
            'orderLimitFilter', 'methodFilter', 'courierFilter', 'channelFilter', 'sourceFilter',
        ], true)) {
            $this->clearSelection();
        }

        // Covers 'productFilter' and nested keys like 'productFilter.0'.
        // 'productSearch' is deliberately excluded: typing in the dropdown's search box
        // must not wipe the selection or jump pages.
        if (str_starts_with((string) $name, 'productFilter')) {
            $this->clearSelection();
            $this->resetPage();
        }
    }

    private function clearSelection(): void
    {
        $this->selectedOrders = [];
        $this->selectAll      = false;
    }

    /**
     * Multi-select group tabs. 'all' clears every group.
     */
    public function toggleMacro(string $group): void
    {
        if ($group === 'all') {
            $this->macroFilters = [];
        } elseif (array_key_exists($group, self::MACRO_GROUPS)) {
            // Single select: clicking the only active tab again returns to "All".
            $this->macroFilters = ($this->macroFilters === [$group]) ? [] : [$group];
        } else {
            return;
        }

        $this->clearSelection();
        $this->resetPage();
    }
    public function updatingIncompleteSearch(): void   { $this->resetPage('incompletePage'); }

    // ---------------------------------------------------------------
    // Sorting
    // ---------------------------------------------------------------

    public function sortBy(string $field): void
    {
        if (! in_array($field, self::SORTABLE_FIELDS, true)) {
            return;
        }

        $this->clearSelection();

        if ($this->sortField === $field) {
            $this->sortDirection = $this->sortDirection === 'asc' ? 'desc' : 'asc';
        } else {
            $this->sortField     = $field;
            $this->sortDirection = 'asc';
        }

        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->reset([
            'search', 'statusFilter', 'flaggedOnly', 'macroFilters',
            'dateStart', 'dateEnd', 'orderLimitFilter', 'methodFilter',
            'courierFilter', 'channelFilter', 'sourceFilter', 'productFilter', 'productSearch',
        ]);
        $this->clearSelection();
        $this->resetPage();
    }

    public function applyKpiFilter(string $filter): void
    {
        $this->resetFilters(); // Clears search, dates, and other dropdowns first

        if ($filter === 'active') {
            // Same groups the "Active Pipeline" card counts.
            $this->macroFilters = ['pending', 'processing', 'schedule_hold', 'transit'];
        } elseif ($filter === 'delivered') {
            $this->macroFilters = ['delivered'];
        } elseif ($filter === 'flagged') {
            $this->flaggedOnly = true;
        }
    }

    // ---------------------------------------------------------------
    // Base filtered query, shared by the table render() and CSV export
    // ---------------------------------------------------------------

    /**
     * Client state is never trusted: only positive integer IDs are used.
     *
     * @return array<int, int>
     */
    private function productFilterIds(): array
    {
        return array_values(array_unique(array_filter(array_map('intval', $this->productFilter))));
    }

    /**
     * Orders per traffic source for the current filters (status and source filters ignored,
     * so every source stays visible). One grouped query.
     *
     * @return array<int, array<string, mixed>>
     */
    private function sourceStats(): array
    {
        $rows = $this->filteredOrdersQuery(true, true)
            ->setEagerLoads([])
            ->toBase()
            ->selectRaw('traffic_source, status, count(*) as orders_count, coalesce(sum(total), 0) as amount')
            ->groupBy('traffic_source', 'status')
            ->get();

        $grouped = [];

        foreach ($rows as $row) {
            $key = $row->traffic_source ?: 'unknown';

            $grouped[$key] ??= [
                'key'       => $key,
                'label'     => TrafficSource::label($row->traffic_source),
                'count'     => 0,
                'delivered' => 0,
                'returned'  => 0,
                'cancelled' => 0,
                'amount'    => 0.0,
            ];

            $count = (int) $row->orders_count;

            $grouped[$key]['count']  += $count;
            $grouped[$key]['amount'] += (float) $row->amount;

            if ($row->status === 'delivered') {
                $grouped[$key]['delivered'] += $count;
            } elseif (in_array($row->status, ['returning', 'returned'], true)) {
                $grouped[$key]['returned'] += $count;
            } elseif (in_array($row->status, ['cancelled', 'lost'], true)) {
                $grouped[$key]['cancelled'] += $count;
            }
        }

        $list = array_map(function (array $g) {
            $done = $g['delivered'] + $g['returned'] + $g['cancelled'];
            $g['success_pct'] = $done > 0 ? round($g['delivered'] / $done * 100, 1) : null;

            return $g;
        }, array_values($grouped));

        usort($list, fn ($a, $b) => $b['count'] <=> $a['count']);

        return $list;
    }

    /** Remove a single product chip. */
    public function removeProductFilter(int $productId): void
    {
        $this->productFilter = array_values(array_filter(
            $this->productFilter,
            fn ($id) => (string) $id !== (string) $productId
        ));

        $this->clearSelection();
        $this->resetPage();
    }

    public function clearProductFilter(): void
    {
        $this->reset(['productFilter', 'productSearch']);
        $this->clearSelection();
        $this->resetPage();
    }

    /**
     * Count + amount per status bucket for the current filters (status filters ignored).
     * One grouped query; no eager loads.
     *
     * @return array<string, array{count: int, amount: float}>
     */
    private function productFilterStats(): array
    {
        $rows = $this->filteredOrdersQuery(true)
            ->setEagerLoads([])
            ->toBase()
            ->selectRaw('status, count(*) as orders_count, coalesce(sum(total), 0) as amount')
            ->groupBy('status')
            ->get()
            ->keyBy('status');

        $bucket = fn (array $statuses): array => [
            'count'  => (int) collect($statuses)->sum(fn ($s) => (int) ($rows->get($s)->orders_count ?? 0)),
            'amount' => (float) collect($statuses)->sum(fn ($s) => (float) ($rows->get($s)->amount ?? 0)),
        ];

        return [
            'total'     => $bucket($rows->keys()->all()),
            'delivered' => $bucket(['delivered']),
            'pending'   => $bucket(['pending', 'processing', 'scheduled', 'on_hold', 'shipped', 'assigned_for_delivery']),
            'returned'  => $bucket(['returning', 'returned']),
            'cancelled' => $bucket(['cancelled']),
        ];
    }

    /**
     * @param bool $ignoreStatus When true, the group tabs and the status dropdown are skipped
     *                           (used by the product stat cards so every status stays visible).
     */
    private function filteredOrdersQuery(bool $ignoreStatus = false, bool $ignoreSource = false)
    {
        return Order::with(['items', 'shippingZone', 'latestTrackingEvent'])
            ->when(! $ignoreStatus && ! empty($this->macroFilters), function ($q) {
                // Client state is never trusted: only known group keys are used.
                $statuses = collect($this->macroFilters)
                    ->filter(fn ($g) => isset(self::MACRO_GROUPS[$g]))
                    ->flatMap(fn ($g) => self::MACRO_GROUPS[$g])
                    ->unique()
                    ->values()
                    ->all();

                $q->whereIn('status', $statuses);
            })
            ->when($this->search, fn ($q) =>
                $q->where(fn ($q2) =>
                    $q2->where('order_number', 'like', "%{$this->search}%")
                       ->orWhere('customer_name', 'like', "%{$this->search}%")
                       ->orWhere('customer_email', 'like', "%{$this->search}%")
                       ->orWhere('customer_phone', 'like', "%{$this->search}%")
                )
            )
            ->when(! $ignoreStatus && $this->statusFilter, fn ($q) => $q->where('status', $this->statusFilter))
            ->when($this->flaggedOnly, fn ($q) => $q->where('is_flagged', true))
            ->when($this->methodFilter, fn ($q) => $q->where('payment_method', $this->methodFilter))
            ->when($this->courierFilter, fn ($q) => $this->courierFilter === Order::DELIVERY_DIRECT
                ? $q->where('delivery_method', Order::DELIVERY_DIRECT)
                : $q->where('courier', $this->courierFilter))
            ->when($this->channelFilter, fn ($q) => $q->where('sales_channel', $this->channelFilter))
            ->when(! $ignoreSource && $this->sourceFilter, fn ($q) => $this->sourceFilter === 'unknown'
                ? $q->whereNull('traffic_source')
                : $q->where('traffic_source', $this->sourceFilter))
            ->when(! empty($this->productFilter), fn ($q) =>
                $q->whereHas('items', fn ($items) => $items->whereIn('product_id', $this->productFilterIds()))
            )
            ->when($this->dateStart, fn ($q) => $q->whereDate('created_at', '>=', $this->dateStart))
            ->when($this->dateEnd, fn ($q) => $q->whereDate('created_at', '<=', $this->dateEnd))
            ->when($this->orderLimitFilter, function ($q) {
                match ($this->orderLimitFilter) {
                    'lt500'     => $q->where('total', '<', 500),
                    '500-1000'  => $q->whereBetween('total', [500, 1000]),
                    '1000-5000' => $q->whereBetween('total', [1000, 5000]),
                    'gt5000'    => $q->where('total', '>', 5000),
                    default     => null,
                };
            });
    }

    /**
     * Base query for the Incomplete tab, shared by render() and the CSV export.
     */
    private function filteredIncompleteQuery()
    {
        return IncompleteOrder::notRecovered()
            ->when($this->incompleteSearch, fn ($q) =>
                $q->where(fn ($q2) =>
                    $q2->where('name', 'like', "%{$this->incompleteSearch}%")
                       ->orWhere('phone', 'like', "%{$this->incompleteSearch}%")
                )
            )
            ->latest('last_activity_at');
    }

    // ---------------------------------------------------------------
    // Steadfast pickup request
    // ---------------------------------------------------------------

    /** @return array{address_id: string, police_station_id: string, address: string, contact: string} */
    private function pickupSettings(): array
    {
        $get = fn (string $key) => trim((string) \App\Models\Setting::get($key, ''));

        return [
            'address_id'        => $get('steadfast_pickup_address_id'),
            'police_station_id' => $get('steadfast_pickup_police_station_id'),
            'address'           => $get('steadfast_pickup_address'),
            'contact'           => $get('steadfast_pickup_contact'),
        ];
    }

    public function openPickupModal(): void
    {
        abort_unless(auth()->user()->can('orders.edit'), 403);

        $cfg = $this->pickupSettings();

        if (in_array('', $cfg, true)) {
            session()->flash('error', 'Pickup details are incomplete. Fill them in at Settings → Courier → Steadfast → Pickup Request.');
            return;
        }

        $waiting = Order::where('courier', 'steadfast')->where('status', 'processing')->count();

        $this->resetValidation();
        $this->pickupQty     = $waiting > 0 ? (string) $waiting : '';
        $this->pickupNote    = '';
        $this->pickupSummary = $cfg['address'] . ' · ' . $cfg['contact'];
        $this->showPickupModal = true;
    }

    public function closePickupModal(): void
    {
        $this->showPickupModal = false;
        $this->reset(['pickupQty', 'pickupNote', 'pickupSummary']);
        $this->resetValidation();
    }

    public function requestPickup(): void
    {
        abort_unless(auth()->user()->can('orders.edit'), 403);

        $this->validate([
            'pickupQty'  => 'nullable|integer|min:1|max:9999',
            'pickupNote' => 'nullable|string|max:500',
        ], [], [
            'pickupQty'  => 'parcel count',
            'pickupNote' => 'note',
        ]);

        $cfg = $this->pickupSettings();

        if (in_array('', $cfg, true) || ! preg_match('/^01[3-9][0-9]{8}$/', $cfg['contact'])) {
            $this->closePickupModal();
            session()->flash('error', 'Pickup details are missing or invalid. Check Settings → Courier → Steadfast → Pickup Request.');
            return;
        }

        $payload = [
            'address_id'        => (int) $cfg['address_id'],
            'police_station_id' => (int) $cfg['police_station_id'],
            'address'           => $cfg['address'],
            'contact_number'    => $cfg['contact'],
        ];

        if ($this->pickupQty !== '') {
            $payload['estim_qty'] = (int) $this->pickupQty;
        }

        if (trim($this->pickupNote) !== '') {
            $payload['note'] = trim($this->pickupNote);
        }

        try {
            $result = app(CourierService::class)->steadfast()->requestPickup($payload);
        } catch (\Throwable $e) {
            Log::error('Steadfast pickup request failed', ['error' => $e->getMessage(), 'payload' => $payload]);
            $this->addError('pickup', 'Pickup request failed: ' . $e->getMessage());
            return;
        }

        // Persist so the page can show "requested today / pending". A DB problem must never hide a successful request.
        try {
            \App\Models\SteadfastPickupRequest::upsertFromSteadfast(
                array_merge([
                    'user_address_id'   => $payload['address_id'],
                    'police_station_id' => $payload['police_station_id'],
                    'pickup_location'   => $payload['address'],
                    'contact_number'    => $payload['contact_number'],
                    'estim_qty'         => $payload['estim_qty'] ?? null,
                    'note'              => $payload['note'] ?? null,
                ], (array) ($result['data'] ?? [])),
                [
                    'requested_by'    => auth()->id(),
                    'already_pending' => (bool) $result['already_pending'],
                ]
            );
        } catch (\Throwable $e) {
            Log::warning('Could not save Steadfast pickup request locally: ' . $e->getMessage());
        }

        Log::info('Steadfast pickup requested', [
            'by'              => auth()->id(),
            'payload'         => $payload,
            'already_pending' => $result['already_pending'],
            'pickup_id'       => $result['data']['id'] ?? null,
        ]);

        $this->closePickupModal();

        session()->flash('success', $result['already_pending']
            ? 'A pickup request is already pending for this address. A rider is on the way.'
            : 'Pickup requested. A rider will usually arrive within 24 hours.');
    }

    public function deleteIncompleteOrder(int $id): void
    {
        \App\Models\IncompleteOrder::findOrFail($id)->delete();
        session()->flash('success', 'Incomplete order removed.');
    }

    public function updateIncompleteCallStatus(int $id, string $status): void
    {
        if (! array_key_exists($status, self::CALL_STATUSES)) {
            session()->flash('error', 'Invalid status.');
            return;
        }

        try {
            $io = IncompleteOrder::notRecovered()->findOrFail($id);

            // Nothing to do if the same status is selected again.
            if (($io->call_status ?? 'not_called') === $status) {
                return;
            }

            // Only real contact attempts (calls, message sends) bump the counter.
            $isAttempt = (bool) (self::CALL_STATUSES[$status]['attempt'] ?? false);

            // forceFill: does not depend on the model's $fillable list.
            $io->forceFill([
                'call_status'            => $status,
                'call_status_updated_at' => now(),
                'call_status_updated_by' => auth()->id(),
                'attempts'               => (int) $io->attempts + ($isAttempt ? 1 : 0),
            ])->save();
        } catch (\Throwable $e) {
            Log::error('Incomplete order status update failed', ['id' => $id, 'error' => $e->getMessage()]);
            session()->flash('error', 'Could not save status: ' . $e->getMessage());
            return;
        }

        session()->flash('success', 'Status updated: ' . self::CALL_STATUSES[$status]['label']);
    }

    // ---------------------------------------------------------------
    // Confirm incomplete order → real order (phone-confirmed)
    // ---------------------------------------------------------------

    public function openConfirmIncomplete(int $id): void
    {
        $io = IncompleteOrder::notRecovered()->findOrFail($id);

        $items = collect($io->cart_snapshot ?? [])
            ->filter(fn ($i) => is_array($i))
            ->map(fn ($i) => [
                'product_id'       => $i['product_id'] ?? null,
                'name'             => $i['name'] ?? 'Unknown product',
                'variant'          => $i['variant'] ?? null,
                'price'            => (float) ($i['price'] ?? 0),
                'quantity'         => max(1, (int) ($i['quantity'] ?? 1)),
                'is_free_shipping' => (bool) ($i['is_free_shipping'] ?? false),
            ])
            ->values()
            ->all();

        $this->resetValidation();

        $this->confirmingIncomplete = $io->id;
        $this->ic_name      = (string) $io->name;
        $this->ic_phone     = (string) $io->phone;
        $this->ic_email     = (string) $io->email;
        $this->ic_address   = (string) $io->shipping_address;
        $this->ic_city      = (string) $io->city;
        $this->ic_postal    = (string) $io->postal_code;
        $this->ic_notes     = '';
        $this->ic_zone_id   = $io->shipping_zone_id ? (int) $io->shipping_zone_id : null;
        $this->ic_items     = $this->icWithFreeShippingFlags($items);
        $this->ic_add_product_id = null;

        // Keep what the customer saw; a coupon discount is inferred from the recorded totals.
        $this->ic_shipping_cost = $io->shipping_cost !== null ? (float) $io->shipping_cost : 0;
        $this->ic_discount = ($io->subtotal !== null && $io->total !== null)
            ? max(0, round((float) $io->subtotal + (float) $io->shipping_cost - (float) $io->total, 2))
            : 0;

        if ($io->shipping_cost === null && $this->ic_zone_id) {
            $this->icRecalculateShipping();
        }
    }

    public function closeConfirmIncomplete(): void
    {
        $this->reset([
            'confirmingIncomplete', 'manualOrder', 'ic_name', 'ic_phone', 'ic_email', 'ic_address',
            'ic_city', 'ic_postal', 'ic_notes', 'ic_zone_id', 'ic_items',
            'ic_shipping_cost', 'ic_discount', 'ic_add_product_id', 'ic_payment_method', 'ic_traffic_source',
        ]);
        $this->resetValidation();
    }

    public function updatedIcZoneId(): void
    {
        $this->icRecalculateShipping();
    }

    public function updatedIcItems(): void
    {
        $this->icRecalculateShipping();
    }

    public function removeIcItem(int $index): void
    {
        unset($this->ic_items[$index]);
        $this->ic_items = array_values($this->ic_items);
        $this->icRecalculateShipping();
    }

    public function addIcProduct(): void
    {
        $this->resetErrorBag('ic_add_product_id');

        if (! $this->ic_add_product_id) {
            return;
        }

        $product = Product::where('is_active', true)->find($this->ic_add_product_id);

        if (! $product) {
            $this->addError('ic_add_product_id', 'Product not found or inactive.');
            return;
        }

        // Same product (no variant) already in the list → just bump the quantity.
        foreach ($this->ic_items as $i => $item) {
            if ((int) ($item['product_id'] ?? 0) === (int) $product->id && empty($item['variant'])) {
                $this->ic_items[$i]['quantity'] = (int) $item['quantity'] + 1;
                $this->ic_add_product_id = null;
                $this->icRecalculateShipping();
                return;
            }
        }

        $this->ic_items[] = [
            'product_id'       => $product->id,
            'name'             => $product->name,
            'variant'          => null,
            'price'            => (float) $product->effective_price,
            'quantity'         => 1,
            'is_free_shipping' => (bool) $product->is_free_shipping,
        ];

        $this->ic_add_product_id = null;
        $this->icRecalculateShipping();
    }

    public function getIcSubtotalProperty(): float
    {
        return round(
            collect($this->ic_items)->sum(
                fn ($i) => max(0, (float) ($i['price'] ?? 0)) * max(0, (int) ($i['quantity'] ?? 0))
            ),
            2
        );
    }

    public function getIcTotalProperty(): float
    {
        return max(0, round(
            $this->getIcSubtotalProperty()
            + (float) $this->ic_shipping_cost
            - (float) ($this->ic_discount ?: 0),
            2
        ));
    }

        public function openManualOrder(): void
    {
        $this->closeConfirmIncomplete(); // clears any stale state

        $firstZone = ShippingZone::active()->first();

        $this->manualOrder = true;
        $this->ic_zone_id  = $firstZone ? (int) $firstZone->id : null;
    }

    public function confirmIncompleteOrder(): void
    {
        if (! $this->confirmingIncomplete) {
            return;
        }

        $this->icSubmit($this->confirmingIncomplete);
    }

    public function createManualOrder(): void
    {
        if (! $this->manualOrder) {
            return;
        }

        $this->icSubmit(null);
    }

    /**
     * Shared by "Confirm Order" (incomplete order → real order) and
     * "Create Order" (manual, from scratch). $incompleteId is null for manual.
     */
    private function icSubmit(?int $incompleteId): void
    {
        $this->validate([
            'ic_name'                 => 'required|string|max:255',
            'ic_phone'                => ['required', 'string', 'max:20', new ValidBangladeshiPhone()],
            'ic_email'                => 'nullable|email|max:255',
            'ic_address'              => 'required|string|max:255', // orders.shipping_address is varchar(255)
            'ic_city'                 => 'nullable|string|max:100',
            'ic_postal'               => 'nullable|string|max:100',
            'ic_notes'                => 'nullable|string|max:1000',
            'ic_zone_id'              => 'nullable|exists:shipping_zones,id',
            'ic_payment_method'       => 'required|in:cod,bkash,nagad,card',
            'ic_traffic_source'       => 'nullable|in:' . implode(',', TrafficSource::MANUAL_SOURCES),
            'ic_shipping_cost'        => 'required|numeric|min:0',
            'ic_discount'             => 'nullable|numeric|min:0',
            'ic_items'                => 'required|array|min:1',
            'ic_items.*.name'         => 'required|string|max:255',
            'ic_items.*.price'        => 'required|numeric|min:0',
            'ic_items.*.quantity'     => 'required|integer|min:1|max:100',
        ], [
            'ic_items.required' => 'Add at least one product.',
            'ic_items.min'      => 'Add at least one product.',
        ]);

        $items    = array_values($this->ic_items);
        $subtotal = $this->getIcSubtotalProperty();
        $shipping = round((float) $this->ic_shipping_cost, 2);
        $discount = round((float) ($this->ic_discount ?: 0), 2);
        $total    = max(0, round($subtotal + $shipping - $discount, 2));

        // Never fall back to auth()->id(): the logged-in user here is the ADMIN, not the buyer.
        $customerId = $this->icResolveCustomerId();

        try {
            [$order, $io] = DB::transaction(function () use ($incompleteId, $items, $subtotal, $shipping, $total, $customerId) {
                $io = null;

                if ($incompleteId) {
                    // Row lock: a double-click / second admin tab blocks here, then sees
                    // status = recovered and exits instead of creating a duplicate order.
                    $io = IncompleteOrder::lockForUpdate()->findOrFail($incompleteId);

                    if ($io->status === 'recovered') {
                        throw new \DomainException('This incomplete order was already converted into an order.');
                    }
                }

                $order = Order::create([
                    'user_id'          => $customerId,
                    'fb_event_id'      => (string) Str::uuid(),
                    // Attribution comes from the CUSTOMER's session (incomplete order only).
                    // Manual orders have none, and must never use the admin's session.
                    'fbc'              => $io?->fbc,
                    'fbp'              => $io?->fbp,
                    'ttclid'           => $io?->ttclid,
                    'ttp'              => $io?->ttp,
                    'landing_url'      => $io ? ($io->landing_url ?: $this->icFallbackUrl($io)) : route('home'),
                    'customer_name'    => trim($this->ic_name),
                    'customer_email'   => $this->ic_email ?: null,
                    'customer_phone'   => $this->ic_phone,
                    'shipping_address' => $this->ic_address,
                    'city'             => $this->ic_city ?: null,
                    'postal_code'      => $this->ic_postal ?: null,
                    'shipping_zone_id' => $this->ic_zone_id,
                    'weight_kg'        => 1.0,
                    'subtotal'         => $subtotal,
                    'shipping_cost'    => $shipping,
                    'total'            => $total,
                    'payment_method'   => $this->ic_payment_method,
                    'payment_status'   => $this->ic_payment_method === 'cod' ? 'unpaid' : 'paid',
                    'status'           => 'pending',
                    'notes'            => $this->ic_notes ?: null,
                    // Manual orders: null on purpose, so the admin's IP never counts
                    // toward the "too many orders from this IP" fraud flag.
                    'ip_address'       => $io?->ip_address,
                    // orders.user_agent is varchar(255); some in-app browsers exceed it.
                    'user_agent'       => $io?->user_agent ? mb_substr($io->user_agent, 0, 255) : null,
                    ...($io ? TrafficSource::fromIncomplete($io) : TrafficSource::forManual($this->ic_traffic_source)),
                ]);

                foreach ($items as $item) {
                    $qty   = (int) $item['quantity'];
                    $price = round((float) $item['price'], 2);

                    OrderItem::create([
                        'order_id'     => $order->id,
                        'product_id'   => $item['product_id'] ?? null,
                        'product_name' => $item['name'],
                        'variant_name' => $item['variant'] ?? null,
                        'quantity'     => $qty,
                        'unit_price'   => $price,
                        'subtotal'     => round($price * $qty, 2),
                    ]);
                }

                OrderStatusHistory::create([
                    'order_id'   => $order->id,
                    'status'     => 'pending',
                    'note'       => $io
                        ? 'Confirmed by phone and created from incomplete order by admin'
                        : 'Order created manually by admin',
                    'created_at' => now(),
                ]);

                $io?->update(['status' => 'recovered']);

                return [$order, $io];
            });
        } catch (\DomainException $e) {
            $this->addError('confirm', $e->getMessage());
            return;
        } catch (\Throwable $e) {
            Log::error('Admin order creation failed', [
                'incomplete_id' => $incompleteId,
                'error'         => $e->getMessage(),
            ]);
            $this->addError('confirm', 'Could not create the order: ' . $e->getMessage());
            return;
        }

        // ── Everything below runs AFTER commit; none of it may undo the order ──

        // Fraud check (non-blocking)
        try {
            $fraud = app(FraudCheckService::class)->check($order->customer_phone);
            $order->update([
                'fraud_status'     => $fraud['status'],
                'fraud_score'      => $fraud['score'],
                'fraud_data'       => $fraud['raw'],
                'fraud_checked_at' => now(),
            ]);
        } catch (\Throwable $e) {
            Log::warning('Fraud check skipped (admin order): ' . $e->getMessage());
        }

        // IP limit / duplicate / blacklist (flag only)
        $blacklisted = false;
        try {
            $guard = app(\App\Services\OrderFraudGuardService::class)->evaluate([
                'phone'            => $order->customer_phone,
                'address'          => $order->shipping_address,
                'ip'               => (string) ($io->ip_address ?? ''),
                'exclude_order_id' => $order->id,
            ]);

            $blacklisted = (bool) $guard['blacklisted'];

            if ($guard['flagged']) {
                $order->update([
                    'is_flagged'   => true,
                    'flag_reasons' => $guard['reasons'],
                ]);
            }
        } catch (\Throwable $e) {
            Log::warning('Order fraud guard skipped (admin order): ' . $e->getMessage());
        }

        $order->load('items');

        // Notifications (a mail failure must never affect the created order)
        try {
            if ($order->customer_email) {
                Notification::route('mail', $order->customer_email)
                    ->notify(new OrderPlacedNotification($order));
            }

            User::where('is_admin', true)
                ->where('id', '!=', auth()->id())
                ->get()
                ->each(fn ($admin) => $admin->notify(new NewOrderNotification($order)));
        } catch (\Throwable $e) {
            Log::warning('Notifications skipped (admin order): ' . $e->getMessage());
        }

        $label = $order->order_number ?? $order->id;

        // ── Manual order: no Meta Purchase (no ad attribution available) ──
        if (! $io) {
            // Clear any abandoned-checkout record for the same phone.
            try {
                app(\App\Services\IncompleteOrderService::class)->markRecovered($order->customer_phone);
            } catch (\Throwable $e) {
                Log::warning('markRecovered skipped (manual order): ' . $e->getMessage());
            }

            $this->closeConfirmIncomplete();
            $this->mainTab = 'orders';

            session()->flash('success', "Order #{$label} created manually. To send the Purchase event to Meta, open the order's Fraud tab and use \"Confirm Purchase\".");

            if ($blacklisted) {
                session()->flash('error', 'This phone number is blacklisted, so the order was flagged for review.');
            }

            return;
        }

        // ── Incomplete order: Purchase fires automatically (admin verified by phone) ──
        // Skipped for blacklisted phone numbers so they can't pollute ad optimization.
        $purchaseSent = false;
        if (! $blacklisted) {
            try {
                AnalyticsService::trackPurchase($order->fresh('items'), force: false, confirmedByUserId: auth()->id());
                $purchaseSent = true;
            } catch (\Throwable $e) {
                Log::error('Purchase event failed (incomplete confirm)', [
                    'order' => $order->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        $this->closeConfirmIncomplete();

        $message = "Order #{$label} created from incomplete order.";
        if ($purchaseSent) {
            $message .= ' Purchase event sent to Meta.';
        }
        session()->flash('success', $message);

        if ($blacklisted) {
            session()->flash('error', 'Purchase event NOT sent: this phone number is blacklisted. Review the order, then use "Confirm Purchase" in its Fraud tab if it is genuine.');
        } elseif (! $purchaseSent) {
            session()->flash('error', 'Order created, but the Purchase event failed to send. Open the order\'s Fraud tab to check or resend it.');
        }
    }

    private function icResolveCustomerId(): ?int
    {
        try {
            $resolver = app(CustomerResolverService::class);
            $email    = $this->ic_email ?: null;
            $phone    = $this->ic_phone ?: null;

            $resolution = $resolver->resolve($this->ic_name, $email, $phone, null);

            // Admin can't answer the "existing email?" prompt; treat as a new customer.
            if (($resolution['status'] ?? null) === 'conflict') {
                $resolution = $resolver->resolve($this->ic_name, $email, $phone, 'new');
            }

            return isset($resolution['user']) ? (int) $resolution['user']->id : null;
        } catch (\Throwable $e) {
            Log::warning('Customer resolve skipped (incomplete confirm): ' . $e->getMessage());
            return null;
        }
    }

    private function icRecalculateShipping(): void
    {
        $zone = $this->ic_zone_id ? ShippingZone::find($this->ic_zone_id) : null;

        if (! $zone) {
            return;
        }

        $forceFree = ! empty($this->ic_items)
            && collect($this->ic_items)->every(fn ($i) => ! empty($i['is_free_shipping']));

        $this->ic_shipping_cost = $zone->calculateCharge($this->getIcSubtotalProperty(), 1.0, $forceFree);
    }

    /**
     * Landing-page snapshots don't store is_free_shipping, so read the
     * product's current flag (same source the landing controller uses).
     */
    private function icWithFreeShippingFlags(array $items): array
    {
        $ids = collect($items)->pluck('product_id')->filter()->unique()->all();

        if (empty($ids)) {
            return $items;
        }

        $flags = Product::whereIn('id', $ids)->pluck('is_free_shipping', 'id');

        return array_map(function ($item) use ($flags) {
            if (! empty($item['product_id']) && $flags->has($item['product_id'])) {
                $item['is_free_shipping'] = (bool) $flags[$item['product_id']];
            }
            return $item;
        }, $items);
    }

    /**
     * Old incomplete rows (before the migration) have no landing_url. Never fall
     * back to the admin's referer, which would send the admin panel URL to Meta.
     */
    private function icFallbackUrl(IncompleteOrder $io): string
    {
        return $io->landing_slug ? url('/' . $io->landing_slug) : route('checkout');
    }

    public function markIncompleteAbandoned(int $id): void
    {
        \App\Models\IncompleteOrder::findOrFail($id)->update(['status' => 'abandoned']);
        session()->flash('success', 'Marked as abandoned.');
    }

    public function updatedSelectedCourier(string $value): void
    {
        if ($value === 'carrybee') {
            if (empty($this->carrybeeCities)) {
                $this->loadCarrybeeCities();
            }

            // The store list is ordered default-first.
            if (! $this->carrybeeStoreId) {
                $this->carrybeeStoreId = $this->carrybeeStoreOptions[0]['store_id'] ?? null;
            }
        }
    }

    public function updatedSteadfastDistrictName(): void
    {
        $this->steadfastThanaName = null;
    }

    /**
     * Loads Steadfast's real district/thana list (cached daily inside the
     * service). Falls back to the local BdDistrict/BdUpazila tables — built
     * from ALL local districts/upazilas, not filtered to Steadfast — if the
     * API is unreachable, and sets $steadfastUsingFallback so the view can
     * warn the admin the list may not exactly match Steadfast's coverage.
     *
     * @return array<string, array<int, string>>
     */
    private function steadfastGrouped(): array
    {
        if ($this->steadfastGroupedCache !== null) {
            return $this->steadfastGroupedCache;
        }

        try {
            $this->steadfastUsingFallback = false;

            return $this->steadfastGroupedCache = app(\App\Services\CourierService::class)
                ->steadfast()
                ->policeStations();
        } catch (\Throwable $e) {
            Log::warning('Steadfast police_stations unavailable, using local fallback: ' . $e->getMessage());

            $this->steadfastUsingFallback = true;

            $grouped = [];

            foreach (\App\Models\BdDistrict::orderBy('name')->get(['id', 'name']) as $district) {
                $grouped[$district->name] = \App\Models\BdUpazila::where('district_id', $district->id)
                    ->orderBy('name')
                    ->pluck('name')
                    ->all();
            }

            return $this->steadfastGroupedCache = $grouped;
        }
    }

    public function getSteadfastDistrictsProperty(): array
    {
        return array_keys($this->steadfastGrouped());
    }

    public function getSteadfastThanasProperty(): array
    {
        if (! $this->steadfastDistrictName) {
            return [];
        }

        return $this->steadfastGrouped()[$this->steadfastDistrictName] ?? [];
    }

    public function getCarrybeeStoreOptionsProperty(): array
    {
        try {
            return app(CarrybeeService::class)->stores();
        } catch (\Throwable $e) {
            Log::warning('Could not read Carrybee stores: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * The chosen store must still exist in Settings; the client value is never
     * trusted on its own. Nothing chosen yet falls back to the default store.
     */
    private function resolveCarrybeeStore(): ?array
    {
        $stores = collect($this->carrybeeStoreOptions);

        if ($stores->isEmpty()) {
            return null;
        }

        if (! $this->carrybeeStoreId) {
            return $stores->first();
        }

        return $stores->firstWhere('store_id', (string) $this->carrybeeStoreId);
    }

    public function loadCarrybeeCities(): void
    {
        try {
            $this->carrybeeCities = app(CarrybeeService::class)->cities();
        } catch (\Throwable $e) {
            $this->carrybeeCities = [];
            session()->flash('error', 'Could not load Carrybee cities: ' . $e->getMessage());
        }
    }

    public function updatedCarrybeeCityId($value): void
    {
        $this->carrybeeZones  = [];
        $this->carrybeeAreas  = [];
        $this->carrybeeZoneId = null;
        $this->carrybeeAreaId = null;

        if (! $value) return;

        try {
            $this->carrybeeZones = app(CarrybeeService::class)->zones((int) $value);
        } catch (\Throwable $e) {
            session()->flash('error', 'Could not load Carrybee zones: ' . $e->getMessage());
        }
    }

    public function updatedCarrybeeZoneId($value): void
    {
        $this->carrybeeAreas  = [];
        $this->carrybeeAreaId = null;

        if (! $value || ! $this->carrybeeCityId) return;

        try {
            $this->carrybeeAreas = app(CarrybeeService::class)->areas((int) $this->carrybeeCityId, (int) $value);
        } catch (\Throwable $e) {
            session()->flash('error', 'Could not load Carrybee areas: ' . $e->getMessage());
        }
    }

    // ---------------------------------------------------------------
    // Carrybee: searchable text inputs resolve to IDs on each keystroke
    // ---------------------------------------------------------------

    public function updatedCarrybeeCityName($value): void
    {
        $match = collect($this->carrybeeCities)->first(
            fn ($c) => strcasecmp($c['name'], (string) $value) === 0
        );

        $this->carrybeeCityId   = $match['id'] ?? null;
        $this->carrybeeZoneName = '';
        $this->carrybeeAreaName = '';

        $this->updatedCarrybeeCityId($this->carrybeeCityId);
    }

    public function updatedCarrybeeZoneName($value): void
    {
        $match = collect($this->carrybeeZones)->first(
            fn ($z) => strcasecmp($z['name'], (string) $value) === 0
        );

        $this->carrybeeZoneId  = $match['id'] ?? null;
        $this->carrybeeAreaName = '';

        $this->updatedCarrybeeZoneId($this->carrybeeZoneId);
    }

    public function updatedCarrybeeAreaName($value): void
    {
        $match = collect($this->carrybeeAreas)->first(
            fn ($a) => strcasecmp($a['name'], (string) $value) === 0
        );

        $this->carrybeeAreaId = $match['id'] ?? null;
    }

    public function unflagOrder(int $orderId): void
    {
        Order::findOrFail($orderId)->update([
            'is_flagged'   => false,
            'flag_reasons' => null,
        ]);

        session()->flash('success', 'Order cleared from flagged review.');
    }
    // ---------------------------------------------------------------
    // Bulk selection
    // ---------------------------------------------------------------

    public function updatedSelectAll(bool $value): void
    {
        $this->selectedOrders = $value ? $this->getCurrentPageOrderIds() : [];
    }

    private function getCurrentPageOrderIds(): array
    {
        return $this->filteredOrdersQuery()
            ->orderBy($this->sortField, $this->sortDirection)
            ->forPage($this->getPage(), $this->perPage)
            ->pluck('id')
            ->all();
    }

    public function applyBulkStatus(): void
    {
        if (! $this->bulkStatus || empty($this->selectedOrders)) {
            session()->flash('error', 'Select orders and a status first.');
            return;
        }

        if (! array_key_exists($this->bulkStatus, Order::STATUS_META)) {
            session()->flash('error', 'Invalid status.');
            return;
        }

        if ($this->bulkStatus === 'lost') {
            session()->flash('error', 'Use "Report lost / damaged" on the order page to mark parcels lost.');
            return;
        }

        // Cancelling needs a reason, so ask for it first (confirmCancel() finishes the job).
        if ($this->bulkStatus === 'cancelled') {
            $this->openCancelModal($this->selectedOrders, 'bulk');
            return;
        }

        $orders = Order::whereIn('id', $this->selectedOrders)->where('status', '!=', 'lost')->get();

        foreach ($orders as $order) {
            $order->update(['status' => $this->bulkStatus, 'cancel_reason' => null]);

            OrderStatusHistory::create([
                'order_id'   => $order->id,
                'status'     => $this->bulkStatus,
                'note'       => 'Bulk status update by admin',
                'created_at' => now(),
            ]);

            $this->sendStatusNotification($order, $this->bulkStatus);
        }

        $count = count($this->selectedOrders);
        $status = $this->bulkStatus;
        $this->selectedOrders = [];
        $this->selectAll      = false;
        $this->bulkStatus     = '';

        session()->flash('success', "{$count} orders updated to {$status}.");
    }

    /**
     * Bulk dispatch — Steadfast/RedX/Pathao only (see property doc above).
     * For Steadfast, the SAME district/thana (bound via $steadfastDistrictName
     * / $steadfastThanaName, already used by the single-order picker) is
     * applied to every selected order — i.e. the admin should only select
     * orders going to the same district/thana before running this, exactly
     * like a real courier pickup batch for one area.
     */
    public function applyBulkDispatch(): void
    {
        if (empty($this->selectedOrders)) {
            session()->flash('error', 'Select at least one order to dispatch.');
            return;
        }

        if ($this->bulkDispatchCourier === 'carrybee') {
            session()->flash('error', 'Carrybee needs per-order city/zone/area — book those individually from the order page.');
            return;
        }

        $options = [];

        if ($this->bulkDispatchCourier === 'steadfast') {
            if (! $this->steadfastDistrictName || ! $this->steadfastThanaName) {
                session()->flash('error', 'Select a District and Thana for the batch before dispatching with Steadfast.');
                return;
            }

            $thanas = $this->steadfastGrouped()[$this->steadfastDistrictName] ?? [];

            if (! in_array($this->steadfastThanaName, $thanas, true)) {
                session()->flash('error', 'That Thana is no longer valid for the selected District — please reselect.');
                return;
            }

            $options = [
                'district_name' => $this->steadfastDistrictName,
                'upazila_name'  => $this->steadfastThanaName,
            ];
        }

        $orders  = Order::with('items')->whereIn('id', $this->selectedOrders)->get();
        $booked  = [];
        $skipped = [];

        foreach ($orders as $order) {
            if ($order->courier || $order->isDirectDelivery()) {
                $skipped[] = ($order->order_number ?? $order->id) . ($order->isDirectDelivery() ? ' (direct delivery)' : ' (already booked)');
                continue;
            }

            try {
                $result = app(CourierService::class)->book($order, $this->bulkDispatchCourier, $options);

                $order->update([
                    'courier'         => $result['courier'],
                    'consignment_id'  => $result['consignment_id'],
                    'tracking_number' => $result['tracking_number'],
                    'tracking_url'    => $result['tracking_url'] ?? null,
                    'courier_status'  => $result['courier_status'] ?? null,
                    'status'          => 'processing',
                ]);

                OrderStatusHistory::create([
                    'order_id'   => $order->id,
                    'status'     => 'processing',
                    'note'       => ucfirst($result['courier']) . ' shipment booked (bulk dispatch). Consignment: ' . $result['consignment_id'],
                    'created_at' => now(),
                ]);

                $booked[] = $order->order_number ?? $order->id;
            } catch (\Throwable $e) {
                Log::error('Bulk dispatch failed for order', ['order' => $order->id, 'error' => $e->getMessage()]);
                $skipped[] = ($order->order_number ?? $order->id) . ' (failed: ' . $e->getMessage() . ')';
            }
        }

        $this->selectedOrders = [];
        $this->selectAll      = false;
        $this->reset(['steadfastDistrictName', 'steadfastThanaName']);
        $this->steadfastGroupedCache = null;

        if (! empty($booked)) {
            session()->flash('success', count($booked) . ' order(s) booked with ' . ucfirst($this->bulkDispatchCourier) . ': ' . implode(', ', $booked));
        }

        if (! empty($skipped)) {
            session()->flash('error', count($skipped) . ' order(s) skipped — ' . implode('; ', $skipped));
        }
    }

    /**
     * Bulk "Mark Paid" — dynamic COD rule (Q11): non-COD orders are marked
     * paid immediately; COD orders are only marked paid if their synced
     * courier_status looks like a completed/settled delivery, since COD cash
     * is only actually collected on delivery. Orders that don't qualify are
     * skipped and reported rather than silently marked paid.
     */
    public function applyBulkMarkPaid(): void
    {
        if (empty($this->selectedOrders)) {
            session()->flash('error', 'Select at least one order first.');
            return;
        }

        $orders  = Order::whereIn('id', $this->selectedOrders)->get();
        $paid    = [];
        $skipped = [];

        foreach ($orders as $order) {
            if ($order->payment_status === 'paid') {
                continue;
            }

            $qualifies = $order->payment_method !== 'cod'
                || $this->courierStatusLooksSettled($order->courier_status);

            if (! $qualifies) {
                $skipped[] = ($order->order_number ?? $order->id) . ' (COD not yet delivered/settled)';
                continue;
            }

            $order->update(['payment_status' => 'paid']);
            $paid[] = $order->order_number ?? $order->id;
        }

        $this->selectedOrders = [];
        $this->selectAll      = false;

        if (! empty($paid)) {
            session()->flash('success', count($paid) . ' order(s) marked paid: ' . implode(', ', $paid));
        }

        if (! empty($skipped)) {
            session()->flash('error', count($skipped) . ' COD order(s) skipped (not yet delivered/settled): ' . implode(', ', $skipped));
        }
    }

    public function applyBulkSync(): void
    {
        if (empty($this->selectedOrders)) {
            session()->flash('error', 'Select at least one order to sync.');
            return;
        }

        $orders = Order::whereIn('id', $this->selectedOrders)->whereNotNull('courier')->get();

        if ($orders->isEmpty()) {
            session()->flash('error', 'None of the selected orders have a courier booked.');
            return;
        }

        $synced = 0;
        $skipped = 0;

        foreach ($orders as $order) {
            try {
                $status = app(CourierService::class)->syncStatus($order);
                if ($status) {
                    $order->update(['courier_status' => $status]);
                    $synced++;

                    // Guarded: booked only, never overrides manual cancel/hold, forward-only.
                    $resolved = $order->courierTransitionTo(Order::resolveCourierStatus($status));

                    if ($resolved) {
                        $this->updateStatus($order->id, $resolved, 'Auto-updated from courier bulk sync (' . $status . ')');
                    }
                } else {
                    $skipped++;
                }
            } catch (\Throwable $e) {
                Log::error('Bulk sync failed for order', ['order' => $order->id, 'error' => $e->getMessage()]);
                $skipped++;
            }
        }

        $this->selectedOrders = [];
        $this->selectAll      = false;

        if ($synced > 0) {
            session()->flash('success', "{$synced} order(s) successfully synced.");
        }
        if ($skipped > 0) {
            session()->flash('error', "{$skipped} order(s) skipped or failed to sync.");
        }
    }

    private function courierStatusLooksSettled(?string $status): bool
    {
        if (! $status) {
            return false;
        }

        return (bool) preg_match('/delivered|settled|complete/i', $status);
    }

    /**
     * Opens a print-friendly thermal-label page for the selected orders in a
     * new tab (browser event → JS window.open, see orders.blade.php). The
     * route/controller/view are added in Change 3, Part 4.
     */
    public function printThermalLabels(): void
    {
        if (empty($this->selectedOrders)) {
            session()->flash('error', 'Select at least one order to print.');
            return;
        }

        $this->dispatch('open-new-tab', url: route('admin.orders.thermal-labels', [
            'ids'  => implode(',', $this->selectedOrders),
            'size' => $this->labelSize,
        ]));
    }

    public function bulkDelete(): void
    {
        if (empty($this->selectedOrders)) {
            session()->flash('error', 'Select at least one order to delete.');
            return;
        }

        $count = count($this->selectedOrders);

        $locked = \App\Models\Finance\OrderFinance::whereIn('order_id', $this->selectedOrders)
            ->whereHas('items')
            ->pluck('order_id');

        if ($locked->isNotEmpty()) {
            $numbers = Order::whereIn('id', $locked)->pluck('order_number')->take(5)->implode(', ');
            session()->flash('error', 'These orders already have finance records and cannot be deleted: ' . $numbers . '. Cancel them instead.');
            return;
        }

        // Delete model-by-model, not with a bulk query: a query-builder delete()
        // skips Eloquent events, so nothing would reach the Activity Log.
        DB::transaction(function () {
            Order::whereIn('id', $this->selectedOrders)->get()->each->delete();
        });

        $this->selectedOrders = [];
        $this->selectAll      = false;

        session()->flash('success', "{$count} order(s) deleted.");
    }

    // ---------------------------------------------------------------
    // CSV export (respects current filters)
    // ---------------------------------------------------------------

    public function downloadAllOrders()
    {
        $orders = $this->filteredOrdersQuery()
            ->orderBy($this->sortField, $this->sortDirection)
            ->get();

        $fileName = 'orders-' . now()->format('Y-m-d-His') . '.csv';

        return response()->streamDownload(function () use ($orders) {
            $handle = fopen('php://output', 'w');

            fputcsv($handle, [
                'Invoice No', 'Order Time', 'Customer Name', 'Customer Email',
                'Method', 'Amount', 'Status', 'Payment Status', 'Items', 'Source', 'Campaign',
            ]);

            foreach ($orders as $order) {
                fputcsv($handle, [
                    $order->order_number ?? str_pad($order->id, 6, '0', STR_PAD_LEFT),
                    $order->created_at->format('Y-m-d H:i:s'),
                    $order->customer_name,
                    $order->customer_email,
                    $order->payment_method,
                    number_format($order->total, 2, '.', ''),
                    $order->status,
                    $order->payment_status,
                    $order->items->count(),
                    TrafficSource::label($order->traffic_source),
                    $order->utm_campaign,
                ]);
            }

            fclose($handle);
        }, $fileName, ['Content-Type' => 'text/csv']);
    }

    /**
     * CSV export for the Incomplete tab (respects the current incompleteSearch).
     */
    public function downloadIncompleteOrders()
    {
        $query = $this->filteredIncompleteQuery();

        if (! (clone $query)->exists()) {
            session()->flash('error', 'No incomplete orders to export.');
            return null;
        }

        $fileName = 'incomplete-orders-' . now()->format('Y-m-d-His') . '.csv';

        return response()->streamDownload(function () use ($query) {
            $handle = fopen('php://output', 'w');

            fputcsv($handle, [
                'Name', 'Phone', 'Email', 'Address', 'City', 'Postal Code',
                'Source', 'Attempts', 'Contact Status', 'Amount',
                'Failed Reason', 'Last Activity',
            ]);

            foreach ($query->cursor() as $io) {
                $csKey = $io->call_status ?? 'not_called';

                fputcsv($handle, [
                    $io->name,
                    $io->phone,
                    $io->email,
                    $io->shipping_address,
                    $io->city,
                    $io->postal_code,
                    str_replace('_', ' ', (string) $io->source),
                    (int) $io->attempts,
                    self::CALL_STATUSES[$csKey]['label'] ?? self::CALL_STATUSES['not_called']['label'],
                    $io->total !== null ? number_format((float) $io->total, 2, '.', '') : '',
                    $io->failed_reason,
                    $io->last_activity_at?->format('Y-m-d H:i:s'),
                ]);
            }

            fclose($handle);
        }, $fileName, ['Content-Type' => 'text/csv']);
    }

    // ---------------------------------------------------------------
    // Scheduling & Hold
    // ---------------------------------------------------------------

    public function scheduleOrder(int $orderId, string $shipAfter, string $note = ''): void
    {
        try {
            $shipAfterDate = \Illuminate\Support\Carbon::parse($shipAfter);
        } catch (\Throwable $e) {
            session()->flash('error', 'Invalid date/time.');
            return;
        }

        if ($shipAfterDate->isPast()) {
            session()->flash('error', 'Ship date must be in the future.');
            return;
        }

        $order = Order::findOrFail($orderId);

        $order->update(['status' => 'scheduled', 'ship_after' => $shipAfterDate]);

        OrderStatusHistory::create([
            'order_id'   => $order->id,
            'status'     => 'scheduled',
            'note'       => 'Scheduled to ship on ' . $shipAfterDate->format('d M Y, h:i A') . ($note ? " — {$note}" : ''),
            'created_at' => now(),
        ]);

        session()->flash('success', 'Order scheduled for ' . $shipAfterDate->format('d M Y, h:i A') . '.');
    }

    public function releaseScheduledOrder(int $orderId): void
    {
        $order = Order::findOrFail($orderId);

        if ($order->status !== 'scheduled') {
            return;
        }

        $order->update(['status' => 'pending', 'ship_after' => null]);

        OrderStatusHistory::create([
            'order_id'   => $order->id,
            'status'     => 'pending',
            'note'       => 'Released from schedule manually by admin',
            'created_at' => now(),
        ]);

        session()->flash('success', 'Order released back to pending.');
    }

    public function putOnHold(int $orderId, string $reason): void
    {
        if (trim($reason) === '') {
            session()->flash('error', 'Please provide a reason for the hold.');
            return;
        }

        $order = Order::findOrFail($orderId);

        if ($order->status === 'on_hold') {
            return;
        }

        $order->update([
            'previous_status' => $order->status,
            'status'          => 'on_hold',
            'hold_reason'     => $reason,
        ]);

        OrderStatusHistory::create([
            'order_id'   => $order->id,
            'status'     => 'on_hold',
            'note'       => 'Put on hold: ' . $reason,
            'created_at' => now(),
        ]);

        session()->flash('success', 'Order put on hold.');
    }

    public function releaseHold(int $orderId): void
    {
        $order = Order::findOrFail($orderId);

        if ($order->status !== 'on_hold') {
            return;
        }

        $restoreTo = $order->previous_status ?: 'pending';

        $order->update([
            'status'          => $restoreTo,
            'previous_status' => null,
            'hold_reason'     => null,
        ]);

        OrderStatusHistory::create([
            'order_id'   => $order->id,
            'status'     => $restoreTo,
            'note'       => 'Released from hold, restored to ' . $restoreTo,
            'created_at' => now(),
        ]);

        session()->flash('success', 'Order released from hold.');
    }

    // ---------------------------------------------------------------
    // Individual status update
    // ---------------------------------------------------------------

    /**
     * Entry point for every status <select> in the UI. Cancelling is routed
     * through the reason popup; everything else updates immediately.
     */
    public function handleStatusChange(int $orderId, string $status): void
    {
        if ($status === 'cancelled') {
            $order = Order::findOrFail($orderId);

            if ($order->status !== 'cancelled') {
                $this->openCancelModal([$orderId], 'status');
            }

            return;
        }

        $this->updateStatus($orderId, $status);
    }

    public function requestCancelAndFlag(int $orderId): void
    {
        $this->openCancelModal([$orderId], 'flag_fraud');
    }

    /**
     * @param array<int, mixed> $ids
     */
    private function openCancelModal(array $ids, string $mode): void
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids))));

        if (empty($ids)) {
            session()->flash('error', 'Select at least one order to cancel.');
            return;
        }

        $this->resetValidation();
        $this->cancelOrderIds  = $ids;
        $this->cancelMode      = $mode;
        $this->cancelReason    = '';
        $this->showCancelModal = true;
    }

    public function closeCancelModal(): void
    {
        $this->reset(['showCancelModal', 'cancelReason', 'cancelOrderIds', 'cancelMode']);
        $this->resetValidation();
        $this->statusSelectNonce++; // forces the status dropdowns to snap back
    }

    public function confirmCancel(): void
    {
        $this->cancelReason = trim($this->cancelReason);

        $this->validate([
            'cancelReason' => 'required|string|min:3|max:255',
        ], [
            'cancelReason.required' => 'Please enter a reason for cancelling.',
            'cancelReason.min'      => 'The reason must be at least 3 characters.',
        ], [
            'cancelReason' => 'cancel reason',
        ]);

        $ids    = $this->cancelOrderIds;
        $reason = $this->cancelReason;

        if (empty($ids)) {
            $this->closeCancelModal();
            return;
        }

        match ($this->cancelMode) {
            'bulk'       => $this->bulkCancel($ids, $reason),
            'flag_fraud' => $this->cancelAndFlagOrder($ids[0], $reason),
            default      => $this->updateStatus($ids[0], 'cancelled', 'Cancelled by admin: ' . $reason, $reason),
        };

        $this->closeCancelModal();
    }

    /**
     * @param array<int, int> $ids
     */
    private function bulkCancel(array $ids, string $reason): void
    {
        $orders = Order::whereIn('id', $ids)
            ->whereNotIn('status', ['lost', 'cancelled'])
            ->get();

        foreach ($orders as $order) {
            $order->update(['status' => 'cancelled', 'cancel_reason' => $reason]);

            OrderStatusHistory::create([
                'order_id'   => $order->id,
                'status'     => 'cancelled',
                'note'       => 'Bulk cancelled by admin: ' . $reason,
                'created_at' => now(),
            ]);
        }

        $this->selectedOrders = [];
        $this->selectAll      = false;
        $this->bulkStatus     = '';

        session()->flash('success', $orders->count() . ' order(s) cancelled.');
    }

    public function updateStatus(int $orderId, string $status, string $note = 'Status updated by admin', ?string $cancelReason = null): void
    {
        if (! array_key_exists($status, Order::STATUS_META)) {
            session()->flash('error', 'Invalid status.');
            return;
        }

        $order = Order::findOrFail($orderId);

        if ($status === 'lost' || $order->status === 'lost') {
            session()->flash('error', $status === 'lost'
                ? 'Use "Report lost / damaged" on the order page to mark a parcel lost.'
                : 'This order was written off as lost. Reverse the incident in Stock Incidents first.');
            return;
        }

        $cancelReason = trim((string) $cancelReason);

        // Server-side guard: a cancellation can never be saved without a reason.
        if ($status === 'cancelled' && $order->status !== 'cancelled' && $cancelReason === '') {
            session()->flash('error', 'A cancel reason is required.');
            return;
        }

        $order->update([
            'status'        => $status,
            'cancel_reason' => $status === 'cancelled'
                ? ($cancelReason !== '' ? $cancelReason : $order->cancel_reason)
                : null,
        ]);

        OrderStatusHistory::create([
            'order_id'   => $orderId,
            'status'     => $status,
            'note'       => $note,
            'created_at' => now(),
        ]);

        $this->sendStatusNotification($order, $status);

        // If admin marks order as shipped and a tracking number exists,
        // refresh the modal fields so the view is up to date.
        if ($this->viewingOrder === $orderId) {
            $this->edit_tracking_number = $order->tracking_number ?? '';
            $this->edit_tracking_url    = $order->tracking_url    ?? '';
        }

        session()->flash('success', 'Order status updated.');
    }

    public function updatePaymentStatus(int $orderId, string $status): void
    {
        Order::findOrFail($orderId)->update(['payment_status' => $status]);
        session()->flash('success', 'Payment status updated.');
    }

    // ---------------------------------------------------------------
    // View / Edit modal
    // ---------------------------------------------------------------

    public function viewOrder(int $id): void
    {
        $order = Order::findOrFail($id);
        $this->viewingOrder = $id;

        $this->edit_name    = $order->customer_name;
        $this->edit_email   = $order->customer_email;
        $this->edit_phone   = $order->customer_phone;
        $this->edit_address = $order->shipping_address;
        $this->edit_city    = $order->city;
        $this->edit_postal  = $order->postal_code;

        // Tracking
        $this->edit_tracking_number = $order->tracking_number ?? '';
        $this->edit_tracking_url    = $order->tracking_url    ?? '';

        // Parcel weight for courier booking: sum of product weights × quantity
        $this->resetValidation('courierWeightGrams');
        $this->courierWeightGrams = $order->calculateParcelWeightGrams();
    }

    public function updateOrderDetails(): void
    {
        $this->validate([
            'edit_name'    => 'required|string|max:255',
            'edit_email'   => 'required|email|max:255',
            'edit_phone'   => 'nullable|string|max:20',
            'edit_address' => 'required|string',
            'edit_city'    => 'required|string|max:100',
        ]);

        Order::findOrFail($this->viewingOrder)->update([
            'customer_name'    => $this->edit_name,
            'customer_email'   => $this->edit_email,
            'customer_phone'   => $this->edit_phone,
            'shipping_address' => $this->edit_address,
            'city'             => $this->edit_city,
            'postal_code'      => $this->edit_postal,
        ]);

        session()->flash('success', 'Order details updated successfully.');
    }

    // ---------------------------------------------------------------
    // Tracking number update (dedicated save button in modal)
    // ---------------------------------------------------------------

    public function updateTracking(): void
    {
        $this->validate([
            'edit_tracking_number' => 'nullable|string|max:100',
            'edit_tracking_url'    => 'nullable|url|max:500',
        ]);

        $order = Order::findOrFail($this->viewingOrder);

        $order->update([
            'tracking_number' => $this->edit_tracking_number ?: null,
            'tracking_url'    => $this->edit_tracking_url    ?: null,
        ]);

        // Auto-advance status to 'shipped' if not already shipped/delivered/cancelled
        // and a tracking number was just added.
        if (
            $this->edit_tracking_number &&
            ! in_array($order->status, ['shipped', 'delivered', 'cancelled'])
        ) {
            $order->update(['status' => 'shipped']);

            OrderStatusHistory::create([
                'order_id'   => $order->id,
                'status'     => 'shipped',
                'note'       => 'Marked as shipped after tracking number added by admin',
                'created_at' => now(),
            ]);

            $this->sendStatusNotification($order->fresh(), 'shipped');
        }

        session()->flash('success', 'Tracking information saved.');
    }

    public function closeOrder(): void
    {
        $this->viewingOrder = null;
        $this->reset([
            'edit_name', 'edit_email', 'edit_phone',
            'edit_address', 'edit_city', 'edit_postal',
            'edit_tracking_number', 'edit_tracking_url',
        ]);
    }

    // ---------------------------------------------------------------
    // Quick-view drawer (design: right-side panel, separate from the
    // full Details modal above — opened by a different row button)
    // ---------------------------------------------------------------

    public function openQuickView(int $orderId): void
    {
        $order = Order::findOrFail($orderId);

        $this->quickViewOrderId       = $orderId;
        $this->quickViewWarehouseNote = (string) $order->warehouse_note;

        // Reuse the same courier-picker state the booking form needs,
        // exactly like viewOrder() does for the Details modal's courier tab.
        $this->resetValidation('courierWeightGrams');
        $this->courierWeightGrams = $order->calculateParcelWeightGrams();

        $this->reset([
            'carrybeeCityId', 'carrybeeZoneId', 'carrybeeAreaId', 'carrybeeZones', 'carrybeeAreas',
            'carrybeeCityName', 'carrybeeZoneName', 'carrybeeAreaName',
            'steadfastDistrictName', 'steadfastThanaName',
        ]);
        $this->steadfastGroupedCache = null;
    }

    public function closeQuickView(): void
    {
        $this->quickViewOrderId       = null;
        $this->quickViewWarehouseNote = '';
    }

    /**
     * "Call to Confirm" button in the drawer. Just logs who/when — there's no
     * telephony integration, the actual call happens via the tel: link in the view.
     */
    public function confirmCall(int $orderId): void
    {
        Order::findOrFail($orderId)->update([
            'call_confirmed_at' => now(),
            'call_confirmed_by' => auth()->id(),
        ]);

        session()->flash('success', 'Marked as called and confirmed.');
    }

    public function toggleAddressVerified(int $orderId): void
    {
        $order = Order::findOrFail($orderId);

        $order->update([
            'address_verified_at' => $order->address_verified_at ? null : now(),
        ]);

        session()->flash('success', $order->address_verified_at ? 'Address marked verified.' : 'Address verification cleared.');
    }

    public function saveWarehouseNote(int $orderId): void
    {
        $this->validate([
            'quickViewWarehouseNote' => 'nullable|string|max:255',
        ]);

        Order::findOrFail($orderId)->update([
            'warehouse_note' => $this->quickViewWarehouseNote ?: null,
        ]);

        session()->flash('success', 'Warehouse note saved.');
    }

    /**
     * Combined "Cancel Order / Flag Fraud" danger-zone action (design merges
     * both into one button). Cancels the order AND runs the existing fraud
     * flag + blacklist logic from markAsFraud(), so nothing duplicates it.
     */
    public function cancelAndFlagOrder(int $orderId, string $reason = ''): void
    {
        $reason = trim($reason);

        if ($reason === '') {
            session()->flash('error', 'A cancel reason is required.');
            return;
        }

        $order = Order::findOrFail($orderId);

        $order->update(['status' => 'cancelled', 'cancel_reason' => $reason]);

        OrderStatusHistory::create([
            'order_id'   => $order->id,
            'status'     => 'cancelled',
            'note'       => 'Cancelled and flagged as fraud by admin (quick-view drawer): ' . $reason,
            'created_at' => now(),
        ]);

        $this->markAsFraud($orderId, blacklistPhone: true);

        $this->closeQuickView();

        session()->flash('success', 'Order cancelled and flagged as fraud.');
    }
    // ---------------------------------------------------------------
    // Fraud Check (on-demand from admin panel)
    // ---------------------------------------------------------------

    public function runFraudCheck(int $orderId): void
    {
        $order  = Order::findOrFail($orderId);
        $result = app(FraudCheckService::class)->check($order->customer_phone);

        $order->update([
            'fraud_status'     => $result['status'],
            'fraud_score'      => $result['score'],
            'fraud_data'       => $result['raw'],
            'fraud_checked_at' => now(),
        ]);

        session()->flash('success', 'Fraud check completed: ' . ucfirst($result['status'] ?? 'unknown'));
    }

    /**
     * One-click manual fraud marking by admin.
     * Optionally blacklists the customer's phone number so future
     * orders from the same number are auto-flagged (Layer 10).
     */
    public function markAsFraud(int $orderId, bool $blacklistPhone = true): void
    {
        $order = Order::findOrFail($orderId);

        $order->update([
            'fraud_status'     => 'fraud',
            'fraud_checked_at' => now(),
            'is_flagged'       => true,
            'flag_reasons'     => array_values(array_unique(array_merge(
                $order->flag_reasons ?? [],
                ['Manually marked as fraud by admin.']
            ))),
        ]);

        if ($blacklistPhone && $order->customer_phone) {
            \App\Models\FraudList::updateOrCreate(
                ['type' => 'phone', 'value' => $this->normalizePhone($order->customer_phone)],
                [
                    'list_type'  => 'blacklist',
                    'reason'     => 'Auto-added: marked as fraud on order #' . ($order->order_number ?? $order->id),
                    'created_by' => auth()->id(),
                ]
            );
        }

        session()->flash('success', 'Order marked as fraud' . ($blacklistPhone ? ' and phone number blacklisted.' : '.'));
    }

    public function markAsSafe(int $orderId): void
    {
        $order = Order::findOrFail($orderId);

        $order->update([
            'fraud_status'     => 'safe',
            'fraud_checked_at' => now(),
        ]);

        session()->flash('success', 'Order marked as safe.');
    }

    // ---------------------------------------------------------------
    // Meta Purchase confirmation (manual, admin-controlled)
    // ---------------------------------------------------------------

    public function confirmPurchase(int $orderId): void
    {
        // Wrapped in a transaction with a row lock so two near-simultaneous
        // requests (double-click, double-tap, retried request) can never
        // both pass the "already sent?" check — the second request blocks
        // until the first commits, then sees fb_purchase_sent_at is already
        // set and exits cleanly instead of sending a duplicate Purchase event.
        try {
            $alreadySent = \Illuminate\Support\Facades\DB::transaction(function () use ($orderId) {
                $order = Order::with('items')->lockForUpdate()->findOrFail($orderId);

                if (! empty($order->fb_purchase_sent_at)) {
                    return true;
                }

                AnalyticsService::trackPurchase($order, force: false, confirmedByUserId: auth()->id());

                return false;
            });
        } catch (\Throwable $e) {
            Log::error('Purchase confirm failed', ['order' => $orderId, 'error' => $e->getMessage()]);
            session()->flash('error', 'Purchase event failed: ' . $e->getMessage());
            return;
        }

        session()->flash(
            $alreadySent ? 'error' : 'success',
            $alreadySent
                ? 'Purchase event was already sent for this order.'
                : 'Purchase event sent to Meta for order #' . ($orderId) . '.'
        );
    }

    /**
     * Bulk "Confirm Meta Purchase". Only clean, unsent, active orders are sent;
     * flagged / fraud / cancelled / lost / already-sent ones are skipped and reported.
     */
    public function applyBulkConfirmPurchase(): void
    {
        abort_unless(auth()->user()->can('orders.edit'), 403);

        if (empty($this->selectedOrders)) {
            session()->flash('error', 'Select at least one order first.');
            return;
        }

        $sent    = [];
        $skipped = [];

        foreach (Order::with('items')->whereIn('id', $this->selectedOrders)->get() as $order) {
            $label = '#' . ($order->order_number ?? $order->id);

            if (! empty($order->fb_purchase_sent_at)) {
                $skipped[] = "{$label} (already sent)";
                continue;
            }

            if (in_array($order->status, ['cancelled', 'lost'], true)) {
                $skipped[] = "{$label} ({$order->status})";
                continue;
            }

            if ($order->is_flagged || $order->fraud_status === 'fraud') {
                $skipped[] = "{$label} (flagged / fraud, confirm it individually)";
                continue;
            }

            try {
                $didSend = DB::transaction(function () use ($order) {
                    // Row lock: a double tap or second admin tab can never send twice.
                    $locked = Order::with('items')->lockForUpdate()->findOrFail($order->id);

                    if (! empty($locked->fb_purchase_sent_at)) {
                        return false;
                    }

                    AnalyticsService::trackPurchase($locked, force: false, confirmedByUserId: auth()->id());

                    return true;
                });

                $didSend ? $sent[] = $label : $skipped[] = "{$label} (already sent)";
            } catch (\Throwable $e) {
                Log::error('Bulk purchase confirm failed', ['order' => $order->id, 'error' => $e->getMessage()]);
                $skipped[] = "{$label} (failed: " . \Illuminate\Support\Str::limit($e->getMessage(), 80) . ')';
            }
        }

        $this->selectedOrders = [];
        $this->selectAll      = false;

        if (! empty($sent)) {
            session()->flash('success', count($sent) . ' Purchase event(s) sent to Meta: ' . implode(', ', $sent));
        }

        if (! empty($skipped)) {
            session()->flash('error', count($skipped) . ' skipped: ' . implode('; ', $skipped));
        }
    }

    public function resendPurchase(int $orderId): void
    {
        $order = Order::with('items')->findOrFail($orderId);

        try {
            AnalyticsService::trackPurchase($order, force: true, confirmedByUserId: auth()->id());
        } catch (\Throwable $e) {
            Log::error('Purchase resend failed', ['order' => $orderId, 'error' => $e->getMessage()]);
            session()->flash('error', 'Purchase event failed: ' . $e->getMessage());
            return;
        }

        session()->flash('success', 'Purchase event re-sent to Meta for order #' . ($order->order_number ?? $order->id) . '.');
    }

    private function normalizePhone(string $phone): string
    {
        $phone = preg_replace('/[\s\-\(\)]/', '', $phone);

        if (str_starts_with($phone, '+880')) {
            $phone = '0' . substr($phone, 4);
        }

        if (str_starts_with($phone, '880') && strlen($phone) === 13) {
            $phone = '0' . substr($phone, 3);
        }

        return $phone;
    }
    // ---------------------------------------------------------------
    // Courier booking
    // ---------------------------------------------------------------

    public function bookShipment(int $orderId): void
    {
        $order = Order::with('items')->findOrFail($orderId);

        if ($order->courier || $order->isDirectDelivery()) {
            session()->flash('error', $order->isDirectDelivery()
                ? 'This order is set to Direct Delivery. Undo it from the order page first.'
                : 'This order is already booked with ' . ucfirst($order->courier) . '.');
            return;
        }

        $options = [];

        if ($this->selectedCourier === 'carrybee') {
            if (! $this->carrybeeCityId || ! $this->carrybeeZoneId) {
                session()->flash('error', 'Please select a City and Zone for Carrybee before booking.');
                return;
            }

            $store = $this->resolveCarrybeeStore();

            if (! $store) {
                session()->flash('error', 'Select a valid Carrybee pickup store (add stores in Settings → Courier).');
                return;
            }

            $storeName = $store['name'];

            $weight = (int) $this->courierWeightGrams;

            if ($weight < 1 || $weight > 25000) {
                $this->addError('courierWeightGrams', 'Parcel weight must be between 1 and 25,000 grams.');
                return;
            }

            $options = [
                'city_id'       => $this->carrybeeCityId,
                'zone_id'       => $this->carrybeeZoneId,
                'area_id'       => $this->carrybeeAreaId,
                'delivery_type' => $this->carrybeeDeliveryType,
                'store_id'      => $store['store_id'],
                'weight_grams'  => $weight,
            ];
        }

        if ($this->selectedCourier === 'steadfast') {
            if (! $this->steadfastDistrictName || ! $this->steadfastThanaName) {
                session()->flash('error', 'Please select a District and Thana for Steadfast before booking.');
                return;
            }

            // Guard against stale client state (e.g. district list refreshed
            // between page load and submit) — re-validate against the current list.
            $thanas = $this->steadfastGrouped()[$this->steadfastDistrictName] ?? [];

            if (! in_array($this->steadfastThanaName, $thanas, true)) {
                session()->flash('error', 'That Thana is no longer valid for the selected District — please reselect.');
                return;
            }

            $options = [
                'district_name' => $this->steadfastDistrictName,
                'upazila_name'  => $this->steadfastThanaName,
            ];
        }

        try {
            $result = app(CourierService::class)->book($order, $this->selectedCourier, $options);

            $order->update([
                'courier'         => $result['courier'],
                'consignment_id'  => $result['consignment_id'],
                'tracking_number' => $result['tracking_number'],
                'tracking_url'    => $result['tracking_url'] ?? null,
                'courier_status'  => $result['courier_status'] ?? null,
                'status'          => 'processing',
            ]);

            OrderStatusHistory::create([
                'order_id'   => $order->id,
                'status'     => 'processing',
                'note'       => ucfirst($result['courier']) . ' shipment booked. Consignment: ' . $result['consignment_id']
                                . (isset($storeName) ? " (Store: {$storeName})" : ''),
                'created_at' => now(),
            ]);

            if ($this->viewingOrder === $orderId) {
                $this->edit_tracking_number = $result['tracking_number'];
                $this->edit_tracking_url    = $result['tracking_url'] ?? '';
            }

            session()->flash('success', ucfirst($result['courier']) . ' booked ✓ Tracking: ' . $result['tracking_number']);

        } catch (\Throwable $e) {
            Log::error('Courier booking failed', ['order' => $orderId, 'error' => $e->getMessage()]);
            session()->flash('error', 'Booking failed: ' . $e->getMessage());
        }

        // Reset the pickers after a booking attempt so they're fresh for the next order
        $this->reset([
            'carrybeeCityId', 'carrybeeZoneId', 'carrybeeAreaId', 'carrybeeZones', 'carrybeeAreas',
            'carrybeeCityName', 'carrybeeZoneName', 'carrybeeAreaName',
            'steadfastDistrictName', 'steadfastThanaName',
        ]);
        $this->steadfastGroupedCache = null;
    }

    public function syncCourierStatus(int $orderId): void
    {
        $order  = Order::findOrFail($orderId);
        $status = app(CourierService::class)->syncStatus($order);

        if ($status) {
            $order->update(['courier_status' => $status]);
            session()->flash('success', 'Courier status synced: ' . $status);

            // Guarded: booked only, never overrides manual cancel/hold, forward-only.
            $resolved = $order->courierTransitionTo(Order::resolveCourierStatus($status));

            if ($resolved) {
                $this->updateStatus($order->id, $resolved, 'Auto-updated from courier sync (' . $status . ')');
            }
        } else {
            session()->flash('error', 'Could not fetch courier status.');
        }
    }

    // ---------------------------------------------------------------
    // Helpers
    // ---------------------------------------------------------------

    private function sendStatusNotification(Order $order, string $status): void
    {
        if (! $order->customer_email) return;

        $notificationClass = match($status) {
            'shipped'   => OrderShippedNotification::class,
            'delivered' => OrderDeliveredNotification::class,
            default     => null,
        };

        if ($notificationClass) {
            Notification::route('mail', $order->customer_email)
                ->notify(new $notificationClass($order));
        }
    }

    // ---------------------------------------------------------------
    // Render
    // ---------------------------------------------------------------

    /**
     * Per-customer order count by phone, for the current page of orders only
     * (batched into one query so the "Nth order" / VIP badge never causes N+1).
     * VIP threshold: more than 5 total orders on that phone number.
     */
    private function customerOrderCountsFor($orders): array
    {
        $phones = $orders->pluck('customer_phone')->filter()->unique()->values();

        if ($phones->isEmpty()) {
            return [];
        }

        return Order::whereIn('customer_phone', $phones)
            ->selectRaw('customer_phone, count(*) as total')
            ->groupBy('customer_phone')
            ->pluck('total', 'customer_phone')
            ->all();
    }

    /**
     * Percentage change in GMV (delivered + processing + shipped totals, i.e.
     * non-cancelled revenue) over the last 30 days vs the 30 days before that.
     */
    private function gmvTrendPercent(): float
    {
        $current = Order::where('status', '!=', 'cancelled')
            ->where('created_at', '>=', now()->subDays(30))
            ->sum('total');

        $previous = Order::where('status', '!=', 'cancelled')
            ->whereBetween('created_at', [now()->subDays(60), now()->subDays(30)])
            ->sum('total');

        if ((float) $previous <= 0) {
            return $current > 0 ? 100.0 : 0.0;
        }

        return round((($current - $previous) / $previous) * 100);
    }

        /**
     * All KPI + tab counts come from ONE grouped status query, so the tabs,
     * the Active Pipeline card and the totals can never disagree.
     *
     * @return array{0: array<string, mixed>, 1: array<string, int>}
     */
    private function buildStats(): array
    {
        $statusCounts = Order::select('status', DB::raw('count(*) as total'))
            ->groupBy('status')
            ->pluck('total', 'status');

        $count = fn (string ...$keys): int => (int) collect($keys)
            ->sum(fn ($k) => (int) ($statusCounts[$k] ?? 0));

        $macroCounts        = collect(self::MACRO_GROUPS)
            ->map(fn ($statuses) => $count(...$statuses))
            ->all();
        $macroCounts['all'] = (int) $statusCounts->sum();

        $pending    = $count('pending');
        $processing = $count('processing');
        $transit    = $count('shipped');
        $outForDel  = $count('assigned_for_delivery');
        $hold       = $count('scheduled', 'on_hold');
        $delivered  = $count('delivered');
        $returned   = $count('returned');
        $returning  = $count('returning');
        $cancelled  = $count('cancelled');

        $completedBase = $delivered + $cancelled + $returned;
        $gmv           = (float) Order::where('status', '!=', 'cancelled')->sum('total');
        $validOrders   = max(1, $macroCounts['all'] - $cancelled);

        $stats = [
            'total'          => $macroCounts['all'],
            'flagged'        => Order::where('is_flagged', true)->count(),
            'incomplete'     => \App\Models\IncompleteOrder::notRecovered()->count(),
            'gmv'            => $gmv,
            'aov'            => $gmv / $validOrders,
            'gmv_trend_pct'  => $this->gmvTrendPercent(),

            // Active pipeline = pending + processing + hold/scheduled + in transit + out for delivery
            'active_count'   => $pending + $processing + $hold + $transit + $outForDel,
            'active_pending' => $pending,
            'active_process' => $processing,
            'active_hold'    => $hold,
            'active_transit' => $transit,
            'active_out'     => $outForDel,

            'delivered'             => $delivered,
            'completed_base'        => max(1, $completedBase),
            'delivered_success_pct' => $completedBase > 0 ? round(($delivered / $completedBase) * 100, 1) : 0,
            'rto_rate'              => $completedBase > 0 ? round((($returned + $returning) / $completedBase) * 100, 1) : 0,

            'fraud'          => Order::where('fraud_status', 'fraud')->count(),
            'returning'      => $returning,
            'returned'       => $returned,
            'cancelled'      => $cancelled,
            'pending'        => $pending,
            'on_hold'        => $count('on_hold'),
            'scheduled'      => $count('scheduled'),
            'at_risk_gmv'    => (float) Order::where(fn ($q) => $q
                                    ->where('is_flagged', true)
                                    ->orWhereIn('status', ['returning', 'returned']))
                                    ->sum('total'),
        ];

        return [$stats, $macroCounts];
    }

    /**
     * Steadfast reports no rider/acceptance info for pickups, so the state is derived:
     *  idle      – no Steadfast parcels waiting in Processing
     *  requested – parcels waiting and a pickup was requested in the last 24h
     *  needed    – parcels waiting and no request in the last 24h
     *
     * @return array<string, mixed>
     */
    private function pickupOverview(): array
    {
        $waiting = Order::where('courier', 'steadfast')->where('status', 'processing')->count();
        $latest  = \App\Models\SteadfastPickupRequest::orderByDesc('requested_at')->first();

        $requestedAt    = $latest?->requested_at;
        $requestedToday = $requestedAt
            && $requestedAt->copy()->timezone('Asia/Dhaka')->isSameDay(now('Asia/Dhaka'));
        $recent         = $requestedAt && $requestedAt->gte(now()->subHours(24));

        return [
            'state'           => match (true) {
                $waiting === 0 => 'idle',
                $recent        => 'requested',
                default        => 'needed',
            },
            'waiting'         => $waiting,
            'latest'          => $latest,
            'requested_today' => $requestedToday,
            // Green-button rule: a request made today (Dhaka time) at or after 9:00 AM.
            'requested_after_nine' => (bool) ($requestedAt
                && $requestedAt->gte(now('Asia/Dhaka')->startOfDay()->addHours(9))),
        ];
    }

    public function render()
    {
        $orders = $this->filteredOrdersQuery()
            ->with('purchaseConfirmedBy:id,name')
            ->orderBy($this->sortField, $this->sortDirection)
            ->paginate($this->perPage);

        $customerOrderCounts = $this->customerOrderCountsFor($orders);

        $selectedOrder = $this->viewingOrder
            ? Order::with('items.product', 'statusHistory', 'shippingZone')->find($this->viewingOrder)
            : null;

        $quickViewOrder = $this->quickViewOrderId
            ? Order::with('items.product', 'shippingZone')->find($this->quickViewOrderId)
            : null;

        $incompleteOrders = $this->filteredIncompleteQuery()
            ->with('shippingZone')
            ->paginate($this->perPage, ['*'], 'incompletePage');

        $paymentMethods = Order::whereNotNull('payment_method')
            ->distinct()
            ->orderBy('payment_method')
            ->pluck('payment_method');

        $icModalOpen = $this->confirmingIncomplete || $this->manualOrder;
        $icZones     = $icModalOpen ? ShippingZone::active()->get(['id', 'name']) : collect();
        $icProducts  = $icModalOpen ? Product::where('is_active', true)->orderBy('name')->get(['id', 'name']) : collect();

        [$stats, $macroCounts] = $this->buildStats();

        // Product filter dropdown: only needed on the Orders tab.
        // Selected products are always shown; the rest is capped at 40 and searchable.
        $productFilterSelected = collect();
        $productFilterOptions  = collect();

        if ($this->mainTab === 'orders') {
            $selectedIds = $this->productFilterIds();
            $term        = trim($this->productSearch);

            if (! empty($selectedIds)) {
                $productFilterSelected = Product::whereIn('id', $selectedIds)
                    ->orderBy('name')
                    ->get(['id', 'name']);
            }

            $productFilterOptions = Product::query()
                ->when(! empty($selectedIds), fn ($q) => $q->whereNotIn('id', $selectedIds))
                ->when($term !== '', fn ($q) => $q->where('name', 'like', '%' . $term . '%'))
                ->orderBy('name')
                ->limit(40)
                ->get(['id', 'name']);
        }

        $productStats = ($this->mainTab === 'orders' && ! empty($this->productFilter))
            ? $this->productFilterStats()
            : [];

        return view('livewire.admin.orders', [
            'productStats'        => $productStats,
            'sourceStats'         => $this->mainTab === 'orders' ? $this->sourceStats() : [],
            'pickupOverview'      => $this->mainTab === 'orders' ? $this->pickupOverview() : null,
            'mainTab'             => $this->mainTab ?? 'orders',
            'macroFilters'        => $this->macroFilters,
            'macroCounts'         => $macroCounts,
            'orderStatuses'       => Order::STATUS_META,
            'icZones'             => $icZones,
            'icProducts'          => $icProducts,
            'orders'              => $orders,
            'customerOrderCounts' => $customerOrderCounts,
            'selectedOrder'       => $selectedOrder,
            'quickViewOrder'      => $quickViewOrder,
            'incompleteOrders'    => $incompleteOrders,
            'paymentMethods'      => $paymentMethods,
            'productFilterSelected' => $productFilterSelected,
            'productFilterOptions'  => $productFilterOptions,
            'couriers'            => ['steadfast', 'pathao', 'redx', 'carrybee', 'direct'],
            'stats'               => $stats,
        ]);
    }
}
