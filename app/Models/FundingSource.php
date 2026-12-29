<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FundingSource extends Model
{
    const UPDATED_AT = null;

    protected $fillable = [
        'type', 'source_name', 'purpose', 'amount', 'received_date', 'interest_rate', 'due_date',
        'reference', 'branch_id', 'notes', 'recorded_by',
    ];

    protected $casts = ['received_date' => 'date', 'due_date' => 'date'];

    public const TYPES = [
        'loan' => 'Loan',
        'grant' => 'Grant',
        'owner_capital' => 'Owner capital / savings',
        'other_income' => 'Other farm income',
    ];

    /** Account credited when the money comes in (cash is debited). */
    public const LEDGER_ACCOUNTS = [
        'loan' => '2100',
        'grant' => '4020',
        'owner_capital' => '3000',
        'other_income' => '4020',
    ];

    /** Types that count as income; loans and capital are financing, not income. */
    public const INCOME_TYPES = ['grant', 'other_income'];

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function repayments()
    {
        return $this->hasMany(LoanRepayment::class);
    }

    public function assets()
    {
        return $this->hasMany(FarmAsset::class);
    }

    public function isLoan(): bool
    {
        return $this->type === 'loan';
    }

    public function principalRepaid(): float
    {
        return (float) ($this->repayments_sum_principal ?? $this->repayments()->sum('principal'));
    }

    public function outstanding(): float
    {
        return $this->isLoan() ? round($this->amount - $this->principalRepaid(), 2) : 0.0;
    }

    /** paid | overdue | active for loans, received for everything else. */
    public function state(): string
    {
        if (!$this->isLoan()) {
            return 'received';
        }
        if ($this->outstanding() <= 0) {
            return 'paid';
        }

        return $this->due_date && $this->due_date->lt(today()) ? 'overdue' : 'active';
    }

    public static function totalOutstanding(): float
    {
        return (float) self::where('type', 'loan')->sum('amount') - (float) LoanRepayment::sum('principal');
    }
}
