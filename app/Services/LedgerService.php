<?php

namespace App\Services;

use App\Models\ChartOfAccount;
use App\Models\Ledger;

class LedgerService
{
    /**
     * Post a simple double entry (one debit account, one credit account) for a source transaction.
     */
    public function post(
        string $sourceType,
        int $sourceId,
        string $referenceNo,
        string $transactionDate,
        int $debitAccountId,
        int $creditAccountId,
        float $amount,
        ?string $description = null,
        ?int $branchId = null,
        ?int $createdBy = null,
    ): void {
        Ledger::create([
            'transaction_date' => $transactionDate,
            'reference_no' => $referenceNo,
            'source_type' => $sourceType,
            'source_id' => $sourceId,
            'chart_account_id' => $debitAccountId,
            'debit' => $amount,
            'credit' => 0,
            'description' => $description,
            'branch_id' => $branchId,
            'created_by' => $createdBy,
        ]);

        Ledger::create([
            'transaction_date' => $transactionDate,
            'reference_no' => $referenceNo,
            'source_type' => $sourceType,
            'source_id' => $sourceId,
            'chart_account_id' => $creditAccountId,
            'debit' => 0,
            'credit' => $amount,
            'description' => $description,
            'branch_id' => $branchId,
            'created_by' => $createdBy,
        ]);

        $this->applyBalance($debitAccountId, $amount, 0);
        $this->applyBalance($creditAccountId, 0, $amount);
    }

    protected function applyBalance(int $accountId, float $debit, float $credit): void
    {
        $account = ChartOfAccount::find($accountId);

        if (!$account) {
            return;
        }

        $delta = $account->normal_balance === 'Debit' ? ($debit - $credit) : ($credit - $debit);
        $account->increment('current_balance', $delta);
    }

    /** Remove everything posted for a transaction and put the account balances back. */
    public function reverse(string $sourceType, int $sourceId): void
    {
        $entries = Ledger::where('source_type', $sourceType)->where('source_id', $sourceId)->get();

        foreach ($entries as $entry) {
            $this->applyBalance($entry->chart_account_id, -1 * (float) $entry->debit, -1 * (float) $entry->credit);
            $entry->delete();
        }
    }

    /** Post using account codes. Does nothing for zero amounts or when an account is missing. */
    public function postByCode(
        string $debitCode,
        string $creditCode,
        float $amount,
        string $sourceType,
        int $sourceId,
        string $referenceNo,
        string $transactionDate,
        ?string $description = null,
        ?int $branchId = null,
        ?int $createdBy = null,
    ): void {
        $debit = $this->findAccountByCode($debitCode);
        $credit = $this->findAccountByCode($creditCode);

        if ($amount <= 0 || !$debit || !$credit) {
            return;
        }

        $this->post($sourceType, $sourceId, $referenceNo, $transactionDate, $debit->id, $credit->id,
            $amount, $description, $branchId, $createdBy);
    }

    /** The original chart of accounts has nowhere to put loan interest, so create it on first use. */
    public function loanInterestAccountCode(): string
    {
        return ChartOfAccount::firstOrCreate(['account_code' => '5060'], [
            'account_name' => 'Loan Interest Expense',
            'account_group' => 'Operating Expenses',
            'account_class' => 'Expense',
            'normal_balance' => 'Debit',
            'sort_order' => 46,
        ])->account_code;
    }

    public function findAccountByCode(string $code): ?ChartOfAccount
    {
        return ChartOfAccount::where('account_code', $code)->first();
    }
}
