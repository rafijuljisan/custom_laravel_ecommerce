<?php

namespace App\Livewire\Admin;

use App\Models\CourierBookingItem;
use App\Services\PathaoBulkBooking;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

class PathaoBulkProgress extends Component
{
    #[Locked]
    public ?string $batchId = null;

    #[Locked]
    public bool $running = false;

    public function mount(): void
    {
        $latest = CourierBookingItem::where('user_id', auth()->id())
            ->where('created_at', '>', now()->subDay())
            ->latest('id')
            ->value('batch_id');

        if ($latest && $latest !== session('pathao_batch_dismissed')) {
            $this->start($latest);
        }
    }

    #[On('pathao-batch-started')]
    public function start(string $batchId): void
    {
        $this->batchId = $batchId;
        $this->running = $this->items()->whereIn('status', CourierBookingItem::ACTIVE)->exists();
    }

    public function retryFailed(): void
    {
        abort_unless(auth()->user()->can('orders.edit'), 403);

        $failed = $this->items()->where('status', CourierBookingItem::FAILED)->get();

        if ($failed->isEmpty()) {
            return;
        }

        try {
            $this->start(app(PathaoBulkBooking::class)->queue(
                $failed->pluck('order_id')->all(),
                $failed->first()->options ?? [],
                auth()->id()
            ));
        } catch (\DomainException $e) {
            session()->flash('error', $e->getMessage());
        }
    }

    public function dismiss(): void
    {
        session(['pathao_batch_dismissed' => $this->batchId]);
        $this->reset(['batchId', 'running']);
    }

    private function items()
    {
        return CourierBookingItem::where('batch_id', $this->batchId)
            ->where('user_id', auth()->id());
    }

    public function render()
    {
        $items   = $this->batchId ? $this->items()->orderBy('id')->get() : collect();
        $pending = $items->whereIn('status', CourierBookingItem::ACTIVE);

        if ($this->running && $pending->isEmpty()) {
            $this->running = false;
            $this->dispatch('pathao-batch-finished');
        }

        return view('livewire.admin.pathao-bulk-progress', [
            'items'   => $items,
            'done'    => $items->count() - $pending->count(),
            'booked'  => $items->where('status', CourierBookingItem::BOOKED)->count(),
            'problem' => $items->whereIn('status', [CourierBookingItem::FAILED, CourierBookingItem::SKIPPED]),
            'failed'  => $items->where('status', CourierBookingItem::FAILED)->count(),
            'stalled' => $pending->isNotEmpty() && $items->max('updated_at')->lt(now()->subMinutes(3)),
        ]);
    }
}
