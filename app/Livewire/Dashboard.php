<?php

namespace App\Livewire;

use App\Models\Item;
use App\Models\PosSale;
use App\Models\PosReturn;
use App\Models\Customer;
use App\Models\Supplier;
use App\Models\Account;
use App\Models\AccountTransaction;
use App\Models\ActivityLog;
use App\Models\DashboardWidgetSetting;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app')]
class Dashboard extends Component
{
    protected function shouldScopeToOwnSales(): bool
    {
        return auth()->user()->hasRole('Cashier');
    }

    protected function widgetVisible(string $widgetKey): bool
    {
        // Super Admin bypasses everything, same as all other permission checks in this app.
        if (auth()->user()->hasRole('Super Admin')) {
            return true;
        }

        $role = auth()->user()->roles->first();

        if (! $role) {
            return true;
        }

        $setting = DashboardWidgetSetting::where('role_id', $role->id)
            ->where('widget_key', $widgetKey)
            ->first();

        // No row saved yet for this role/widget = default visible.
        return $setting ? $setting->is_visible : true;
    }

    #[Computed]
    public function todaysSales()
    {
        if (! auth()->user()->canAny(['access pos', 'view sales']) || ! $this->widgetVisible('todays_sales')) {
            return null;
        }

        $query = PosSale::whereDate('sale_date', today());

        if ($this->shouldScopeToOwnSales()) {
            $query->where('cashier_id', auth()->id());
        }

        return [
            'total' => $query->sum('total_amount'),
            'count' => $query->count(),
        ];
    }

    #[Computed]
    public function monthRevenue()
    {
        if (! auth()->user()->can('view sales report') || ! $this->widgetVisible('month_revenue')) {
            return null;
        }

        return PosSale::whereBetween('sale_date', [now()->startOfMonth(), now()->endOfMonth()])
            ->sum('total_amount');
    }

    #[Computed]
    public function lowStockCount()
    {
        if (! auth()->user()->can('view low stock alerts') || ! $this->widgetVisible('low_stock_count')) {
            return null;
        }

        return Item::whereColumn('current_stock', '<=', 'reorder_level')
            ->where('is_active', true)
            ->count();
    }

    #[Computed]
    public function pendingReturnsCount()
    {
        if (! auth()->user()->can('approve returns') || ! $this->widgetVisible('pending_returns_count')) {
            return null;
        }

        return PosReturn::where('status', 'pending_approval')->count();
    }

    #[Computed]
    public function customerDuesTotal()
    {
        if (! auth()->user()->can('view customers') || ! $this->widgetVisible('customer_dues_total')) {
            return null;
        }

        return Customer::sum('dues_balance');
    }

    #[Computed]
    public function supplierDuesTotal()
    {
        if (! auth()->user()->can('view suppliers') || ! $this->widgetVisible('supplier_dues_total')) {
            return null;
        }

        return Supplier::sum('dues_balance');
    }

    #[Computed]
    public function cashInDrawer()
    {
        if (! auth()->user()->can('perform day-end') || ! $this->widgetVisible('cash_in_drawer')) {
            return null;
        }

        $cashAccountId = Account::where('type', 'cash')->value('id');

        if (! $cashAccountId) {
            return 0;
        }

        $in = AccountTransaction::where('account_id', $cashAccountId)
            ->whereDate('created_at', today())
            ->where('direction', 'in')
            ->sum('amount');

        $out = AccountTransaction::where('account_id', $cashAccountId)
            ->whereDate('created_at', today())
            ->where('direction', 'out')
            ->sum('amount');

        return $in - $out;
    }

    #[Computed]
    public function unsettledCardKoko()
    {
        if (! auth()->user()->can('settle accounts') || ! $this->widgetVisible('unsettled_card_koko')) {
            return null;
        }

        return AccountTransaction::whereHas('account', function ($q) {
                $q->whereIn('type', ['card', 'koko']);
            })
            ->where('is_settled', false)
            ->where('direction', 'in')
            ->sum('amount');
    }

    #[Computed]
    public function salesTrend()
    {
        if (! auth()->user()->can('view sales report') || ! $this->widgetVisible('sales_trend')) {
            return null;
        }

        $days = collect(range(6, 0))->map(fn ($i) => today()->subDays($i));

        $baseQuery = PosSale::query();

        if ($this->shouldScopeToOwnSales()) {
            $baseQuery->where('cashier_id', auth()->id());
        }

        $totals = (clone $baseQuery)
            ->whereBetween('sale_date', [$days->first()->copy()->startOfDay(), $days->last()->copy()->endOfDay()])
            ->selectRaw('DATE(sale_date) as day, SUM(total_amount) as total')
            ->groupBy('day')
            ->pluck('total', 'day');

        return $days->map(fn ($d) => [
            'label' => $d->format('D'),
            'total' => (float) ($totals[$d->toDateString()] ?? 0),
        ])->values();
    }

    #[Computed]
    public function lowStockItems()
    {
        if (! auth()->user()->can('view low stock alerts') || ! $this->widgetVisible('low_stock_items')) {
            return null;
        }

        return Item::selectRaw('*, (reorder_level - current_stock) as shortfall')
            ->whereColumn('current_stock', '<=', 'reorder_level')
            ->where('is_active', true)
            ->orderByDesc('shortfall')
            ->take(5)
            ->get();
    }

    #[Computed]
    public function pendingReturnsList()
    {
        if (! auth()->user()->can('approve returns') || ! $this->widgetVisible('pending_returns_list')) {
            return null;
        }

        return PosReturn::with('sale')
            ->where('status', 'pending_approval')
            ->oldest()
            ->take(5)
            ->get();
    }

    #[Computed]
    public function recentActivity()
    {
        if (! auth()->user()->can('view audit trail') || ! $this->widgetVisible('recent_activity')) {
            return null;
        }

        return ActivityLog::with('user')
            ->latest()
            ->take(6)
            ->get();
    }

    public function render()
    {
        return view('livewire.dashboard');
    }
}