<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Member extends Model
{
    const UPDATED_AT = null;

    protected $fillable = [
        'user_id', 'membership_number', 'name', 'phone', 'email', 'address',
        'branch_id', 'membership_fee_paid', 'joined_date', 'status', 'notes',
    ];

    protected $casts = [
        'membership_fee_paid' => 'boolean',
        'joined_date' => 'date',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function birds()
    {
        return $this->hasMany(Bird::class);
    }

    public function sales()
    {
        return $this->hasMany(Sale::class);
    }

    public function membershipFees()
    {
        return $this->hasMany(MembershipFee::class);
    }

    public function grazingFees()
    {
        return $this->hasMany(GrazingFee::class);
    }

    public function chatMessages()
    {
        return $this->hasMany(ChatMessage::class);
    }

    public function latestChatMessage()
    {
        return $this->hasOne(ChatMessage::class)->latestOfMany();
    }

    public static function generateMembershipNumber(): string
    {
        $next = self::count() + 1;

        return 'QU-'.str_pad((string) $next, 4, '0', STR_PAD_LEFT);
    }
}
