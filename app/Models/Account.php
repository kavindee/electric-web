<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Account extends Model
{
    protected $fillable = ['name', 'type', 'current_balance', 'is_settlement_target'];

    protected $casts = [
        'current_balance' => 'decimal:2',
        'is_settlement_target' => 'boolean',
    ];

    public function transactions()
    {
        return $this->hasMany(AccountTransaction::class);
    }

    public function settlementsFrom()
    {
        return $this->hasMany(AccountSettlement::class, 'account_id');
    }

    public function settlementsTo()
    {
        return $this->hasMany(AccountSettlement::class, 'settled_to_account_id');
    }
}