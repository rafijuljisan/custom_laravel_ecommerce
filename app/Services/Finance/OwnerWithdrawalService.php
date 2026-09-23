<?php

namespace App\Services\Finance;

use App\Models\Finance\LedgerEntry;
use App\Models\Finance\OwnerWithdrawal;
use App\Models\User;
use DomainException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class OwnerWithdrawalService
{
    public function __construct(protected LedgerService $ledger)
    {
    }

    /**
     * Cash actually leaving an account for an owner. Tracked entirely independently
     * of ProfitDistribution — this never reduces or reconciles against distributed
     * amounts; the two are separate figures by design.
     */
    public function create(array $data, ?User $by = null): OwnerWithdrawal
    {
        $amount = round((float) ($data['amount'] ?? 0), 2);

        if ($amount <= 0) {
            throw new DomainException('The amount must be greater than zero.');
        }

        return DB::transaction(function () use ($data, $amount, $by) {
            $withdrawal = OwnerWithdrawal::create([
                'business_owner_id'    => (int) $data['business_owner_id'],
                'withdrawal_date'      => $data['withdrawal_date'],
                'amount'               => $amount,
                'financial_account_id' => (int) $data['financial_account_id'],
                'reference'            => $data['reference'] ?? null,
                'notes'                => $data['notes'] ?? null,
                'status'               => OwnerWithdrawal::STATUS_POSTED,
                'created_by'           => $by?->id,
            ]);

            $entry = $this->ledger->post([
                'entry_type'           => 'capital_out',
                'direction'            => LedgerEntry::OUT,
                'amount'               => $amount,
                'entry_date'           => $withdrawal->withdrawal_date,
                'financial_account_id' => $withdrawal->financial_account_id,
                'reference_type'       => 'owner_withdrawal',
                'reference_id'         => $withdrawal->id,
                'source_key'           => "owner_withdrawal:{$withdrawal->id}",
                'description'          => 'Owner withdrawal',
                'created_by'           => $by?->id,
            ]);

            $withdrawal->update(['ledger_entry_id' => $entry->id]);

            return $withdrawal;
        });
    }

    public function reverse(OwnerWithdrawal $withdrawal, string $reason, $date = null, ?User $by = null): OwnerWithdrawal
    {
        $reason = trim($reason);

        if ($reason === '') {
            throw new DomainException('A reason is required to reverse a withdrawal.');
        }

        return DB::transaction(function () use ($withdrawal, $reason, $date, $by) {
            $withdrawal = OwnerWithdrawal::whereKey($withdrawal->id)->lockForUpdate()->firstOrFail();

            if (! $withdrawal->isPosted()) {
                throw new DomainException('This withdrawal has already been reversed.');
            }

            $date = Carbon::parse($date ?? now())->startOfDay();

            if ($date->lt($withdrawal->withdrawal_date)) {
                throw new DomainException('The reversal cannot be dated before the withdrawal.');
            }

            $this->ledger->reverse(LedgerEntry::findOrFail($withdrawal->ledger_entry_id), $reason, $date);

            $withdrawal->update([
                'status'         => OwnerWithdrawal::STATUS_REVERSED,
                'reversed_by'    => $by?->id,
                'reversed_at'    => now(),
                'reverse_reason' => $reason,
            ]);

            return $withdrawal;
        });
    }
}
