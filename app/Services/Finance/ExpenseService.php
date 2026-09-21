<?php

namespace App\Services\Finance;

use App\Models\Finance\Expense;
use App\Models\Finance\FinanceSetting;
use App\Models\Finance\LedgerEntry;
use App\Models\User;
use DomainException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ExpenseService
{
    public function __construct(protected LedgerService $ledger)
    {
    }

    /** Expenses at or above the threshold need approval (0 = all of them). */
    public function requiresApproval(float $amount): bool
    {
        return $amount >= (float) FinanceSetting::get('expense_approval_threshold', 5000);
    }

    /**
     * Create an expense. It is posted to the ledger immediately when no approval
     * is needed; otherwise it waits as "pending". If posting fails (for example
     * the period is closed) nothing is saved.
     */
    public function create(array $data, ?User $by = null, ?string $attachmentPath = null, ?string $attachmentName = null): Expense
    {
        return DB::transaction(function () use ($data, $by, $attachmentPath, $attachmentName) {
            $expense = Expense::create($this->payload($data) + [
                'attachment_path' => $attachmentPath,
                'attachment_name' => $attachmentName,
                'status'          => Expense::STATUS_PENDING,
                'created_by'      => $by?->id,
            ]);

            if ($note = $this->autoApprovalNote($expense, $by)) {
                $this->postAndMarkPaid($expense, $by, $note);
            }

            return $expense->refresh();
        });
    }

    /** Only pending expenses can be edited. */
    public function update(Expense $expense, array $data, ?string $newPath = null, ?string $newName = null, bool $removeAttachment = false): Expense
    {
        $toDelete = null;

        $expense = DB::transaction(function () use ($expense, $data, $newPath, $newName, $removeAttachment, &$toDelete) {
            $expense = Expense::whereKey($expense->id)->lockForUpdate()->firstOrFail();

            if (! $expense->isPending()) {
                throw new DomainException('Only pending expenses can be edited. Void a paid expense and enter a new one.');
            }

            $payload = $this->payload($data);

            if ($newPath) {
                $toDelete = $expense->attachment_path;
                $payload['attachment_path'] = $newPath;
                $payload['attachment_name'] = $newName;
            } elseif ($removeAttachment && $expense->attachment_path) {
                $toDelete = $expense->attachment_path;
                $payload['attachment_path'] = null;
                $payload['attachment_name'] = null;
            }

            $expense->update($payload);

            return $expense;
        });

        if ($toDelete) {
            Storage::disk(config('finance.attachments.disk'))->delete($toDelete);
        }

        return $expense;
    }

    public function approve(Expense $expense, User $by): Expense
    {
        return DB::transaction(function () use ($expense, $by) {
            $expense = Expense::whereKey($expense->id)->lockForUpdate()->firstOrFail();

            if (! $expense->isPending()) {
                throw new DomainException('This expense is no longer pending.');
            }

            if (
                $expense->created_by
                && (int) $expense->created_by === (int) $by->id
                && ! FinanceSetting::get('allow_self_approval', false)
            ) {
                throw new DomainException('You cannot approve an expense you created. Ask another approver.');
            }

            return $this->postAndMarkPaid($expense, $by, 'Approved.');
        });
    }

    public function reject(Expense $expense, User $by, string $reason): Expense
    {
        $reason = trim($reason);

        if ($reason === '') {
            throw new DomainException('A reason is required to reject an expense.');
        }

        return DB::transaction(function () use ($expense, $by, $reason) {
            $expense = Expense::whereKey($expense->id)->lockForUpdate()->firstOrFail();

            if (! $expense->isPending()) {
                throw new DomainException('This expense is no longer pending.');
            }

            $expense->update([
                'status'        => Expense::STATUS_REJECTED,
                'decided_by'    => $by->id,
                'decided_at'    => now(),
                'decision_note' => $reason,
            ]);

            return $expense;
        });
    }

    public function cancel(Expense $expense, User $by): Expense
    {
        return DB::transaction(function () use ($expense, $by) {
            $expense = Expense::whereKey($expense->id)->lockForUpdate()->firstOrFail();

            if (! $expense->isPending()) {
                throw new DomainException('Only pending expenses can be cancelled.');
            }

            $expense->update([
                'status'        => Expense::STATUS_CANCELLED,
                'decided_by'    => $by->id,
                'decided_at'    => now(),
                'decision_note' => 'Cancelled.',
            ]);

            return $expense;
        });
    }

    /** Cancel a paid expense by reversing its ledger entry. */
    public function void(Expense $expense, User $by, string $reason): Expense
    {
        $reason = trim($reason);

        if ($reason === '') {
            throw new DomainException('A reason is required to void an expense.');
        }

        return DB::transaction(function () use ($expense, $by, $reason) {
            $expense = Expense::whereKey($expense->id)->lockForUpdate()->firstOrFail();

            if (! $expense->isPaid() || ! $expense->ledger_entry_id) {
                throw new DomainException('Only paid expenses can be voided.');
            }

            $this->ledger->reverse(LedgerEntry::findOrFail($expense->ledger_entry_id), $reason);

            $expense->update([
                'status'      => Expense::STATUS_VOIDED,
                'voided_by'   => $by->id,
                'voided_at'   => now(),
                'void_reason' => $reason,
            ]);

            return $expense;
        });
    }

    // ── Internals ─────────────────────────────────────────────

    protected function autoApprovalNote(Expense $expense, ?User $by): ?string
    {
        if (! $this->requiresApproval((float) $expense->amount)) {
            return 'Auto-approved: below the approval threshold.';
        }

        if ($by && FinanceSetting::get('allow_self_approval', false) && $by->can('finance_expenses.approve')) {
            return 'Approved by creator (self-approval is enabled).';
        }

        return null;
    }

    protected function postAndMarkPaid(Expense $expense, ?User $by, string $note): Expense
    {
        $expense->loadMissing('category');

        $entry = $this->ledger->post([
            'entry_type'           => 'expense',
            'direction'            => LedgerEntry::OUT,
            'amount'               => $expense->amount,
            'entry_date'           => $expense->expense_date,
            'financial_account_id' => $expense->financial_account_id,
            'expense_category_id'  => $expense->expense_category_id,
            'expense_type'         => $expense->expense_type,
            'product_id'           => $expense->product_id,
            'reference_type'       => 'expense',
            'reference_id'         => $expense->id,
            'source_key'           => "expense:{$expense->id}",
            'description'          => "Expense #{$expense->id}: " . ($expense->description ?: $expense->category?->name),
            'meta'                 => array_filter([
                'vendor_id'    => $expense->vendor_id,
                'reference_no' => $expense->reference_no,
            ]),
            'created_by'           => $by?->id,
        ]);

        $expense->update([
            'status'          => Expense::STATUS_PAID,
            'ledger_entry_id' => $entry->id,
            'decided_by'      => $by?->id,
            'decided_at'      => now(),
            'decision_note'   => $note,
        ]);

        return $expense;
    }

    protected function payload(array $data): array
    {
        return [
            'expense_date'         => $data['expense_date'],
            'amount'               => round((float) $data['amount'], 2),
            'expense_category_id'  => (int) $data['expense_category_id'],
            'expense_type'         => $data['expense_type'],
            'financial_account_id' => (int) $data['financial_account_id'],
            'product_id'           => ! empty($data['product_id']) ? (int) $data['product_id'] : null,
            'vendor_id'            => ! empty($data['vendor_id']) ? (int) $data['vendor_id'] : null,
            'reference_no'         => $data['reference_no'] ?? null,
            'description'          => $data['description'] ?? null,
        ];
    }
}
