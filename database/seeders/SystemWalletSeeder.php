<?php

namespace Database\Seeders;

use App\Models\SystemWallet;
use Illuminate\Database\Seeder;

class SystemWalletSeeder extends Seeder
{
    public function run(): void
    {
        $bank = config('services.bank');
        $accountNumber = $bank['account_no'] ?: env('BANK_ACCOUNT_NO');

        if (empty($accountNumber)) {
            return;
        }

        SystemWallet::query()->update([
            'is_active' => false,
        ]);

        SystemWallet::updateOrCreate([
            'account_number' => $accountNumber,
        ], [
            'name' => 'Ví nhận tiền VietQR',
            'bank_name' => $bank['name'] ?: env('BANK_NAME', 'MB Bank'),
            'account_name' => $bank['account_name'] ?: env('BANK_ACCOUNT_NAME'),
            'balance' => 0,
            'is_active' => true,
        ]);
    }
}
