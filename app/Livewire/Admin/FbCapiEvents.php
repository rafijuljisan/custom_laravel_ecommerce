<?php

namespace App\Livewire\Admin;

use Livewire\Component;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\WithPagination;
use App\Models\FbCapiEvent;
use App\Jobs\SendFacebookConversionEvent;
use App\Jobs\SendTikTokConversionEvent;

#[Layout('components.layouts.admin')]
#[Title('Facebook CAPI Events')]
class FbCapiEvents extends Component
{
    use WithPagination;
    use \App\Livewire\Concerns\WithPerPage;

    public string $search       = '';
    public string $statusFilter = '';
    public string $eventFilter  = '';
    public string $platformFilter = '';
    public string $dateFrom     = '';
    public string $dateTo       = '';

    public ?int $viewingEvent = null;

    // Bulk selection
    public array $selectedEvents = [];
    public bool  $selectAll      = false;

    // ---------------------------------------------------------------
    // Pagination reset
    // ---------------------------------------------------------------

    public function updatingSearch(): void       { $this->resetPage(); }
    public function updatingStatusFilter(): void { $this->resetPage(); }
    public function updatingEventFilter(): void  { $this->resetPage(); }
    public function updatingPlatformFilter(): void { $this->resetPage(); }
    public function updatingDateFrom(): void     { $this->resetPage(); }
    public function updatingDateTo(): void       { $this->resetPage(); }

    // ---------------------------------------------------------------
    // Bulk selection
    // ---------------------------------------------------------------

    public function updatedSelectAll(bool $value): void
    {
        $this->selectedEvents = $value ? $this->baseQuery()->pluck('id')->toArray() : [];
    }

    private function baseQuery()
    {
        return FbCapiEvent::query()
            ->when($this->search, fn($q) =>
                $q->where(fn($q2) =>
                    $q2->where('event_id', 'like', "%{$this->search}%")
                       ->orWhereHas('order', fn($q3) =>
                           $q3->where('order_number', 'like', "%{$this->search}%")
                              ->orWhere('customer_name', 'like', "%{$this->search}%")
                              ->orWhere('customer_email', 'like', "%{$this->search}%")
                       )
                )
            )
            ->when($this->statusFilter, fn($q) => $q->where('status', $this->statusFilter))
            ->when($this->eventFilter, fn($q) => $q->where('event_name', $this->eventFilter))
            ->when($this->platformFilter, fn($q) => $q->where('platform', $this->platformFilter))
            ->when($this->dateFrom, fn($q) => $q->whereDate('created_at', '>=', $this->dateFrom))
            ->when($this->dateTo, fn($q) => $q->whereDate('created_at', '<=', $this->dateTo))
            ->latest();
    }

    // ---------------------------------------------------------------
    // Resend
    // ---------------------------------------------------------------

    /** Queue the right sender for the event's platform. */
    private function dispatchSend(FbCapiEvent $event): void
    {
        match ($event->platform) {
            'tiktok' => SendTikTokConversionEvent::dispatch($event->id),
            default  => SendFacebookConversionEvent::dispatch($event->id),
        };
    }

    public function resendEvent(int $id): void
    {
        $event = FbCapiEvent::findOrFail($id);

        $event->update([
            'status'        => 'pending',
            'error_message' => null,
        ]);

        $this->dispatchSend($event);

        session()->flash('success', 'Event re-queued for sending.');
    }

    public function resendAllFailed(): void
    {
        $failed = FbCapiEvent::failed()->get(['id', 'platform']);

        if ($failed->isEmpty()) {
            session()->flash('error', 'No failed events to resend.');
            return;
        }

        FbCapiEvent::whereIn('id', $failed->pluck('id'))->update([
            'status'        => 'pending',
            'error_message' => null,
        ]);

        foreach ($failed as $event) {
            $this->dispatchSend($event);
        }

        session()->flash('success', "{$failed->count()} failed events re-queued.");
    }

    public function resendSelected(): void
    {
        if (empty($this->selectedEvents)) {
            session()->flash('error', 'Select at least one event first.');
            return;
        }

        $events = FbCapiEvent::whereIn('id', $this->selectedEvents)->get(['id', 'platform']);

        FbCapiEvent::whereIn('id', $events->pluck('id'))->update([
            'status'        => 'pending',
            'error_message' => null,
        ]);

        foreach ($events as $event) {
            $this->dispatchSend($event);
        }

        $count = count($this->selectedEvents);
        $this->selectedEvents = [];
        $this->selectAll      = false;

        session()->flash('success', "{$count} events re-queued.");
    }

    // ---------------------------------------------------------------
    // View modal
    // ---------------------------------------------------------------

    public function viewEvent(int $id): void
    {
        $this->viewingEvent = $id;
    }

    public function closeEvent(): void
    {
        $this->viewingEvent = null;
    }

    // ---------------------------------------------------------------
    // Render
    // ---------------------------------------------------------------

    public function render()
    {
        $events = $this->baseQuery()->with('order')->paginate($this->perPage);

        $selectedEvent = $this->viewingEvent
            ? FbCapiEvent::with('order')->find($this->viewingEvent)
            : null;

        return view('livewire.admin.fb-capi-events', [
            'events'        => $events,
            'selectedEvent' => $selectedEvent,
            'stats' => [
                'total'   => FbCapiEvent::count(),
                'sent'    => FbCapiEvent::where('status', 'sent')->count(),
                'pending' => FbCapiEvent::where('status', 'pending')->count(),
                'failed'  => FbCapiEvent::where('status', 'failed')->count(),
                'today'   => FbCapiEvent::whereDate('created_at', today())->count(),
            ],
            'eventNames' => FbCapiEvent::select('event_name')->distinct()->pluck('event_name'),
        ]);
    }
}
