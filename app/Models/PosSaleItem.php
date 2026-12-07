<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PosSaleItem extends Model
{
    protected $fillable = [
        'pos_sale_id', 'item_id', 'quantity', 'unit_price',
        'cost_price_at_sale', 'discount_amount', 'line_total',
    ];

    protected $casts = [
        'unit_price' => 'decimal:2',
        'cost_price_at_sale' => 'decimal:2',
        'discount_amount' => 'decimal:2',
        'line_total' => 'decimal:2',
    ];

    public function sale()
    {
        return $this->belongsTo(PosSale::class, 'pos_sale_id');
    }

    public function item()
    {
        return $this->belongsTo(Item::class);
    }
}