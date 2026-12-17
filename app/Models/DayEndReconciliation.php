<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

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
     * The shop has one cash drawer, so the last closing before this date is the
     * starting point, whoever did it.
     */
    public static function previousClosing(string $businessDate): ?self
    {
        return static::whereDate('business_date', '<', $businessDate)
            ->orderByDesc('business_date')
            ->orderByDesc('id')
            ->first();
    }

    /**
     * Opening cash plus every movement on the cash account since the last
     * closing, up to $until (and never past the end of the business date).
     */
    public static function drawer(string $businessDate, ?CarbonInterface $until = null): array
    {
        $previous = static::previousClosing($businessDate);
        $day = Carbon::parse($businessDate);
        $until ??= now();
        $until = $until->lt($day->copy()->endOfDay()) ? $until : $day->copy()->endOfDay();

        $transactions = AccountTransaction::whereHas('account', fn ($q) => $q->where('type', 'cash'))
            ->when(
                $previous,
                fn ($q) => $q->where('created_at', '>', $previous->created_at),
                fn ($q) => $q->where('created_at', '>=', $day->copy()->startOfDay()),
            )
            ->where('created_at', '<=', $until)
            ->orderBy('id')
            ->get();

        $labels = [
            (new PosSale)->getMorphClass() => 'Cash sales',
            (new PosReturn)->getMorphClass() => 'Cash refunds',
            (new Expense)->getMorphClass() => 'Expenses',
            (new GoodsReceivedNote)->getMorphClass() => 'Purchases (GRN)',
            (new CustomerLedgerEntry)->getMorphClass() => 'Customer payments',
            (new SupplierLedgerEntry)->getMorphClass() => 'Supplier payments',
        ];

        $lines = [];
        foreach ($transactions as $t) {
            $in = $t->direction === 'in';
            $label = $labels[$t->transactionable_type] ?? ($in ? 'Other cash in' : 'Other cash out');
            if (! $in && $t->transactionable_type === (new PosSale)->getMorphClass()) {
                $label = 'Cancelled sales';
            }
            $lines[$label] = round(($lines[$label] ?? 0) + ($in ? 1 : -1) * (float) $t->amount, 2);
        }

        $opening = $previous ? (float) $previous->actual_counted_cash : 0.0;

        return [
            'opening' => $opening,
            'lines' => $lines,
            'expected' => round($opening + array_sum($lines), 2),
        ];
    }

    /**
     * What should be in the drawer right now: the last counted cash plus every
     * cash movement since that closing.
     */
    public static function currentCash(): float
    {
        $last = static::orderByDesc('business_date')->orderByDesc('id')->first();

        $transactions = AccountTransaction::whereHas('account', fn ($q) => $q->where('type', 'cash'))
            ->when($last, fn ($q) => $q->where('created_at', '>', $last->created_at))
            ->get(['direction', 'amount']);

        $movement = $transactions->sum(fn ($t) => $t->direction === 'in' ? (float) $t->amount : -(float) $t->amount);

        return round(($last ? (float) $last->actual_counted_cash : 0) + $movement, 2);
    }

    /** Only the latest closing can be changed: later ones build on the earlier. */
    public function isLatest(): bool
    {
        return ! static::whereDate('business_date', '>', $this->business_date)->exists();
    }

    /** When the closing would move to if it were recalculated now. */
    public function recalculationTime(): Carbon
    {
        $end = $this->business_date->copy()->endOfDay()->startOfSecond();

        return now()->lt($end) ? now()->startOfSecond() : $end;
    }

    /**
     * Shop-wide sales for the business date, up to the moment of closing, so a
     * reprint shows the same figures. Same scope as the expected cash.
     */
    public function salesSummary(): array
    {
        // A sale cancelled after the closing still belongs on that day's slip.
        $sales = PosSale::withTrashed()
            ->with('accountTransactions.account')
            ->where(fn ($q) => $q->whereNull('deleted_at')->orWhere('deleted_at', '>', $this->created_at))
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