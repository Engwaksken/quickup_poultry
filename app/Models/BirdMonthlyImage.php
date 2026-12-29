<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BirdMonthlyImage extends Model
{
    const UPDATED_AT = null;

    protected $fillable = ['bird_id', 'member_id', 'image_month', 'weight', 'image_path', 'notes', 'uploaded_by'];

    protected $casts = ['image_month' => 'date', 'weight' => 'decimal:2'];

    public function bird()
    {
        return $this->belongsTo(Bird::class);
    }

    public function member()
    {
        return $this->belongsTo(Member::class);
    }

    public function uploader()
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
