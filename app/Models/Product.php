<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    const UPDATED_AT = null;

    // stock_quantity is deliberately not fillable: change it only through StockService.
    protected $fillable = ['category_id', 'name', 'unit', 'unit_price', 'low_stock_level', 'description', 'status'];

    public const UNITS = ['piece', 'tray', 'kg', 'gram', 'bunch', 'bundle', 'bag', 'sack', 'basket', 'litre', 'box'];

    public function category()
    {
        return $this->belongsTo(ProductCategory::class, 'category_id');
    }

    public function saleItems()
    {
        return $this->hasMany(SaleItem::class);
    }

    public function stockMovements()
    {
        return $this->hasMany(StockMovement::class);
    }

    public function plantings()
    {
        return $this->hasMany(CropPlanting::class);
    }

    public function scopeLowStock($query)
    {
        return $query->where('status', 'active')->where('low_stock_level', '>', 0)
            ->whereColumn('stock_quantity', '<=', 'low_stock_level');
    }

    public function isLowStock(): bool
    {
        return $this->low_stock_level > 0 && $this->stock_quantity <= $this->low_stock_level;
    }
}
