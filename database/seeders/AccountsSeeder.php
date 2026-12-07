<?php

namespace Database\Seeders;

use App\Models\Account;
use Illuminate\Database\Seeder;

class AccountsSeeder extends Seeder
{
    public function run(): void
    {
        $accounts = [
            ['name' => 'Cash', 'type' => 'cash', 'is_settlement_target' => false],
            ['name' => 'Bank', 'type' => 'bank', 'is_settlement_target' => true],
            ['name' => 'Card', 'type' => 'card', 'is_settlement_target' => false],
            ['name' => 'Koko', 'type' => 'koko', 'is_settlement_target' => false],
        ];

        foreach ($accounts as $account) {
            Account::firstOrCreate(['type' => $account['type']], $account + ['current_balance' => 0]);
        }
    }
}