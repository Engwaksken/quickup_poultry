<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Donation extends Model
{
    const UPDATED_AT = null;

    protected $fillable = ['donor_name', 'donor_contact', 'bird_id', 'member_id', 'branch_id', 'amount', 'donation_date', 'notes'];

    protected $casts = ['donation_date' => 'date'];

    public function bird()
    {
        return $this->belongsTo(Bird::class);
    }

    public function member()
    {
        return $this->belongsTo(Member::class);
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }
}
