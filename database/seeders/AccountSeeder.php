<?php

namespace Database\Seeders;

use App\Models\Account;
use App\Models\User;
use Illuminate\Database\Seeder;

class AccountSeeder extends Seeder
{
    public function run(): void
    {
        $user = User::query()->firstOrCreate(
            ['id' => 1],
            [
                'name' => 'Test User',
                'email' => 'test@example.com',
                'password' => bcrypt('password'),
            ]
        );

        Account::query()->updateOrCreate(
            ['user_id' => $user->id, 'currency' => 'BTC']
        );

        Account::query()->updateOrCreate(
            ['user_id' => $user->id, 'currency' => 'ETH']
        );

        Account::query()->updateOrCreate(
            ['user_id' => $user->id, 'currency' => 'USDT']
        );

        User::factory()
            ->count(5)
            ->has(Account::factory()->state(['currency' => 'BTC']), 'accounts')
            ->has(Account::factory()->state(['currency' => 'ETH']), 'accounts')
            ->create();
    }
}
