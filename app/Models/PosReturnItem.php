<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PosReturnItem extends Model
{
    protected $fillable = ['pos_return_id', 'pos_sale_item_id', 'quantity_returned', 'refund_amount'];

    protected $casts = [
        'refund_amount' => 'decimal:2',
    ];

    public function return()
    {
        return $this->belongsTo(PosReturn::class, 'pos_return_id');
    }

    public function saleItem()
    {
        return $this->belongsTo(PosSaleItem::class, 'pos_sale_item_id');
    }
}