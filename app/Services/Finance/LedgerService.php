<?php

namespace App\Services\Finance;

use App\Models\Finance\FinanceSetting;
use App\Models\Finance\FinancialAccount;
use App\Models\Finance\LedgerEntry;
use DomainException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class LedgerService
{
    public function __construct(protected PeriodService $periods)
    {
    }

    /**
     * Post one immutable ledger entry.
     *
     * Required : entry_type, direction (in|out), amount (> 0)
     * Optional : entry_date, financial_account_id, expense_category_id, expense_type,
     *            product_id, reference_type, reference_id, source_key, description,
     *            meta, pl_class (only for 'variable' types such as adjustment)
     *
     * If source_key is given the call is idempotent: posting the same key twice
     * returns the original entry.
     */
    public function post(array $data): LedgerEntry
    {
        $type       = (string) ($data['entry_type'] ?? '');
        $definition = config("finance.entry_types.{$type}");

        if (! $definition) {
            throw new InvalidArgumentException("Unknown ledger entry type [{$type}].");
        }

        $direction = $data['direction'] ?? null;
        if (! in_array($direction, [LedgerEntry::IN, LedgerEntry::OUT], true)) {
            throw new InvalidArgumentException('Direction must be "in" or "out".');
        }

        $amount = round((float) ($data['amount'] ?? 0), 2);
        if ($amount <= 0) {
            throw new InvalidArgumentException('Amount must be greater than zero.');
        }

        $accountId = $data['financial_account_id'] ?? null;
        if (($definition['requires_account'] ?? false) && ! $accountId) {
            throw new InvalidArgumentException("A financial account is required for {$definition['label']} entries.");
        }

        $plClass = $definition['pl_class'];
        if ($plClass === 'variable') {
            $plClass = $data['pl_class'] ?? null;
            if (! in_array($plClass, config('finance.pl_classes'), true)) {
                throw new InvalidArgumentException('This entry type needs a valid P&L class.');
            }
        }

        if (! empty($data['expense_type']) && ! array_key_exists($data['expense_type'], config('finance.expense_types'))) {
            throw new InvalidArgumentException('Invalid expense type.');
        }

        $date        = Carbon::parse($data['entry_date'] ?? now())->startOfDay();
        $sourceKey   = $data['source_key'] ?? null;
        $isReversal  = ! empty($data['reverses_entry_id']);

        try {
            return DB::transaction(function () use ($data, $type, $direction, $amount, $accountId, $plClass, $date, $sourceKey, $isReversal) {
                if ($sourceKey && ($existing = LedgerEntry::where('source_key', $sourceKey)->first())) {
                    return $existing;
                }

                $account = null;
                if ($accountId) {
                    $account = FinancialAccount::findOrFail($accountId);

                    if (! $account->is_active && ! $isReversal) {
                        throw new DomainException("Account \"{$account->name}\" is archived.");
                    }
                }

                $period = $this->periods->resolveForPosting($date);

                if (
                    $account
                    && $direction === LedgerEntry::OUT
                    && ! $isReversal
                    && ! FinanceSetting::get('allow_negative_balance', true)
                    && ($this->accountBalance($account->id) - $amount) < -0.004
                ) {
                    throw new DomainException("Insufficient balance in \"{$account->name}\".");
                }

                return LedgerEntry::create([
                    'entry_date'           => $date->toDateString(),
                    'financial_period_id'  => $period->id,
                    'entry_type'           => $type,
                    'pl_class'             => $plClass,
                    'direction'            => $direction,
                    'amount'               => $amount,
                    'financial_account_id' => $account?->id,
                    'expense_category_id'  => $data['expense_category_id'] ?? null,
                    'expense_type'         => $data['expense_type'] ?? null,
                    'product_id'           => $data['product_id'] ?? null,
                    'reference_type'       => $data['reference_type'] ?? null,
                    'reference_id'         => $data['reference_id'] ?? null,
                    'source_key'           => $sourceKey,
                    'reverses_entry_id'    => $data['reverses_entry_id'] ?? null,
                    'description'          => $data['description'] ?? null,
                    'meta'                 => $data['meta'] ?? null,
                    'created_by'           => $data['created_by'] ?? auth()->id(),
                ]);
            });
        } catch (UniqueConstraintViolationException $e) {
            // Concurrent request already posted the same source_key.
            if ($sourceKey && ($existing = LedgerEntry::where('source_key', $sourceKey)->first())) {
                return $existing;
            }

            throw $e;
        }
    }

    /**
     * Cancel an entry by posting its mirror image in an open period.
     */
    public function reverse(LedgerEntry $entry, string $reason, Carbon|string|null $date = null): LedgerEntry
    {
        $reason = trim($reason);

        if ($reason === '') {
            throw new DomainException('A reason is required to reverse a ledger entry.');
        }

        if ($entry->isReversal()) {
            throw new DomainException('A reversal cannot itself be reversed. Post a new entry instead.');
        }

        if ($entry->reversedBy()->exists()) {
            throw new DomainException('This entry has already been reversed.');
        }

        $reversal = $this->post([
            'entry_type'           => $entry->entry_type,
            'pl_class'             => $entry->pl_class,
            'direction'            => $entry->direction === LedgerEntry::IN ? LedgerEntry::OUT : LedgerEntry::IN,
            'amount'               => $entry->amount,
            'entry_date'           => $date ?? now(),
            'financial_account_id' => $entry->financial_account_id,
            'expense_category_id'  => $entry->expense_category_id,
            'expense_type'         => $entry->expense_type,
            'product_id'           => $entry->product_id,
            'reference_type'       => $entry->reference_type,
            'reference_id'         => $entry->reference_id,
            'reverses_entry_id'    => $entry->id,
            'source_key'           => "reversal:{$entry->id}",
            'description'          => "Reversal of #{$entry->id}: {$reason}",
            'meta'                 => ['reason' => $reason],
        ]);

        activity('finance')
            ->performedOn($entry)
            ->causedBy(auth()->user())
            ->withProperties(['reason' => $reason, 'reversal_id' => $reversal->id])
            ->log('ledger_entry_reversed');

        return $reversal;
    }

    public function accountBalance(int $accountId): float
    {
        return (float) ($this->accountBalances()[$accountId] ?? 0.0);
    }

    /** [account_id => balance] calculated from the ledger. */
    public function accountBalances(): Collection
    {
        return LedgerEntry::query()
            ->whereNotNull('financial_account_id')
            ->selectRaw("financial_account_id, SUM(CASE WHEN direction = 'in' THEN amount ELSE -amount END) AS balance")
            ->groupBy('financial_account_id')
            ->pluck('balance', 'financial_account_id')
            ->map(fn ($value) => round((float) $value, 2));
    }
}
