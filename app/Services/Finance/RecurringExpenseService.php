<?php

namespace App\Services\Finance;

use App\Models\Finance\Expense;
use App\Models\Finance\RecurringExpense;
use Carbon\CarbonInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class RecurringExpenseService
{
    /** Safety cap so one run can never generate an unbounded backlog. */
    protected const MAX_CATCH_UP = 24;

    /**
     * Create PENDING expenses for every due occurrence. Never posts to the ledger:
     * an approver confirms each one. Safe to run repeatedly (duplicates are blocked
     * by a unique key on template + due date).
     */
    public function generateDue(?CarbonInterface $asOf = null): int
    {
        $asOf = Carbon::parse($asOf ?? Carbon::today())->startOfDay();
        $created = 0;

        RecurringExpense::query()
            ->where('is_active', true)
            ->whereNotNull('next_due_date')
            ->whereDate('next_due_date', '<=', $asOf->toDateString())
            ->pluck('id')
            ->each(function ($id) use ($asOf, &$created) {
                $created += $this->generateForTemplate((int) $id, $asOf);
            });

        return $created;
    }

    protected function generateForTemplate(int $id, Carbon $asOf): int
    {
        return DB::transaction(function () use ($id, $asOf) {
            $template = RecurringExpense::whereKey($id)->lockForUpdate()->first();

            if (! $template || ! $template->is_active) {
                return 0;
            }

            $count = 0;

            while (
                $template->next_due_date
                && Carbon::parse($template->next_due_date)->lte($asOf)
                && $count < self::MAX_CATCH_UP
            ) {
                $due = Carbon::parse($template->next_due_date)->toDateString();

                Expense::firstOrCreate(
                    [
                        'recurring_expense_id' => $template->id,
                        'recurring_due_date'   => $due,
                    ],
                    [
                        'expense_date'         => $due,
                        'amount'               => $template->amount,
                        'expense_category_id'  => $template->expense_category_id,
                        'expense_type'         => $template->expense_type,
                        'financial_account_id' => $template->financial_account_id,
                        'product_id'           => $template->product_id,
                        'vendor_id'            => $template->vendor_id,
                        'description'          => $template->description ?: $template->name,
                        'status'               => Expense::STATUS_PENDING,
                        'created_by'           => null,
                    ]
                );

                $template->occurrences_generated++;
                $template->next_due_date = $template->computeNextDueDate();
                $count++;
            }

            $template->last_generated_at = now();
            $template->save();

            return $count;
        });
    }

    /**
     * Resume a paused template. Occurrences missed while paused are skipped
     * (not generated), so pausing never creates a surprise backlog.
     */
    public function resume(RecurringExpense $template): RecurringExpense
    {
        return DB::transaction(function () use ($template) {
            $template = RecurringExpense::whereKey($template->id)->lockForUpdate()->firstOrFail();
            $today    = Carbon::today();
            $guard    = 0;

            while (
                $template->next_due_date
                && Carbon::parse($template->next_due_date)->lt($today)
                && $guard++ < 2000
            ) {
                $template->occurrences_generated++;
                $template->next_due_date = $template->computeNextDueDate();
            }

            $template->is_active = true;
            $template->save();

            return $template;
        });
    }
}
