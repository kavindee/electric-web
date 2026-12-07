<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GrnItem extends Model
{
    protected $fillable = ['grn_id', 'item_id', 'quantity', 'cost_price', 'line_total'];

    protected $casts = [
        'cost_price' => 'decimal:2',
        'line_total' => 'decimal:2',
    ];

    public function grn()
    {
        return $this->belongsTo(GoodsReceivedNote::class, 'grn_id');
    }

    public function item()
    {
        return $this->belongsTo(Item::class);
    }
}