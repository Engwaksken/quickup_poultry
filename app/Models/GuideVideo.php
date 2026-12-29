<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GuideVideo extends Model
{
    const UPDATED_AT = null;

    protected $fillable = [
        'title', 'category', 'description', 'file_path', 'youtube_id', 'audience', 'is_published', 'uploaded_by',
    ];

    protected $casts = ['is_published' => 'boolean', 'created_at' => 'datetime'];

    public const AUDIENCES = ['all' => 'Everyone (staff and members)', 'staff' => 'Staff only'];

    /** Only the videos this user is allowed to watch. */
    public function scopeVisibleTo($query, User $user)
    {
        if (!$user->isAdmin()) {
            $query->where('is_published', true);
        }
        if ($user->isMember()) {
            $query->where('audience', 'all');
        }

        return $query;
    }

    public static function youtubeIdFrom(?string $url): ?string
    {
        $pattern = '~^(?:https?://)?(?:www\.|m\.)?(?:youtube\.com/(?:watch\?(?:[^#]*&)?v=|embed/|shorts/|live/)|youtu\.be/)([A-Za-z0-9_-]{11})(?![A-Za-z0-9_-])~';

        return preg_match($pattern, trim((string) $url), $m) ? $m[1] : null;
    }
}
