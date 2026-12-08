<?php

namespace Database\Seeders;

use App\Models\PaymentAccount;
use Illuminate\Database\Seeder;

class PaymentAccountSeeder extends Seeder
{
    /** Aman dijalankan berulang (updateOrCreate). */
        public function run(): void
    {
        $accounts = [
            [
                'identity' => ['type' => 'bank', 'provider_name' => 'BCA', 'account_number' => '8840-1299-4401'],
                'data' => ['account_name' => 'PT LintasGo', 'is_active' => true],
            ],
            [
                'identity' => ['type' => 'bank', 'provider_name' => 'Mandiri', 'account_number' => '143-00-8899123-4'],
                'data' => ['account_name' => 'PT LintasGo', 'is_active' => true],
            ],
            [
                'identity' => ['type' => 'qris', 'provider_name' => 'QRIS', 'account_number' => 'ID1020268899001'],
                'data' => [
                    'account_name' => 'PT LintasGo Transportasi Nusantara',
                    'merchant_city' => 'Jember',
                    'is_active' => true,
                ],
            ],
        ];

        foreach ($accounts as $account) {
            PaymentAccount::updateOrCreate($account['identity'], $account['data']);
        }
    }
}