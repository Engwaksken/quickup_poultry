<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProductCategory extends Model
{
    const UPDATED_AT = null;

    protected $fillable = ['name', 'description', 'income_account_code', 'status'];

    /** Ledger income accounts a category's sales can be posted to. */
    public const INCOME_ACCOUNTS = [
        '4000' => 'Bird Sales Revenue',
        '4010' => 'Egg Sales Revenue',
        '4020' => 'Other Farm Income',
    ];

    public function products()
    {
        return $this->hasMany(Product::class, 'category_id');
    }
}
