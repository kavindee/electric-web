<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

/**
 * Wipes the shop's business data while keeping its setup (company settings,
 * users, roles, accounts and expense categories). This cannot be undone.
 */
class DataResetService
{
    /** Emptied, in this order: rows that point at other rows come first. */
    public const TABLES = [
        'supplier_payment_allocations',
        'customer_payment_allocations',
        'pos_return_items',
        'pos_returns',
        'pos_sale_items',
        'pos_sales',
        'grn_items',
        'goods_received_notes',
        'stock_movements',
        'customer_ledger_entries',
        'supplier_ledger_entries',
        'account_transactions',
        'account_settlements',
        'account_transfers',
        'expenses',
        'day_end_reconciliations',
        'items',
        'item_categories',
        'units',
        'customers',
        'suppliers',
        'activity_logs',
    ];

    public function reset(): void
    {
        DB::transaction(function () {
            foreach (self::TABLES as $table) {
                DB::table($table)->delete();
            }

            DB::table('accounts')->update(['current_balance' => 0, 'updated_at' => now()]);
        });

        $this->restartNumbering();
    }

    /**
     * Invoice, GRN and return numbers come from the row ID, so restart the
     * counters. Done after the transaction: MySQL commits on ALTER TABLE.
     */
    private function restartNumbering(): void
    {
        $driver = DB::getDriverName();

        foreach (self::TABLES as $table) {
            if (in_array($driver, ['mysql', 'mariadb'], true)) {
                DB::statement("ALTER TABLE `{$table}` AUTO_INCREMENT = 1");
            } elseif ($driver === 'sqlite') {
                DB::delete('DELETE FROM sqlite_sequence WHERE name = ?', [$table]);
            }
        }
    }
}
