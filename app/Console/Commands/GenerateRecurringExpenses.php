<?php

namespace App\Console\Commands;

use App\Services\Finance\RecurringExpenseService;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;

class GenerateRecurringExpenses extends Command
{
    protected $signature   = 'finance:generate-recurring {--date= : Generate as of this date (Y-m-d). Defaults to today}';
    protected $description = 'Create pending expenses for recurring templates that are due (they still need approval).';

    public function handle(RecurringExpenseService $service): int
    {
        $asOf  = $this->option('date') ? Carbon::parse($this->option('date')) : Carbon::today();
        $count = $service->generateDue($asOf);

        $this->info("Generated {$count} pending expense(s).");

        return self::SUCCESS;
    }
}
