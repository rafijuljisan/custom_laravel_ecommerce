<?php

namespace App\Livewire\Concerns;

use App\Models\Finance\ExpenseCategory;
use App\Models\Product;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

trait LoadsFinanceOptions
{
    /** Active categories as "Parent › Child" for dropdowns. */
    protected function expenseCategoryOptions(): Collection
    {
        return ExpenseCategory::active()
            ->with('parent')
            ->orderBy('sort_order')
            ->orderBy('name')
            ->get()
            ->map(fn ($c) => [
                'id'    => $c->id,
                'label' => $c->parent ? "{$c->parent->name} › {$c->name}" : $c->name,
            ])
            ->sortBy('label')
            ->values();
    }

    protected function productOptions(): Collection
    {
        return Product::query()
            ->orderBy('name')
            ->get(['id', 'name'])
            ->map(fn ($p) => ['id' => $p->id, 'label' => Str::limit($p->name, 60)]);
    }
}
