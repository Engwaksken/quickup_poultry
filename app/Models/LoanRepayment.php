<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class LoanRepayment extends Model
{
    const UPDATED_AT = null;

    protected $fillable = [
        'funding_source_id', 'principal', 'interest', 'payment_date', 'payment_method', 'reference', 'recorded_by',
    ];

    protected $casts = ['payment_date' => 'date'];

    public function fundingSource()
    {
        return $this->belongsTo(FundingSource::class);
    }
}
