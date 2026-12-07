<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SupplierPaymentAllocation extends Model
{
    protected $fillable = [
        'supplier_ledger_entry_id',
        'goods_received_note_id',
        'amount',
        'created_by',
    ];

    protected $casts = [
        'amount' => 'decimal:2',
    ];

    public function ledgerEntry()
    {
        return $this->belongsTo(SupplierLedgerEntry::class, 'supplier_ledger_entry_id');
    }

    public function grn()
    {
        return $this->belongsTo(GoodsReceivedNote::class, 'goods_received_note_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}