<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Sale extends Model
{
    const UPDATED_AT = null;

    protected $fillable = [
        'invoice_number', 'bird_id', 'member_id', 'branch_id', 'amount', 'total_amount',
        'amount_paid', 'balance', 'payment_status', 'sale_date', 'approved_by', 'status', 'notes',
    ];

    protected $casts = ['sale_date' => 'date'];

    public function bird()
    {
        return $this->belongsTo(Bird::class);
    }

    public function member()
    {
        return $this->belongsTo(Member::class);
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function approvedBy()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function items()
    {
        return $this->hasMany(SaleItem::class);
    }

    public function payments()
    {
        return $this->hasMany(SalePayment::class);
    }

    public static function generateInvoiceNumber(): string
    {
        return 'INV-'.now()->format('Ymd').'-'.random_int(1000, 9999);
    }
}
