<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DayEndReconciliation extends Model
{
    protected $fillable = [
        'cashier_id', 'business_date', 'opening_float',
        'expected_cash', 'actual_counted_cash', 'variance', 'note',
    ];

    protected $casts = [
        'business_date' => 'date',
        'opening_float' => 'decimal:2',
        'expected_cash' => 'decimal:2',
        'actual_counted_cash' => 'decimal:2',
        'variance' => 'decimal:2',
    ];

    public function cashier()
    {
        return $this->belongsTo(User::class, 'cashier_id');
    }
}