<?php

namespace App\Livewire\Concerns;

use App\Models\Order;
use Livewire\Attributes\Locked;

/** Courier note box shown above the Book button. */
trait HandlesCourierNote
{
    public string $courierNoteDraft = '';

    #[Locked]
    public string $courierNoteOriginal = '';

    #[Locked]
    public ?int $courierNoteOrderId = null;

    protected function loadCourierNote(Order $order): void
    {
        $this->courierNoteOrderId  = $order->id;
        $this->courierNoteDraft    = (string) $order->notes;
        $this->courierNoteOriginal = (string) $order->notes;
        $this->resetValidation('courierNoteDraft');
    }

    public function saveCourierNote(): void
    {
        abort_unless(auth()->user()->can('orders.edit'), 403);

        if (! $this->courierNoteOrderId) {
            return;
        }

        $order = Order::findOrFail($this->courierNoteOrderId);

        if ($order->courier) {
            session()->flash('error', 'This parcel is already booked, so the courier will not receive a new note.');
            return;
        }

        $this->persistCourierNote($order);

        session()->flash('success', 'Courier note saved.');
    }

    /** Saves only if staff changed the text, so a stale box never overwrites a newer note. */
    protected function persistCourierNote(Order $order): void
    {
        if ($this->courierNoteOrderId !== $order->id || $this->courierNoteDraft === $this->courierNoteOriginal) {
            return;
        }

        abort_unless(auth()->user()->can('orders.edit'), 403);

        $this->validate(
            ['courierNoteDraft' => 'nullable|string|max:' . Order::COURIER_NOTE_MAX],
            [],
            ['courierNoteDraft' => 'courier note']
        );

        $note = trim($this->courierNoteDraft);

        $order->update(['notes' => $note !== '' ? $note : null]);

        $this->loadCourierNote($order);
    }
}
