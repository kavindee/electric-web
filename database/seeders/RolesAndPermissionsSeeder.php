<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RolesAndPermissionsSeeder extends Seeder
{
    public function run(): void
    {
        $permissionsByModule = \App\Support\PermissionModules::all();

        foreach ($permissionsByModule as $module => $permissions) {
            foreach ($permissions as $permission) {
                Permission::firstOrCreate(['name' => $permission]);
            }
        }

        $superAdmin = Role::firstOrCreate(['name' => 'Super Admin']);

        $adminManager = Role::firstOrCreate(['name' => 'Admin / Manager']);
        $adminManager->syncPermissions(
            Permission::whereNotIn('name', [
                'manage company settings', 'manage users', 'manage roles',
                'manage dashboard widgets',
            ])->pluck('name')
        );

        $cashier = Role::firstOrCreate(['name' => 'Cashier']);
        $cashier->syncPermissions([
            'access pos', 'view sales', 'initiate return',
            'perform day-end', 'view day-end history',
            'view customers', 'create customers',
            'view customer ledger', 'record customer payment',
        ]);

        $storeKeeper = Role::firstOrCreate(['name' => 'Store Keeper']);
        $storeKeeper->syncPermissions([
            'view items', 'create items', 'edit items', 'adjust stock',
            'view stock history', 'manage categories', 'manage units',
            'view low stock alerts',
            'view suppliers', 'create suppliers', 'edit suppliers',
            'view grn', 'create grn',
            'view stock report',
        ]);

        $accountsOfficer = Role::firstOrCreate(['name' => 'Accounts Officer']);
        $accountsOfficer->syncPermissions([
            'view suppliers', 'record supplier payment', 'view supplier ledger',
            'view customers', 'view customer ledger', 'record customer payment',
            'view accounts', 'view account transactions', 'settle accounts',
            'transfer accounts',
            'view settlement history',
            'view expenses', 'create expenses', 'manage expense categories',
            'view sales report', 'view supplier dues report',
            'view customer dues report', 'view day book report',
        ]);
    }
}