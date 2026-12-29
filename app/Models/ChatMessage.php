<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ChatMessage extends Model
{
    const UPDATED_AT = null;

    protected $fillable = ['member_id', 'sender_user_id', 'receiver_user_id', 'message', 'is_read'];

    protected $casts = ['is_read' => 'boolean'];

    /** Sent by the member and not opened by any staff yet. */
    public function scopeUnreadByStaff($query)
    {
        return $query->where('is_read', false)->whereHas('member', fn ($member) => $member
            ->whereColumn('members.user_id', 'chat_messages.sender_user_id'));
    }

    /** Sent by staff to this member and not opened yet. */
    public function scopeUnreadByMember($query, Member $member)
    {
        return $query->where('member_id', $member->id)->where('is_read', false)
            ->where('sender_user_id', '!=', $member->user_id);
    }

    public static function unreadCountFor(User $user): int
    {
        if (!$user->isMember()) {
            return self::unreadByStaff()->count();
        }

        return $user->member ? self::unreadByMember($user->member)->count() : 0;
    }

    /** Time for today, day and month for this year, otherwise the full date. */
    public function shortDate(bool $withTime = false): string
    {
        if ($this->created_at->isToday()) {
            return $this->created_at->format('H:i');
        }

        return $this->created_at->format(($this->created_at->isCurrentYear() ? 'd M' : 'd M Y').($withTime ? ', H:i' : ''));
    }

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
