<?php

namespace App\Livewire\Admin\Finance;

use App\Livewire\Concerns\AuthorizesFinance;
use App\Models\Finance\ExpenseCategory;
use App\Models\Finance\MarketingCampaign;
use App\Models\Finance\MarketingPlatform;
use App\Models\Product;
use App\Services\Finance\MarketingService;
use DomainException;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.admin')]
#[Title('Marketing Campaigns')]
class Campaigns extends Component
{
    use AuthorizesFinance;

    public bool $showPlatformForm = false;
    public string $platform_name  = '';

    public bool $showForm      = false;
    public ?int $editingId     = null;
    public string $name                 = '';
    public string $marketing_platform_id = '';
    public string $expense_category_id  = '';
    public string $notes                = '';

    public ?int   $allocatingId       = null;
    public ?string $allocation_date   = null;
    public array  $allocationLines    = [];

    public function mount(): void
    {
        $this->authorizeFinance('finance_marketing.view');
    }

    // ── Platforms ─────────────────────────────────────────────

    public function startCreatePlatform(): void
    {
        $this->authorizeFinance('finance_marketing.manage_platforms');
        $this->platform_name    = '';
        $this->showPlatformForm = true;
    }

    public function savePlatform(): void
    {
        $this->authorizeFinance('finance_marketing.manage_platforms');

        $this->validate(['platform_name' => ['required', 'string', 'max:100', 'unique:marketing_platforms,name']]);

        MarketingPlatform::create([
            'name'      => trim($this->platform_name),
            'slug'      => Str::slug($this->platform_name),
            'is_active' => true,
        ]);

        $this->platform_name    = '';
        $this->showPlatformForm = false;
        session()->flash('success', 'Platform added.');
    }

    public function togglePlatform(int $id): void
    {
        $this->authorizeFinance('finance_marketing.manage_platforms');

        $platform = MarketingPlatform::findOrFail($id);
        $platform->update(['is_active' => ! $platform->is_active]);
    }

    // ── Campaigns ─────────────────────────────────────────────

    public function startCreate(): void
    {
        $this->authorizeFinance('finance_marketing.create');
        $this->resetForm();
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        $this->authorizeFinance('finance_marketing.create');

        $c = MarketingCampaign::findOrFail($id);

        $this->resetForm();
        $this->editingId              = $c->id;
        $this->name                   = $c->name;
        $this->marketing_platform_id  = (string) $c->marketing_platform_id;
        $this->expense_category_id    = (string) $c->expense_category_id;
        $this->notes                  = (string) $c->notes;
        $this->showForm                = true;
    }

    public function cancel(): void
    {
        $this->resetForm();
    }

    public function save(): void
    {
        $this->authorizeFinance('finance_marketing.create');

        $this->validate([
            'name'                  => ['required', 'string', 'max:150'],
            'marketing_platform_id' => ['required', Rule::exists('marketing_platforms', 'id')->where('is_active', true)],
            'expense_category_id'   => ['required', Rule::exists('expense_categories', 'id')->where('is_active', true)],
            'notes'                 => ['nullable', 'string', 'max:500'],
        ]);

        $payload = [
            'name'                  => trim($this->name),
            'marketing_platform_id' => (int) $this->marketing_platform_id,
            'expense_category_id'   => (int) $this->expense_category_id,
            'notes'                 => trim($this->notes) ?: null,
        ];

        if ($this->editingId) {
            MarketingCampaign::findOrFail($this->editingId)->update($payload);
            $message = 'Campaign updated.';
        } else {
            MarketingCampaign::create($payload + ['is_active' => true, 'created_by' => auth()->id()]);
            $message = 'Campaign created. Set its product allocation next.';
        }

        $this->resetForm();
        session()->flash('success', $message);
    }

    public function toggleActive(int $id): void
    {
        $this->authorizeFinance('finance_marketing.create');

        $c = MarketingCampaign::findOrFail($id);
        $c->update(['is_active' => ! $c->is_active]);
    }

    // ── Allocation ────────────────────────────────────────────

    public function startAllocate(int $id): void
    {
        $this->authorizeFinance('finance_marketing.allocate');

        $campaign = MarketingCampaign::findOrFail($id);
        $latest   = $campaign->latestAllocation();

        $this->allocatingId     = $campaign->id;
        $this->allocation_date  = now()->toDateString();
        $this->allocationLines  = $latest
            ? $latest->allocations->map(fn ($a) => ['product_id' => (string) $a->product_id, 'percentage' => (string) $a->percentage])->all()
            : [['product_id' => '', 'percentage' => '100']];

        $this->resetValidation();
    }

    public function cancelAllocate(): void
    {
        $this->reset(['allocatingId', 'allocation_date', 'allocationLines']);
        $this->resetValidation();
    }

    public function addAllocationLine(): void
    {
        $this->allocationLines[] = ['product_id' => '', 'percentage' => ''];
    }

    public function removeAllocationLine(int $index): void
    {
        unset($this->allocationLines[$index]);
        $this->allocationLines = array_values($this->allocationLines);

        if (empty($this->allocationLines)) {
            $this->allocationLines = [['product_id' => '', 'percentage' => '100']];
        }
    }

    public function getAllocationTotalProperty(): float
    {
        return round(collect($this->allocationLines)->sum(fn ($l) => (float) ($l['percentage'] ?: 0)), 2);
    }

    public function saveAllocation(MarketingService $service): void
    {
        $this->authorizeFinance('finance_marketing.allocate');

        $this->validate([
            'allocation_date'               => ['required', 'date'],
            'allocationLines'               => ['required', 'array', 'min:1', 'max:20'],
            'allocationLines.*.product_id'  => ['required', 'integer', 'exists:products,id'],
            'allocationLines.*.percentage'  => ['required', 'numeric', 'min:0.01', 'max:100'],
        ], [
            'allocationLines.*.product_id.required' => 'Select a product on every line.',
        ]);

        try {
            $service->saveAllocation(MarketingCampaign::findOrFail($this->allocatingId), $this->allocation_date, $this->allocationLines, auth()->user());
        } catch (DomainException $e) {
            $this->addError('allocationLines', $e->getMessage());
            return;
        }

        $this->cancelAllocate();
        session()->flash('success', 'Allocation saved. Spend logged on or after this date uses this split.');
    }

    private function resetForm(): void
    {
        $this->reset(['showForm', 'editingId', 'name', 'marketing_platform_id', 'expense_category_id', 'notes']);
        $this->resetValidation();
    }

    public function render()
    {
        $campaigns = MarketingCampaign::with(['platform', 'category', 'allocationVersions.allocations.product'])
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->get();

        $allocating = $this->allocatingId ? MarketingCampaign::find($this->allocatingId) : null;

        return view('livewire.admin.finance.campaigns', [
            'campaigns'  => $campaigns,
            'platforms'  => MarketingPlatform::orderByDesc('is_active')->orderBy('name')->get(),
            'categories' => ExpenseCategory::active()->with('parent')->get()
                ->map(fn ($c) => ['id' => $c->id, 'label' => $c->parent ? "{$c->parent->name} › {$c->name}" : $c->name])
                ->sortBy('label')->values(),
            'products'   => Product::orderBy('name')->get(['id', 'name']),
            'allocating' => $allocating,
        ]);
    }
}
