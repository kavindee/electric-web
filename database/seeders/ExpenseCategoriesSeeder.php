<?php

namespace Database\Seeders;

use App\Models\ExpenseCategory;
use Illuminate\Database\Seeder;

class ExpenseCategoriesSeeder extends Seeder
{
    /**
     * Starter list only — fully editable/extendable by Admin via
     * Expenses > Categories. Not a locked-in list; the client should
     * refine this during testing (see SRS Section 9 open item).
     */
    public function run(): void
    {
        $defaults = [
            'Rent',
            'Utilities (Electricity/Water)',
            'Wages / Salaries',
            'Fuel / Transport',
            'Repairs & Maintenance',
            'Office Supplies',
            'Miscellaneous',
        ];

        foreach ($defaults as $name) {
            ExpenseCategory::firstOrCreate(['name' => $name]);
        }
    }
}