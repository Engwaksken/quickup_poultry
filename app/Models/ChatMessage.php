<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ChatMessage extends Model
{
    const UPDATED_AT = null;

    protected $fillable = ['member_id', 'sender_user_id', 'receiver_user_id', 'message', 'is_read'];

    protected $casts = ['is_read' => 'boolean'];

    public function member()
    {
        return $this->belongsTo(Member::class);
    }

    public function sender()
    {
        return $this->belongsTo(User::class, 'sender_user_id');
    }

    public function receiver()
    {
        return $this->belongsTo(User::class, 'receiver_user_id');
    }
}
