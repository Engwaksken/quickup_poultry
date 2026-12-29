<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StockMovement extends Model
{
    const UPDATED_AT = null;

    protected $fillable = [
        'product_id', 'type', 'quantity', 'movement_date', 'source_type', 'source_id', 'notes', 'recorded_by',
    ];

    protected $casts = ['movement_date' => 'date'];

    public const TYPES = [
        'production' => 'Collected / produced',
        'purchase' => 'Bought in',
        'harvest' => 'Harvest',
        'sale' => 'Sale',
        'loss' => 'Lost, broken or eaten',
        'count' => 'Stock count correction',
    ];

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    public function recordedBy()
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }
}
