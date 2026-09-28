<?php

namespace App\Livewire\Concerns;

trait WithPerPage
{
    // Untyped on purpose: <select> sends strings, and this works on Livewire 2 and 3.
    public $perPage = 15;

    public function perPageOptions(): array
    {
        return [10, 15, 20, 25, 50, 100];
    }

    public function updatedPerPage($value): void
    {
        $value = (int) $value;

        $this->perPage = in_array($value, $this->perPageOptions(), true) ? $value : 15;

        $this->resetPage();
    }
}
