<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class StockMovement extends Model
{
    protected $fillable = [
        'item_id', 'type', 'quantity_change', 'quantity_before',
        'quantity_after', 'sourceable_type', 'sourceable_id',
        'note', 'created_by',
    ];

    public function item()
    {
        return $this->belongsTo(Item::class);
    }

    public function sourceable()
    {
        return $this->morphTo();
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}