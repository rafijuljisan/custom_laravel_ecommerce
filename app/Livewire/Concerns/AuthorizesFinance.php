<?php

namespace App\Livewire\Concerns;

trait AuthorizesFinance
{
    /** Livewire actions are directly callable, so authorize inside every one. */
    protected function authorizeFinance(string $permission): void
    {
        abort_unless(
            auth()->check() && auth()->user()->can($permission),
            403,
            'You do not have permission to do this.'
        );
    }
}
