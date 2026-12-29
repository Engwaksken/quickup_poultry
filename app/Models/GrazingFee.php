<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GrazingFee extends Model
{
    const UPDATED_AT = null;

    protected $fillable = ['bird_id', 'member_id', 'amount', 'payment_date', 'year', 'notes'];

    protected $casts = ['payment_date' => 'date'];

    public function bird()
    {
        return $this->belongsTo(Bird::class);
    }

    public function member()
    {
        return $this->belongsTo(Member::class);
    }
}
