<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SaleItem extends Model
{
    const UPDATED_AT = null;

    protected $fillable = ['sale_id', 'bird_id', 'product_id', 'quantity', 'unit_price', 'line_total'];

    public function sale()
    {
        return $this->belongsTo(Sale::class);
    }

    public function bird()
    {
        return $this->belongsTo(Bird::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    /** What was sold, e.g. "Eggs" or "Bird 012". */
    public function itemName(): string
    {
        return $this->product?->name ?? ($this->bird ? 'Bird '.$this->bird->tag_number : '—');
    }

    /** Extra detail, e.g. "per tray" or "Broiler, 2.00 kg". */
    public function itemDetail(): string
    {
        if ($this->product) {
            return 'per '.$this->product->unit;
        }

        return $this->bird ? ucfirst($this->bird->type).', '.$this->bird->weight.' kg' : '—';
    }
}
