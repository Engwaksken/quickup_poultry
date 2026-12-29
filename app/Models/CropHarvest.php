<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CropHarvest extends Model
{
    const UPDATED_AT = null;

    protected $fillable = ['crop_planting_id', 'harvest_date', 'quantity', 'unit', 'notes', 'recorded_by'];

    protected $casts = ['harvest_date' => 'date'];

    public function planting()
    {
        return $this->belongsTo(CropPlanting::class, 'crop_planting_id');
    }
}
