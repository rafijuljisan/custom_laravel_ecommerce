<?php

namespace App\Services\Finance;

use App\Models\Finance\InvestorWithdrawal;
use App\Models\Finance\LedgerEntry;
use App\Models\User;
use DomainException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/** Mirrors OwnerWithdrawalService: tracked entirely independently of distributed profit shares. */
class InvestorWithdrawalService
{
    public function __construct(protected LedgerService $ledger)
    {
    }

    public function create(array $data, ?User $by = null): InvestorWithdrawal
    {
        $amount = round((float) ($data['amount'] ?? 0), 2);

        if ($amount <= 0) {
            throw new DomainException('The amount must be greater than zero.');
        }

        return DB::transaction(function () use ($data, $amount, $by) {
            $withdrawal = InvestorWithdrawal::create([
                'investor_id'          => (int) $data['investor_id'],
                'withdrawal_date'      => $data['withdrawal_date'],
                'amount'               => $amount,
                'financial_account_id' => (int) $data['financial_account_id'],
                'reference'            => $data['reference'] ?? null,
                'notes'                => $data['notes'] ?? null,
                'status'               => InvestorWithdrawal::STATUS_POSTED,
                'created_by'           => $by?->id,
            ]);

            $entry = $this->ledger->post([
                'entry_type'           => 'capital_out',
                'direction'            => LedgerEntry::OUT,
                'amount'               => $amount,
                'entry_date'           => $withdrawal->withdrawal_date,
                'financial_account_id' => $withdrawal->financial_account_id,
                'reference_type'       => 'investor_withdrawal',
                'reference_id'         => $withdrawal->id,
                'source_key'           => "investor_withdrawal:{$withdrawal->id}",
                'description'          => 'Investor withdrawal',
                'created_by'           => $by?->id,
            ]);

            $withdrawal->update(['ledger_entry_id' => $entry->id]);

            return $withdrawal;
        });
    }

    public function reverse(InvestorWithdrawal $withdrawal, string $reason, $date = null, ?User $by = null): InvestorWithdrawal
    {
        $reason = trim($reason);

        if ($reason === '') {
            throw new DomainException('A reason is required to reverse a withdrawal.');
        }

        return DB::transaction(function () use ($withdrawal, $reason, $date, $by) {
            $withdrawal = InvestorWithdrawal::whereKey($withdrawal->id)->lockForUpdate()->firstOrFail();

            if (! $withdrawal->isPosted()) {
                throw new DomainException('This withdrawal has already been reversed.');
            }

            $date = Carbon::parse($date ?? now())->startOfDay();

            if ($date->lt($withdrawal->withdrawal_date)) {
                throw new DomainException('The reversal cannot be dated before the withdrawal.');
            }

            $this->ledger->reverse(LedgerEntry::findOrFail($withdrawal->ledger_entry_id), $reason, $date);

            $withdrawal->update(['status' => InvestorWithdrawal::STATUS_REVERSED, 'reversed_by' => $by?->id, 'reversed_at' => now(), 'reverse_reason' => $reason]);

            return $withdrawal;
        });
    }
}
