<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ChartOfAccount extends Model
{
    protected $table = 'chart_of_accounts';

    protected $fillable = [
        'parent_id', 'account_code', 'account_name', 'account_group', 'account_class',
        'normal_balance', 'description', 'opening_balance', 'current_balance', 'branch_id',
        'is_bank_account', 'is_cash_account', 'is_mobile_money', 'allow_posting', 'is_active',
        'sort_order', 'created_by', 'updated_by',
    ];

    public function parent()
    {
        return $this->belongsTo(ChartOfAccount::class, 'parent_id');
    }

    public function ledgers()
    {
        return $this->hasMany(Ledger::class, 'chart_account_id');
    }
}
