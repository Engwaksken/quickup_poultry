<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MembershipFee extends Model
{
    const UPDATED_AT = null;

    protected $fillable = ['member_id', 'amount', 'payment_date', 'year', 'notes'];

    protected $casts = ['payment_date' => 'date'];

    public function member()
    {
        return $this->belongsTo(Member::class);
    }
}
