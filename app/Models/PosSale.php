<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class PosSale extends Model
{
    // A soft deleted sale is a cancelled one.
    use SoftDeletes;

    protected $fillable = [
        'invoice_no', 'customer_id', 'cashier_id', 'subtotal',
        'discount_amount', 'total_amount', 'paid_amount',
        'due_amount', 'status', 'sale_date',
        'cancelled_by', 'cancel_reason',
    ];

    protected $casts = [
        'subtotal' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'total_amount' => 'decimal:2',
        'paid_amount' => 'decimal:2',
        'due_amount' => 'decimal:2',
        'sale_date' => 'datetime',
    ];

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function cashier()
    {
        return $this->belongsTo(User::class, 'cashier_id');
    }

    public function cancelledBy()
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    public function items()
    {
        return $this->hasMany(PosSaleItem::class);
    }

    public function returns()
    {
        return $this->hasMany(PosReturn::class);
    }

    public function stockMovements()
    {
        return $this->morphMany(StockMovement::class, 'sourceable');
    }
    
    public function paymentAllocations()
    {
        return $this->hasMany(CustomerPaymentAllocation::class);
    }

    public function accountTransactions()
    {
        return $this->morphMany(AccountTransaction::class, 'transactionable');
    }
}