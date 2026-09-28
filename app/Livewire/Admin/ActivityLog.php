<?php

namespace App\Livewire\Admin;

use Livewire\Component;
use Livewire\WithPagination;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Spatie\Activitylog\Models\Activity;
use App\Models\User;

#[Layout('components.layouts.admin')]
class ActivityLog extends Component
{
    use WithPagination;
    use \App\Livewire\Concerns\WithPerPage;

    #[Url(as: 'q', history: true)]
    public string $search = '';

    #[Url(as: 'causer', history: true)]
    public string $causerId = '';

    #[Url(as: 'log_name', history: true)]
    public string $logName = '';

    #[Url(as: 'from', history: true)]
    public string $dateFrom = '';

    #[Url(as: 'to', history: true)]
    public string $dateTo = '';


    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingCauserId(): void
    {
        $this->resetPage();
    }

    public function updatingLogName(): void
    {
        $this->resetPage();
    }

    public function updatingDateFrom(): void
    {
        $this->resetPage();
    }

    public function updatingDateTo(): void
    {
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->reset(['search', 'causerId', 'logName', 'dateFrom', 'dateTo']);
        $this->resetPage();
    }

    public function getLogNamesProperty()
    {
        return Activity::query()
            ->select('log_name')
            ->whereNotNull('log_name')
            ->distinct()
            ->orderBy('log_name')
            ->pluck('log_name');
    }

    public function getCausersProperty()
    {
        return User::query()
            ->whereIn('id', Activity::query()->whereNotNull('causer_id')->distinct()->pluck('causer_id'))
            ->orderBy('name')
            ->get(['id', 'name', 'email']);
    }

    public function render()
    {
        $activities = Activity::query()
            ->with(['causer', 'subject'])
            ->when($this->search !== '', function ($query) {
                $query->where(function ($q) {
                    $q->where('description', 'like', "%{$this->search}%")
                        ->orWhere('log_name', 'like', "%{$this->search}%")
                        ->orWhere('properties', 'like', "%{$this->search}%");
                });
            })
            ->when($this->causerId !== '', fn ($query) => $query->where('causer_id', $this->causerId))
            ->when($this->logName !== '', fn ($query) => $query->where('log_name', $this->logName))
            ->when($this->dateFrom !== '', fn ($query) => $query->whereDate('created_at', '>=', $this->dateFrom))
            ->when($this->dateTo !== '', fn ($query) => $query->whereDate('created_at', '<=', $this->dateTo))
            ->orderByDesc('created_at')
            ->paginate($this->perPage);

        return view('livewire.admin.activity-log', [
            'activities' => $activities,
            'logNames' => $this->logNames,
            'causers' => $this->causers,
        ]);
    }
}
