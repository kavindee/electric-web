<?php

use App\Livewire\Auth\Login;
use App\Livewire\Dashboard;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use App\Livewire\Settings\CompanySettingsForm;
use App\Livewire\Inventory\UnitsList;
use App\Livewire\Inventory\CategoriesList;
use App\Livewire\Inventory\ItemsList;
use App\Livewire\Inventory\ItemStockHistory;
use App\Livewire\Inventory\LowStockAlerts;
use App\Livewire\Suppliers\SuppliersList;
use App\Livewire\Suppliers\SupplierDetail;
use App\Livewire\Purchasing\GrnList;
use App\Livewire\Purchasing\GrnCreate;
use App\Livewire\Purchasing\GrnDetail;
use App\Livewire\Customers\CustomersList;
use App\Livewire\Customers\CustomerDetail;
use App\Livewire\Pos\PosScreen;
use App\Livewire\Pos\SalesList;
use App\Livewire\Pos\SaleDetail;
use App\Livewire\Pos\ReturnForm;
use App\Livewire\Pos\ReturnsApprovalQueue;
use App\Livewire\Pos\DayEndReconciliation;
use App\Livewire\Pos\DayEndHistory;
use App\Livewire\Expenses\CategoriesList as ExpenseCategoriesList;
use App\Livewire\Expenses\ExpensesList;
use App\Livewire\Accounts\AccountsOverview;
use App\Livewire\Accounts\TransactionHistory;
use App\Livewire\Accounts\SettlementForm;
use App\Livewire\Accounts\SettlementHistory;
use App\Livewire\Reports\DayBookReport;
use App\Livewire\Reports\SupplierDuesReport;
use App\Livewire\Reports\CustomerDuesReport;
use App\Livewire\Reports\SalesReport;
use App\Livewire\Reports\StockReport;
use App\Livewire\Reports\ProfitSummary;
use App\Livewire\Settings\RolesList;
use App\Livewire\Settings\RolePermissionsForm;
use App\Livewire\Settings\UsersList;
use App\Livewire\Settings\UserForm;
use App\Models\PosSale;
use App\Livewire\Settings\AuditTrail;
use App\Livewire\Settings\DashboardWidgetsForm;

Route::get('/', function () {
    return redirect(auth()->check() ? '/dashboard' : '/login');
});

