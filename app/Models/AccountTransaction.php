<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AccountTransaction extends Model
{
    protected $fillable = [
        'account_id', 'direction', 'amount', 'is_settled',
        'settlement_id', 'transactionable_type', 'transactionable_id',
        'description', 'created_by',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
        'is_settled' => 'boolean',
    ];

    public function account()
    {
        return $this->belongsTo(Account::class);
    }

    public function settlement()
    {
        return $this->belongsTo(AccountSettlement::class, 'settlement_id');
    }

    public function transactionable()
    {
        return $this->morphTo();
    }

    public function createdBy()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}