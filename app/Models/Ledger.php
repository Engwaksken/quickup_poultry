<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Ledger extends Model
{
    const UPDATED_AT = null;

    protected $fillable = [
        'transaction_date', 'reference_no', 'source_type', 'source_id', 'chart_account_id',
        'debit', 'credit', 'description', 'branch_id', 'created_by',
    ];

    protected $casts = ['transaction_date' => 'date'];

    public function account()
    {
        return $this->belongsTo(ChartOfAccount::class, 'chart_account_id');
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }
}
