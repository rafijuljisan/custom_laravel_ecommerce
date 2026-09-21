<?php

namespace App\Services\Finance;

use App\Models\Finance\FinancialAccount;
use App\Models\Finance\LedgerEntry;
use DomainException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class AccountService
{
    public function __construct(protected LedgerService $ledger)
    {
    }

    /**
     * Create an account. A non-zero opening balance is posted to the ledger
     * (positive = money in, negative = overdrawn/owed). If the ledger refuses
     * the entry (e.g. closed period) the account is not created.
     */
    public function create(array $data): FinancialAccount
    {
        return DB::transaction(function () use ($data) {
            $balance = round((float) ($data['opening_balance'] ?? 0), 2);
            $date    = Carbon::parse($data['opening_balance_date'] ?? now())->startOfDay();

            $account = FinancialAccount::create([
                'name'                 => trim($data['name']),
                'type'                 => $data['type'],
                'account_number'       => $data['account_number'] ?? null,
                'currency'             => config('finance.currency.code'),
                'opening_balance'      => $balance,
                'opening_balance_date' => $balance != 0.0 ? $date->toDateString() : null,
                'notes'                => $data['notes'] ?? null,
                'sort_order'           => (int) ($data['sort_order'] ?? 0),
                'is_active'            => true,
            ]);

            if ($balance != 0.0) {
                $this->ledger->post([
                    'entry_type'           => 'opening_balance',
                    'direction'            => $balance > 0 ? LedgerEntry::IN : LedgerEntry::OUT,
                    'amount'               => abs($balance),
                    'entry_date'           => $date,
                    'financial_account_id' => $account->id,
                    'reference_type'       => 'financial_account',
                    'reference_id'         => $account->id,
                    'source_key'           => "opening_balance:{$account->id}",
                    'description'          => 'Opening balance',
                ]);
            }

            return $account;
        });
    }

    /** Descriptive fields only. Money is changed through the ledger, never here. */
    public function update(FinancialAccount $account, array $data): FinancialAccount
    {
        $account->update([
            'name'           => trim($data['name']),
            'type'           => $data['type'],
            'account_number' => $data['account_number'] ?? null,
            'notes'          => $data['notes'] ?? null,
            'sort_order'     => (int) ($data['sort_order'] ?? 0),
        ]);

        return $account;
    }

    public function archive(FinancialAccount $account): FinancialAccount
    {
        $balance = $this->ledger->accountBalance($account->id);

        if (abs($balance) >= 0.005) {
            throw new DomainException(
                'This account still has a balance of ' . number_format($balance, 2) . '. Transfer it out before archiving.'
            );
        }

        $account->update(['is_active' => false]);

        return $account;
    }

    public function restore(FinancialAccount $account): FinancialAccount
    {
        $account->update(['is_active' => true]);

        return $account;
    }
}
