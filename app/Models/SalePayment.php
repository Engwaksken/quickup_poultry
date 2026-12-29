<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SalePayment extends Model
{
    const UPDATED_AT = null;

    protected $fillable = ['sale_id', 'receipt_number', 'payment_date', 'amount', 'payment_method', 'reference'];

    protected $casts = ['payment_date' => 'date'];

    public function sale()
    {
        return $this->belongsTo(Sale::class);
    }

    public static function generateReceiptNumber(): string
    {
        return 'RCT-'.now()->format('Ymd').'-'.random_int(1000, 9999);
    }
}
