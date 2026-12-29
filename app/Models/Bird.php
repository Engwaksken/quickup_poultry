<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Bird extends Model
{
    const UPDATED_AT = null;

    protected $fillable = [
        'tag_number', 'photo', 'weight', 'description', 'member_id', 'branch_id',
        'parent_id', 'type', 'status', 'source', 'acquisition_date', 'acquisition_cost', 'notes',
    ];

    protected $casts = [
        'weight' => 'decimal:2',
        'acquisition_cost' => 'decimal:2',
        'acquisition_date' => 'date',
    ];

    public function member()
    {
        return $this->belongsTo(Member::class);
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function parent()
    {
        return $this->belongsTo(Bird::class, 'parent_id');
    }

    public function children()
    {
        return $this->hasMany(Bird::class, 'parent_id');
    }

    public function monthlyImages()
    {
        return $this->hasMany(BirdMonthlyImage::class);
    }

    public static function generateTagNumber(): string
    {
        $next = self::count() + 1;

        return 'BIRD-'.str_pad((string) $next, 5, '0', STR_PAD_LEFT);
    }
}
