<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Investment extends Model
{
    const UPDATED_AT = null;

    protected $fillable = [
        'investor_name', 'investor_contact', 'bird_id', 'branch_id', 'amount',
        'investment_date', 'return_date', 'status', 'notes',
    ];

    protected $casts = ['investment_date' => 'date', 'return_date' => 'date'];

    public function bird()
    {
        return $this->belongsTo(Bird::class);
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }
}
