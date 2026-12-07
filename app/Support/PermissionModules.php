<?php

namespace App\Support;

class PermissionModules
{
    /**
     * Single source of truth for how permissions group into modules.
     * Used by RolesAndPermissionsSeeder AND the Role/User permission
     * editing screens — keep these in sync by only editing here.
     */
    public static function all(): array
    {
        return [
            'Inventory' => [
                'view items', 'create items', 'edit items', 'delete items', 'adjust stock',
                'import items',
                'view stock history',
                'manage categories', 'delete categories', 'import categories',
                'manage units', 'delete units', 'import units',
                'view low stock alerts',
            ],
            'Suppliers & Purchasing' => [
                'view suppliers', 'create suppliers', 'edit suppliers', 'delete suppliers',
                'import suppliers',
                'view supplier ledger', 'record supplier payment',
                'view grn', 'create grn',
            ],
            'Customers' => [
                'view customers', 'create customers', 'edit customers', 'delete customers',
                'view customer ledger', 'record customer payment',
            ],
            'Cashier / POS' => [
                'access pos', 'view sales', 'initiate return',
                'approve returns', 'perform day-end', 'view day-end history',
                'override sale price',
            ],
            'Money & Accounts' => [
                'view accounts', 'view account transactions', 'settle accounts',
                'transfer accounts',
                'view settlement history', 'view expenses', 'create expenses',
                'manage expense categories',
            ],
            'Reports' => [
                'view sales report', 'view stock report', 'view profit summary',
                'view supplier dues report', 'view customer dues report',
                'view day book report',
            ],
            'Settings' => [
                'manage company settings', 'manage users', 'manage roles', 'view audit trail',
                'manage dashboard widgets',
            ],
        ];
    }
}