<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PosReturn extends Model
{
    protected $fillable = [
        'pos_sale_id', 'return_no', 'status', 'requested_by',
        'approved_by', 'reason', 'total_refund_amount',
        'refund_method', 'approved_at',
    ];

    protected $casts = [
        'total_refund_amount' => 'decimal:2',
        'approved_at' => 'datetime',
    ];

    public function sale()
    {
        return $this->belongsTo(PosSale::class, 'pos_sale_id')->withTrashed();
    }

    public function requestedBy()
    {
        return $this->belongsTo(User::class, 'requested_by');
    }

    public function approvedBy()
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function items()
    {
        return $this->hasMany(PosReturnItem::class);
    }
}