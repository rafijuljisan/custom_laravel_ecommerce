<?php

namespace App\Livewire\Admin\Finance;

use App\Livewire\Concerns\AuthorizesFinance;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.admin')]
#[Title('Finance Overview')]
class Home extends Component
{
    use AuthorizesFinance;

    public function mount(): void
    {
        $this->authorizeFinance('finance_dashboard.view');
    }

    public function render()
    {
        $user = auth()->user();

        $widgets = collect(config('finance.widgets', []))
            ->filter(fn ($widget) => $user->can($widget['permission']))
            ->sortBy('order')
            ->values();

        return view('livewire.admin.finance.home', compact('widgets'));
    }
}
