<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DayEndReconciliation extends Model
{
    protected $fillable = [
        'cashier_id', 'business_date', 'opening_float',
        'expected_cash', 'actual_counted_cash', 'variance', 'note',
    ];

    protected $casts = [
        'business_date' => 'date',
        'opening_float' => 'decimal:2',
        'expected_cash' => 'decimal:2',
        'actual_counted_cash' => 'decimal:2',
        'variance' => 'decimal:2',
    ];

    /**
     * Shop-wide sales for the business date, up to the moment of closing, so a
     * reprint shows the same figures. Same scope as the expected cash.
     */
    public function salesSummary(): array
    {
        $sales = PosSale::with('accountTransactions.account')
            ->whereDate('sale_date', $this->business_date)
            ->where('sale_date', '<=', $this->created_at)
            ->get();

        return [
            'count' => $sales->count(),
            'total' => (float) $sales->sum('total_amount'),
            'credit' => (float) $sales->sum('due_amount'),
            'payments' => $sales->flatMap->accountTransactions
                ->where('direction', 'in')
                ->groupBy(fn ($t) => $t->account->name)
                ->map(fn ($group) => (float) $group->sum('amount'))
                ->all(),
        ];
    }

    public function cashier()
    {
        return $this->belongsTo(User::class, 'cashier_id');
    }
}