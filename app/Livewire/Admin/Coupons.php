<?php

namespace App\Livewire\Admin;

use App\Livewire\Concerns\HandlesCardPrintOptions;
use App\Models\Coupon;
use App\Models\CouponCard;
use App\Models\CouponCardBackground;
use App\Models\Product;
use App\Services\WishCardPdf;
use App\Support\WishCard;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Renderless;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('components.layouts.admin')]
#[Title('Manage Coupons')]
class Coupons extends Component
{
    use WithFileUploads;
    use HandlesCardPrintOptions;

    // Form fields
    public $name       = '';
    public $code       = '';
    public $code_mode  = 'shared';
    public $scope      = 'order';
    public $type       = 'fixed';
    public $value      = '';
    public $min_spend  = '';
    public $starts_at  = '';
    public $expires_at = '';
    public string $periodPreset = 'custom';
    public $is_active  = true;
    public array $productIds = [];
    public string $productSearch = '';
    public array $cardTexts = WishCard::DEFAULT_TEXTS;

    // Edit, print and upload state
    public $editingId  = null;
    public $printingId = null;
    public $quantity   = 10;
    public $uploads    = [];

    /** Fills the dates from today, e.g. for a shared code valid for 15 days. */
    public function updatedPeriodPreset(string $value): void
    {
        if ($value !== 'custom' && array_key_exists($value, WishCard::PERIODS)) {
            $this->starts_at  = today()->toDateString();
            $this->expires_at = WishCard::periodEnd(today(), $value)->toDateString();
        }
    }

    public function resetCardTexts(): void
    {
        $this->cardTexts = WishCard::DEFAULT_TEXTS;
    }

    /**
     * Renders one sample card from the unsaved form values. Nothing is stored in the database.
     *
     * @return array{pdf?: string, error?: string}
     */
    #[Renderless]
    public function previewCard(WishCardPdf $pdf): array
    {
        try {
            $code = strtoupper(trim((string) $this->code)) ?: 'SAMPLE';
            $date = fn ($value) => strtotime((string) $value) !== false ? $value : null;

            $coupon = new Coupon();
            $coupon->fill([
                'code'       => $code,
                'code_mode'  => $this->code_mode,
                'scope'      => $this->scope,
                'type'       => $this->type,
                'value'      => is_numeric($this->value) ? (float) $this->value : 0,
                'min_spend'  => is_numeric($this->min_spend) ? (float) $this->min_spend : null,
                'starts_at'  => $date($this->starts_at),
                'expires_at' => $date($this->expires_at),
                'card_texts' => array_map(fn ($text) => mb_substr((string) $text, 0, 300), $this->cardTexts),
            ]);

            $coupon->setRelation('products', $this->scope === 'products'
                ? Product::whereIn('id', $this->productIds)->get(['id', 'name'])
                : collect());

            $card = [
                'name' => 'Nadia Rahman',
                'code' => $this->code_mode === 'unique' ? $code . '-SAMPLE' : $code,
            ];

            $options = WishCard::options(['layout' => 'single'] + $this->cardQuery());

            return ['pdf' => base64_encode($pdf->render($coupon, [$card], $options))];
        } catch (\Throwable $e) {
            report($e);

            return ['error' => 'The preview could not be created. Check the card settings and try again.'];
        }
    }

    public function save()
    {
        $this->code = strtoupper(trim($this->code));

        $this->validate([
            'name'         => 'nullable|string|max:100',
            'code'         => ['required', 'string', 'max:40', Rule::unique('coupons', 'code')->ignore($this->editingId)],
            'code_mode'    => 'required|in:shared,unique',
            'scope'        => 'required|in:order,products',
            'type'         => 'required|in:fixed,percent',
            'value'        => 'required|numeric|min:0.01' . ($this->type === 'percent' ? '|max:100' : ''),
            'min_spend'    => 'nullable|numeric|min:0',
            'starts_at'    => 'nullable|date',
            'expires_at'   => 'nullable|date' . ($this->starts_at ? '|after_or_equal:starts_at' : ''),
            'productIds'   => $this->scope === 'products' ? 'required|array|min:1' : 'array',
            'productIds.*' => 'integer|exists:products,id',
            'cardTexts.*'  => 'nullable|string|max:300',
        ], ['productIds.required' => 'Select at least one product.']);

        $coupon = $this->editingId ? Coupon::findOrFail($this->editingId) : new Coupon();

        if ($coupon->exists && $coupon->code_mode !== $this->code_mode && $coupon->cards()->exists()) {
            $this->addError('code_mode', 'Cards were already printed, so the code type cannot change.');
            return;
        }

        DB::transaction(function () use ($coupon) {
            $coupon->fill([
                'name'       => $this->name ?: null,
                'code'       => $this->code,
                'code_mode'  => $this->code_mode,
                'scope'      => $this->scope,
                'type'       => $this->type,
                'value'      => $this->value,
                'min_spend'  => $this->min_spend ?: null,
                'starts_at'  => $this->starts_at ?: null,
                'expires_at' => $this->expires_at ?: null,
                'is_active'  => $this->is_active,
                'card_texts' => $this->cardTexts,
            ])->save();

            $coupon->products()->sync($this->scope === 'products' ? $this->productIds : []);
        });

        session()->flash('success', $this->editingId ? 'Coupon successfully updated!' : 'Coupon successfully created!');
        $this->resetForm();
    }

