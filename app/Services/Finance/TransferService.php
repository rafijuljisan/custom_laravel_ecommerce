<?php

namespace App\Services\Finance;

use App\Models\Finance\ExpenseCategory;
use App\Models\Finance\FinanceTransfer;
use App\Models\Finance\FinancialAccount;
use App\Models\Finance\LedgerEntry;
use App\Models\User;
use DomainException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class TransferService
{
    public function __construct(protected LedgerService $ledger)
    {
    }

    /**
     * Move money between two accounts. A transfer is not an expense or revenue.
     * An optional fee (e.g. cash-out charge) is booked as a separate expense
     * paid from the source account.
     */
    public function create(array $data, ?User $by = null): FinanceTransfer
    {
        $amount = round((float) $data['amount'], 2);
        $fee    = round((float) ($data['fee'] ?? 0), 2);

        if ($amount <= 0) {
            throw new DomainException('The transfer amount must be greater than zero.');
        }

        if ($fee < 0) {
            throw new DomainException('The fee cannot be negative.');
        }

        if ((int) $data['from_account_id'] === (int) $data['to_account_id']) {
            throw new DomainException('Choose two different accounts.');
        }

        return DB::transaction(function () use ($data, $by, $amount, $fee) {
            $from = FinancialAccount::findOrFail($data['from_account_id']);
            $to   = FinancialAccount::findOrFail($data['to_account_id']);

            foreach ([$from, $to] as $account) {
                if (! $account->is_active) {
                    throw new DomainException("Account \"{$account->name}\" is archived.");
                }
            }

            $transfer = FinanceTransfer::create([
                'transfer_date'   => $data['transfer_date'],
                'from_account_id' => $from->id,
                'to_account_id'   => $to->id,
                'amount'          => $amount,
                'fee'             => $fee,
                'reference'       => $data['reference'] ?? null,
                'notes'           => $data['notes'] ?? null,
                'status'          => FinanceTransfer::STATUS_COMPLETED,
                'created_by'      => $by?->id,
            ]);

            $base = [
                'entry_date'     => $transfer->transfer_date,
                'reference_type' => 'finance_transfer',
                'reference_id'   => $transfer->id,
                'created_by'     => $by?->id,
            ];

            $ref = $transfer->reference ? " (ref {$transfer->reference})" : '';

            $this->ledger->post($base + [
                'entry_type'           => 'transfer',
                'direction'            => LedgerEntry::OUT,
                'amount'               => $amount,
                'financial_account_id' => $from->id,
                'source_key'           => "transfer:{$transfer->id}:out",
                'description'          => "Transfer to {$to->name}{$ref}",
            ]);

            $this->ledger->post($base + [
                'entry_type'           => 'transfer',
                'direction'            => LedgerEntry::IN,
                'amount'               => $amount,
                'financial_account_id' => $to->id,
                'source_key'           => "transfer:{$transfer->id}:in",
                'description'          => "Transfer from {$from->name}{$ref}",
            ]);

            if ($fee > 0) {
                $category = ExpenseCategory::where('slug', config('finance.transfer_fee_category_slug'))->first();

                $this->ledger->post($base + [
                    'entry_type'           => 'expense',
                    'direction'            => LedgerEntry::OUT,
                    'amount'               => $fee,
                    'financial_account_id' => $from->id,
                    'expense_category_id'  => $category?->id,
                    'expense_type'         => 'indirect',
                    'source_key'           => "transfer:{$transfer->id}:fee",
                    'description'          => "Transfer fee ({$from->name} → {$to->name})",
                ]);
            }

            return $transfer;
        });
    }

    /**
     * Undo a transfer by reversing all its ledger entries (including the fee,
     * since the whole transfer is treated as recorded in error).
     */
    public function reverse(FinanceTransfer $transfer, string $reason, Carbon|string|null $date = null, ?User $by = null): FinanceTransfer
    {
        $reason = trim($reason);

        if ($reason === '') {
            throw new DomainException('A reason is required to reverse a transfer.');
        }

        return DB::transaction(function () use ($transfer, $reason, $date, $by) {
            $transfer = FinanceTransfer::whereKey($transfer->id)->lockForUpdate()->firstOrFail();

            if (! $transfer->isCompleted()) {
                throw new DomainException('This transfer has already been reversed.');
            }

            $date = Carbon::parse($date ?? now())->startOfDay();

            if ($date->lt($transfer->transfer_date)) {
                throw new DomainException('The reversal cannot be dated before the transfer.');
            }

            $entries = LedgerEntry::query()
                ->where('reference_type', 'finance_transfer')
                ->where('reference_id', $transfer->id)
                ->whereNull('reverses_entry_id')
                ->get();

            foreach ($entries as $entry) {
                $this->ledger->reverse($entry, $reason, $date);
            }

            $transfer->update([
                'status'         => FinanceTransfer::STATUS_REVERSED,
                'reversed_by'    => $by?->id ?? auth()->id(),
                'reversed_at'    => now(),
                'reverse_reason' => $reason,
            ]);

            return $transfer;
        });
    }
}
