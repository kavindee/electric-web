<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AccountSettlement extends Model
{
    protected $fillable = [
        'account_id', 'settled_to_account_id', 'total_amount',
        'from_date', 'to_date', 'settled_by', 'settled_at', 'note',
    ];

    protected $casts = [
        'total_amount' => 'decimal:2',
        'from_date' => 'date',
        'to_date' => 'date',
        'settled_at' => 'datetime',
    ];

    public function account()
    {
        return $this->belongsTo(Account::class, 'account_id');
    }

    public function settledToAccount()
    {
        return $this->belongsTo(Account::class, 'settled_to_account_id');
    }

    public function settledBy()
    {
        return $this->belongsTo(User::class, 'settled_by');
    }

    public function transactions()
    {
        return $this->hasMany(AccountTransaction::class, 'settlement_id');
    }
}