    public function edit(int $id)
    {
        $coupon = Coupon::with('products:id')->findOrFail($id);

        $this->resetValidation();
        $this->periodPreset = 'custom';
        $this->editingId  = $coupon->id;
        $this->name       = (string) $coupon->name;
        $this->code       = $coupon->code;
        $this->code_mode  = $coupon->code_mode;
        $this->scope      = $coupon->scope;
        $this->type       = $coupon->type;
        $this->value      = $coupon->value;
        $this->min_spend  = $coupon->min_spend;
        $this->starts_at  = $coupon->starts_at?->format('Y-m-d') ?? '';
        $this->expires_at = $coupon->expires_at?->format('Y-m-d') ?? '';
        $this->is_active  = $coupon->is_active;
        $this->productIds = $coupon->products->pluck('id')->all();
        $this->cardTexts  = array_merge(WishCard::DEFAULT_TEXTS, $coupon->card_texts ?? []);
    }

    public function cancelEdit()
    {
        $this->resetForm();
    }

    public function delete(int $id)
    {
        Coupon::findOrFail($id)->delete();

        if ($this->printingId === $id) {
            $this->printingId = null;
        }

        session()->flash('success', 'Coupon deleted!');
    }

    public function addProduct(int $id): void
    {
        $this->productIds    = array_values(array_unique([...$this->productIds, $id]));
        $this->productSearch = '';
    }

    public function removeProduct(int $id): void
    {
        $this->productIds = array_values(array_diff($this->productIds, [$id]));
    }

    public function updatedUploads(): void
    {
        $this->validate([
            'uploads'   => 'array|max:10',
            'uploads.*' => 'image|mimes:jpg,jpeg,png,webp|max:4096|dimensions:max_width=4000,max_height=4000',
        ]);

        foreach ($this->uploads as $file) {
            CouponCardBackground::create([
                'name' => pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME),
                'path' => $file->store('coupon-cards', 'public'),
            ]);
        }

        $this->uploads = [];
        unset($this->cardBackgrounds);
        session()->flash('success', 'Background uploaded!');
    }

    public function deleteBackground(int $id): void
    {
        $background = CouponCardBackground::findOrFail($id);
        Storage::disk('public')->delete($background->path);
        $background->delete();

        if ((int) $this->cardBackground === $id) {
            $this->cardBackground = '';
        }

        unset($this->cardBackgrounds);
    }

    public function openPrint(int $id): void
    {
        $this->printingId = $id;
    }

    public function printCards(bool $preview = false): void
    {
        $coupon = Coupon::findOrFail((int) $this->printingId);
        $params = ['coupon' => $coupon->id] + $this->cardQuery();

        if ($preview) {
            $window  = $coupon->isUnique() ? $this->cardWindow() : ['starts_at' => null, 'expires_at' => null];
            $params += ['preview' => 1, 'from' => $window['starts_at'], 'to' => $window['expires_at']];
            $params['layout'] = 'single';
        } else {
            $this->validate(['quantity' => 'required|integer|min:1|max:300']);

            if ($coupon->isUnique()) {
                $window = $this->cardWindow();

                if (! $window['expires_at'] && $coupon->status() === 'expired') {
                    $this->addError('quantity', 'The coupon dates have passed. Choose a validity period.');
                    return;
                }

                $ids = DB::transaction(fn () => collect(range(1, (int) $this->quantity))
                    ->map(fn () => $coupon->cards()->create(['code' => CouponCard::generateCode($coupon->code)] + $window)->id)
                    ->all());

                $params += ['ids' => implode(',', $ids)];
            } else {
                $params += ['qty' => (int) $this->quantity];
            }
        }

        $this->dispatch('open-new-tab', url: route('admin.coupons.cards.print', $params));
    }

    private function resetForm()
    {
        $this->reset([
            'editingId', 'name', 'code', 'code_mode', 'scope', 'type', 'value', 'min_spend',
            'starts_at', 'expires_at', 'periodPreset', 'is_active', 'productIds', 'productSearch', 'cardTexts',
        ]);
        $this->resetValidation();
    }

    public function render()
    {
        $search = trim($this->productSearch);

        return view('livewire.admin.coupons', [
            'coupons'  => Coupon::withCount([
                'cards',
                'cards as used_cards_count' => fn ($q) => $q->whereNotNull('redeemed_order_id'),
            ])->latest()->get(),
            'selectedProducts' => Product::whereIn('id', $this->productIds)->get(['id', 'name']),
            'productResults'   => mb_strlen($search) >= 2
                ? Product::where('name', 'like', '%' . $search . '%')
                    ->whereNotIn('id', $this->productIds)->limit(8)->get(['id', 'name'])
                : collect(),
            'printing' => $this->printingId ? Coupon::find($this->printingId) : null,
        ]);
    }
}
