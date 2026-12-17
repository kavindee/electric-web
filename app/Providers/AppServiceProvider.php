<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Gate;
use Illuminate\Database\Eloquent\Relations\Relation;
use App\Models\CompanySettings;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\Blade;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Registered here (not boot()) so this runs before Spatie's own
        // Gate::before, which otherwise short-circuits with `true` for any
        // role-granted permission before our deny-check ever executes.
        Gate::before(function ($user, $ability) {
            if ($user->hasRole('Super Admin')) {
                return true;
            }

            static $deniedCache = [];

            if (! array_key_exists($user->id, $deniedCache)) {
                $deniedCache[$user->id] = $user->deniedPermissions()->pluck('name')->all();
            }

            if (in_array($ability, $deniedCache[$user->id], true)) {
                return false;
            }

            return null; // fall through to Spatie's role/permission check
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Relation::enforceMorphMap([
            'user' => \App\Models\User::class,
            'grn' => \App\Models\GoodsReceivedNote::class,
            'pos_sale' => \App\Models\PosSale::class,
            'pos_return' => \App\Models\PosReturn::class,
            'stock_adjustment' => \App\Models\StockAdjustment::class,
            'expense' => \App\Models\Expense::class,
            'customer_payment' => \App\Models\CustomerPayment::class,
            'supplier_payment' => \App\Models\SupplierPayment::class,
            'account_settlement' => \App\Models\AccountSettlement::class,
            'supplier' => \App\Models\Supplier::class,
            'customer' => \App\Models\Customer::class,
            'item' => \App\Models\Item::class,
            'company_settings' => \App\Models\CompanySettings::class,
            'unit' => \App\Models\Unit::class,
            'item_category' => \App\Models\ItemCategory::class,
            'account_transfer' => \App\Models\AccountTransfer::class,
            'supplier_ledger_entry' => \App\Models\SupplierLedgerEntry::class,
            'customer_ledger_entry' => \App\Models\CustomerLedgerEntry::class,
            'expense_category' => \App\Models\ExpenseCategory::class,
            'day_end' => \App\Models\DayEndReconciliation::class,
        ]);

        Blade::if('barcodes', fn () => CompanySettings::barcodesEnabled());

        View::composer(['components.layouts.app', 'components.layouts.guest', 'livewire.auth.login'], function ($view) {
            $view->with('companySettings', CompanySettings::first());
        });

        View::composer('components.layouts.app', function ($view) {
            $view->with('pendingReturnsCount', auth()->check() && auth()->user()->can('approve returns')
                ? \App\Models\PosReturn::where('status', 'pending_approval')->count()
                : 0
            );
        });
    }
}