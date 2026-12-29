<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CropPlanting extends Model
{
    const UPDATED_AT = null;

    protected $fillable = [
        'crop_name', 'variety', 'field_location', 'quantity_planted', 'planting_unit', 'area_acres',
        'planted_date', 'expected_harvest_date', 'planting_cost', 'status', 'product_id', 'branch_id',
        'notes', 'recorded_by',
    ];

    protected $casts = ['planted_date' => 'date', 'expected_harvest_date' => 'date'];

    public const STATUSES = [
        'growing' => 'Growing',
        'harvesting' => 'Harvesting',
        'completed' => 'Completed',
        'failed' => 'Failed',
    ];

    public const COMMON_CROPS = [
        'Bananas (Matooke)', 'Sweet Bananas', 'Eggplants', 'Greens (Sukuma)', 'Dodo', 'Nakati', 'Cabbage',
        'Tomatoes', 'Onions', 'Maize', 'Beans', 'Cassava', 'Coffee',
    ];

    public const PLANTING_UNITS = ['plants', 'suckers', 'seedlings', 'cuttings', 'kg of seed', 'lines', 'beds'];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function harvests()
    {
        return $this->hasMany(CropHarvest::class);
    }

    public function scopeInGround($query)
    {
        return $query->whereIn('status', ['growing', 'harvesting']);
    }
}
