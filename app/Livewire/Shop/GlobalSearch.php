<?php

namespace App\Livewire\Shop;

use Livewire\Component;
use App\Models\Product;
use App\Models\Category;
use App\Models\SearchLog;

class GlobalSearch extends Component
{
    public string $query = '';
    public array|object $results = [];

    // ── Advanced search filters ─────────────────────────────────────────────
    public bool   $showAdvanced = false;
    public string $category     = '';
    public string $min_price    = '';
    public string $max_price    = '';
    public string $minRating    = '';
    public bool   $inStockOnly  = false;
    public bool   $onSaleOnly   = false;

    // ── History / popular ───────────────────────────────────────────────────
    public array $recentSearches  = [];
    public array $popularSearches = [];

    public function mount(): void
    {
        $this->loadHistoryAndPopular();
    }

    private function loadHistoryAndPopular(): void
    {
        $userId    = auth()->id();
        $sessionId = session()->getId();

        $this->recentSearches  = SearchLog::recentFor($userId, $sessionId)->toArray();
        $this->popularSearches = SearchLog::popular()->toArray();
    }

    // Automatically runs whenever the user types in the $query input
    public function updatedQuery(): void
    {
        if (strlen($this->query) > 1) {
            $this->results = Product::where('is_active', true)
                ->where(function ($q) {
                    $q->where('name', 'like', '%' . $this->query . '%')
                      ->orWhereHas('category', fn ($c) => $c->where('name', 'like', '%' . $this->query . '%'));
                })
                ->take(5) // Limit to 5 live results
                ->get();
        } else {
            $this->results = [];
        }
    }

    /**
     * Triggered when hitting Enter or clicking the search icon.
     * Logs the search and redirects to the shop page with the term applied.
     */
    public function search()
    {
        $term = trim($this->query);

        if ($term === '') {
            return;
        }

        $resultsCount = Product::where('is_active', true)
            ->where(function ($q) use ($term) {
                $q->where('name', 'like', '%' . $term . '%')
                  ->orWhereHas('category', fn ($c) => $c->where('name', 'like', '%' . $term . '%'));
            })
            ->count();

        SearchLog::record($term, $resultsCount, auth()->id(), session()->getId());

        return redirect()->route('shop', ['q' => $term]);
    }

    /**
     * Click a recent-search or popular-search chip — search it immediately.
     */
    public function searchTerm(string $term): void
    {
        $this->query = $term;
        $this->search();
    }

    public function clearHistory(): void
    {
        SearchLog::clearFor(auth()->id(), session()->getId());
        $this->recentSearches = [];
    }

    public function toggleAdvanced(): void
    {
        $this->showAdvanced = ! $this->showAdvanced;
    }

    /**
     * Submit the advanced filter panel — redirects to the shop page using
     * the exact same query-string keys ProductList already reads via #[Url],
     * so no changes are needed there.
     */
    public function applyAdvancedSearch()
    {
        $params = array_filter([
            'q'            => trim($this->query) ?: null,
            'category'     => $this->category ?: null,
            'min_price'    => $this->min_price !== '' ? $this->min_price : null,
            'max_price'    => $this->max_price !== '' ? $this->max_price : null,
            'minRating'    => $this->minRating !== '' ? $this->minRating : null,
            'inStockOnly'  => $this->inStockOnly ? 1 : null,
            'onSaleOnly'   => $this->onSaleOnly ? 1 : null,
        ], fn ($v) => $v !== null);

        if (! empty($params['q'])) {
            $resultsCount = Product::where('is_active', true)
                ->where('name', 'like', '%' . $params['q'] . '%')
                ->count();

            SearchLog::record($params['q'], $resultsCount, auth()->id(), session()->getId());
        }

        return redirect()->route('shop', $params);
    }

    public function render()
    {
        return view('livewire.shop.global-search', [
            'categories' => Category::where('is_active', true)->orderBy('name')->get(),
        ]);
    }
}
