<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Customer extends Model
{
    protected $fillable = ['name', 'phone', 'address', 'note', 'dues_balance', 'is_active'];

    protected $casts = [
        'dues_balance' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    public function ledgerEntries()
    {
        return $this->hasMany(CustomerLedgerEntry::class);
    }

    public function posSales()
    {
        return $this->hasMany(PosSale::class);
    }
}