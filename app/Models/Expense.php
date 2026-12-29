<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Expense extends Model
{
    const UPDATED_AT = null;

    protected $fillable = ['branch_id', 'category', 'amount', 'description', 'expense_date', 'recorded_by'];

    protected $casts = ['expense_date' => 'date'];

    public const CATEGORIES = ['bird_acquisition', 'feed', 'veterinary', 'labor', 'system', 'training', 'monitoring', 'other'];

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function recordedBy()
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