Route::middleware('guest')->group(function () {
    Route::get('/login', Login::class)->name('login');
});

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', Dashboard::class)->name('dashboard');

    Route::post('/logout', function () {
        Auth::logout();
        request()->session()->invalidate();
        request()->session()->regenerateToken();
        return redirect('/login');
    })->name('logout');

    Route::get('/settings/company', CompanySettingsForm::class)
        ->middleware('can:manage company settings')
        ->name('settings.company');

    Route::get('/inventory/units', UnitsList::class)->name('inventory.units');
    Route::get('/inventory/categories', CategoriesList::class)->name('inventory.categories');
    Route::get('/inventory/items', ItemsList::class)->name('inventory.items');
    Route::get('/inventory/items/{item}/history', ItemStockHistory::class)->name('inventory.items.history');
    Route::get('/inventory/low-stock', LowStockAlerts::class)->name('inventory.low-stock');
    Route::get('/suppliers', SuppliersList::class)->name('suppliers.index');
    Route::get('/suppliers/{supplier}', SupplierDetail::class)->name('suppliers.show');
    Route::get('/purchasing/grn', GrnList::class)->name('purchasing.grn.index');
    Route::get('/purchasing/grn/create', GrnCreate::class)->name('purchasing.grn.create');
    Route::get('/purchasing/grn/{grn}', GrnDetail::class)->name('purchasing.grn.show');
    Route::get('/customers', CustomersList::class)->name('customers.index');
    Route::get('/customers/{customer}', CustomerDetail::class)->name('customers.show');
    Route::get('/pos', PosScreen::class)->name('pos.screen');
    Route::get('/pos/sales', SalesList::class)->name('pos.sales.index');
    Route::get('/pos/sales/{sale}', SaleDetail::class)->withTrashed()->name('pos.sales.show');
    Route::get('/pos/sales/{sale}/return', ReturnForm::class)->name('pos.returns.create');
    Route::get('/pos/returns', ReturnsApprovalQueue::class)->name('pos.returns.index');
    Route::get('/pos/returns/history', \App\Livewire\Pos\ReturnHistory::class)->name('pos.returns.history');
    Route::get('/pos/returns/{return}', \App\Livewire\Pos\ReturnDetail::class)->name('pos.returns.show');
    Route::get('/pos/day-end', DayEndReconciliation::class)->name('pos.dayend.form');
    Route::get('/pos/day-end/history', DayEndHistory::class)->name('pos.dayend.history');
    Route::get('/expenses', ExpensesList::class)->name('expenses.index');
    Route::get('/expenses/categories', ExpenseCategoriesList::class)->name('expenses.categories');
    Route::get('/accounts', AccountsOverview::class)->name('accounts.index');
    Route::get('/accounts/settle', SettlementForm::class)->name('accounts.settle');
    Route::get('/accounts/settlements', SettlementHistory::class)->name('accounts.settlements.index');
    Route::get('/accounts/transfer', \App\Livewire\Accounts\TransferForm::class)->name('accounts.transfer');
    Route::get('/accounts/{account}', TransactionHistory::class)->name('accounts.history');
    Route::get('/reports/day-book', DayBookReport::class)->name('reports.daybook');
    Route::get('/reports/supplier-dues', SupplierDuesReport::class)->name('reports.supplier-dues');
    Route::get('/reports/customer-dues', CustomerDuesReport::class)->name('reports.customer-dues');
    Route::get('/reports/sales', SalesReport::class)->name('reports.sales');
    Route::get('/reports/stock', StockReport::class)->name('reports.stock');
    Route::get('/reports/profit-summary', ProfitSummary::class)->name('reports.profit-summary');
    Route::get('/settings/roles', RolesList::class)->name('settings.roles.index');
    Route::get('/settings/roles/{role}/edit', RolePermissionsForm::class)->name('settings.roles.edit');
    Route::get('/settings/audit-trail', AuditTrail::class)->name('settings.audit-trail');
    Route::get('/settings/users', UsersList::class)->name('settings.users.index');
    Route::get('/settings/users/create', UserForm::class)->name('settings.users.create');
    Route::get('/settings/users/{user}/edit', UserForm::class)->name('settings.users.edit');

    Route::get('/settings/dashboard-widgets', DashboardWidgetsForm::class)
        ->middleware('can:manage dashboard widgets')
        ->name('settings.dashboard-widgets');

    Route::get('/pdf-test', function () {
        $companySettings = \App\Models\CompanySettings::first();
        return \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.test', compact('companySettings'))
            ->stream('test.pdf');
    });

    Route::get('/pos/day-end/{dayEnd}/slip', function (\App\Models\DayEndReconciliation $dayEnd) {
        $user = auth()->user();
        abort_unless(
            $user->can('view day-end history')
                || ($dayEnd->cashier_id === $user->id && $user->can('perform day-end')),
            403
        );
        $dayEnd->load('cashier');
        $summary = $dayEnd->salesSummary();
        // Older records used a different formula; show the breakdown only when it adds up.
        $drawer = \App\Models\DayEndReconciliation::drawer($dayEnd->business_date->format('Y-m-d'), $dayEnd->created_at);
        $lines = abs($drawer['expected'] - (float) $dayEnd->expected_cash) < 0.01 ? $drawer['lines'] : [];
        $companySettings = \App\Models\CompanySettings::first();
        return view('pos.day-end-slip', compact('dayEnd', 'summary', 'lines', 'companySettings'));
    })->name('pos.dayend.slip');

    Route::get('/pos/sales/{sale}/receipt', function (PosSale $sale) {
        $sale->load(['customer', 'cashier', 'items.item', 'accountTransactions.account']);
        $companySettings = \App\Models\CompanySettings::first();
        return view('pos.receipt', compact('sale', 'companySettings'));
    })->middleware('can:view sales')->name('pos.sales.receipt');

    Route::get('/pos/sales/{sale}/invoice', function (PosSale $sale) {
        $sale->load(['customer', 'cashier', 'items.item', 'accountTransactions.account']);
        $companySettings = \App\Models\CompanySettings::first();
        return \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.sale-invoice', compact('sale', 'companySettings'))
            ->stream($sale->invoice_no . '.pdf');
    })->middleware('can:view sales')->name('pos.sales.invoice');

    Route::get('/reports/day-book/pdf', function () {
        $fromDate = request('from', now()->toDateString());
        $toDate = request('to', now()->toDateString());

        $query = \App\Models\AccountTransaction::query()
            ->whereDate('created_at', '>=', $fromDate)
            ->whereDate('created_at', '<=', $toDate);

        $transactions = (clone $query)->with(['account', 'createdBy'])->orderBy('created_at')->get();
        $totalIn = (clone $query)->where('direction', 'in')->sum('amount');
        $totalOut = (clone $query)->where('direction', 'out')->sum('amount');
        $companySettings = \App\Models\CompanySettings::first();

        return \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.reports.day-book', compact(
            'transactions', 'totalIn', 'totalOut', 'fromDate', 'toDate', 'companySettings'
        ))->stream("day-book-{$fromDate}-to-{$toDate}.pdf");
    })->middleware('can:view day book report')->name('reports.daybook.pdf');

    Route::get('/reports/supplier-dues/pdf', function () {
        $suppliers = \App\Models\Supplier::where('dues_balance', '>', 0)->orderByDesc('dues_balance')->get();

        $lastActivity = \Illuminate\Support\Facades\DB::table('supplier_ledger_entries')
            ->whereIn('supplier_id', $suppliers->pluck('id'))
            ->selectRaw('supplier_id, MAX(created_at) as last_activity')
            ->groupBy('supplier_id')
            ->pluck('last_activity', 'supplier_id');

        $suppliers->each(fn ($s) => $s->last_activity = $lastActivity[$s->id] ?? null);
        $totalOutstanding = $suppliers->sum('dues_balance');
        $companySettings = \App\Models\CompanySettings::first();

        return \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.reports.supplier-dues', compact(
            'suppliers', 'totalOutstanding', 'companySettings'
        ))->stream('supplier-dues-' . now()->toDateString() . '.pdf');
    })->middleware('can:view supplier dues report')->name('reports.supplier-dues.pdf');

    Route::get('/reports/customer-dues/pdf', function () {
        $customers = \App\Models\Customer::where('dues_balance', '>', 0)->orderByDesc('dues_balance')->get();

        $lastActivity = \Illuminate\Support\Facades\DB::table('customer_ledger_entries')
            ->whereIn('customer_id', $customers->pluck('id'))
            ->selectRaw('customer_id, MAX(created_at) as last_activity')
            ->groupBy('customer_id')
            ->pluck('last_activity', 'customer_id');

        $customers->each(fn ($c) => $c->last_activity = $lastActivity[$c->id] ?? null);
        $totalOutstanding = $customers->sum('dues_balance');
        $companySettings = \App\Models\CompanySettings::first();

        return \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.reports.customer-dues', compact(
            'customers', 'totalOutstanding', 'companySettings'
        ))->stream('customer-dues-' . now()->toDateString() . '.pdf');
    })->middleware('can:view customer dues report')->name('reports.customer-dues.pdf');

    Route::get('/reports/sales/pdf', function () {
        $fromDate = request('from', now()->startOfMonth()->toDateString());
        $toDate = request('to', now()->toDateString());
        $cashierId = request('cashier');

        $query = \App\Models\PosSale::query()
            ->withSum('paymentAllocations', 'amount')
            ->when($fromDate, fn ($q) => $q->whereDate('sale_date', '>=', $fromDate))
            ->when($toDate, fn ($q) => $q->whereDate('sale_date', '<=', $toDate))
            ->when($cashierId, fn ($q) => $q->where('cashier_id', $cashierId));

        $sales = (clone $query)->with(['customer', 'cashier'])->latest('sale_date')->get();

        $sales->each(function ($s) {
            $s->currently_due = max(0, round($s->due_amount - ($s->payment_allocations_sum_amount ?? 0), 2));
        });

        $summary = [
            'count' => $sales->count(),
            'revenue' => (float) $sales->sum('total_amount'),
            'discount' => (float) $sales->sum('discount_amount'),
            'paid' => (float) $sales->sum('paid_amount'),
            'due' => (float) round($sales->sum('currently_due'), 2),
        ];

        $companySettings = \App\Models\CompanySettings::first();

        return \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.reports.sales', compact(
            'sales', 'summary', 'fromDate', 'toDate', 'companySettings'
        ))->stream("sales-report-{$fromDate}-to-{$toDate}.pdf");
    })->middleware('can:view sales report')->name('reports.sales.pdf');

    Route::get('/reports/stock/pdf', function () {
        $categoryId = request('category');
        $lowStockOnly = request('low_stock_only');

        $query = \App\Models\Item::query()
            ->where('is_active', true)
            ->when($categoryId, fn ($q) => $q->where('item_category_id', $categoryId))
            ->when($lowStockOnly, fn ($q) => $q->whereColumn('current_stock', '<=', 'reorder_level'));

        $items = (clone $query)->with(['category', 'unit'])->orderBy('name')->get();

        $summary = [
            'itemCount' => $items->count(),
            'totalUnits' => (int) $items->sum('current_stock'),
            'totalValuation' => (float) $items->sum(fn ($i) => $i->current_stock * $i->cost_price),
            'lowStockCount' => $items->filter(fn ($i) => $i->current_stock <= $i->reorder_level)->count(),
        ];

        $companySettings = \App\Models\CompanySettings::first();

        return \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.reports.stock', compact(
            'items', 'summary', 'companySettings'
        ))->stream('stock-report-' . now()->toDateString() . '.pdf');
    })->middleware('can:view stock report')->name('reports.stock.pdf');

    Route::get('/reports/profit-summary/pdf', function () {
        $fromDate = request('from', now()->startOfMonth()->toDateString());
        $toDate = request('to', now()->toDateString());

        $lines = \App\Models\PosSaleItem::query()
            ->whereHas('sale', function ($q) use ($fromDate, $toDate) {
                $q->whereDate('sale_date', '>=', $fromDate)
                ->whereDate('sale_date', '<=', $toDate)
                ->where('status', '!=', 'returned');
            })
            ->get(['quantity', 'line_total', 'cost_price_at_sale']);

        $revenue = (float) $lines->sum('line_total');
        $untracked = $lines->whereNull('cost_price_at_sale')->count();
        $cogs = (float) $lines->whereNotNull('cost_price_at_sale')->sum(fn ($l) => $l->quantity * $l->cost_price_at_sale);

        $summary = [
            'revenue' => $revenue,
            'cogs' => $cogs,
            'profit' => $revenue - $cogs,
            'margin' => $revenue > 0 ? round((($revenue - $cogs) / $revenue) * 100, 1) : 0,
            'untrackedLines' => $untracked,
        ];

        $companySettings = \App\Models\CompanySettings::first();

        return \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.reports.profit-summary', compact(
            'summary', 'fromDate', 'toDate', 'companySettings'
        ))->stream("profit-summary-{$fromDate}-to-{$toDate}.pdf");
    })->middleware('can:view profit summary')->name('reports.profit-summary.pdf');

    Route::get('/purchasing/grn/{grn}/pdf', function (\App\Models\GoodsReceivedNote $grn) {
        $grn->load(['supplier', 'items.item', 'receivedBy']);
        $companySettings = \App\Models\CompanySettings::first();

        return \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.reports.grn', compact('grn', 'companySettings'))
            ->stream($grn->grn_no . '.pdf');
    })->middleware('can:view grn')->name('purchasing.grn.pdf');

    Route::get('/customers/{customer}/statement', function (\App\Models\Customer $customer) {
        $ledgerEntries = $customer->ledgerEntries()->with('createdBy')->orderBy('created_at')->get();
        $companySettings = \App\Models\CompanySettings::first();

        return \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.reports.customer-statement', compact(
            'customer', 'ledgerEntries', 'companySettings'
        ))->stream('statement-' . str($customer->name)->slug() . '.pdf');
    })->middleware('can:view customer ledger')->name('customers.statement');

    Route::get('/suppliers/{supplier}/statement', function (\App\Models\Supplier $supplier) {
        $ledgerEntries = $supplier->ledgerEntries()->with('createdBy')->orderBy('created_at')->get();
        $companySettings = \App\Models\CompanySettings::first();

        return \Barryvdh\DomPDF\Facade\Pdf::loadView('pdf.reports.supplier-statement', compact(
            'supplier', 'ledgerEntries', 'companySettings'
        ))->stream('statement-' . str($supplier->name)->slug() . '.pdf');
    })->middleware('can:view supplier ledger')->name('suppliers.statement');

    
});