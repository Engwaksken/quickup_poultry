<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FarmAsset extends Model
{
    const UPDATED_AT = null;

    protected $fillable = [
        'name', 'category', 'quantity', 'acquisition_date', 'acquisition_cost', 'current_value', 'status',
        'location', 'supplier', 'funding_source_id', 'branch_id', 'post_to_ledger', 'notes', 'recorded_by',
    ];

    protected $casts = ['acquisition_date' => 'date', 'post_to_ledger' => 'boolean'];

    public const CATEGORIES = [
        'land' => 'Land',
        'building' => 'Buildings & poultry houses',
        'equipment' => 'Equipment & machinery',
        'tools' => 'Tools',
        'vehicle' => 'Vehicles',
        'livestock' => 'Livestock',
        'water_power' => 'Water, power & solar',
        'other' => 'Other',
    ];

    public const STATUSES = [
        'in_use' => 'In use',
        'under_repair' => 'Under repair',
        'not_in_use' => 'Not in use',
        'sold' => 'Sold',
        'disposed' => 'Disposed',
    ];

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function fundingSource()
    {
        return $this->belongsTo(FundingSource::class);
    }

    public function scopeOwned($query)
    {
        return $query->whereNotIn('status', ['sold', 'disposed']);
    }
}
