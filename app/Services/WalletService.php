<?php

namespace App\Services;

use App\Models\User;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use Illuminate\Support\Facades\DB;

class WalletService
{
    public function getOrCreateWallet(User $user): Wallet
    {
        return Wallet::firstOrCreate(
            ['user_id' => $user->id],
            [
                'balance' => (int) $user->balance,
                'total_deposit' => (int) WalletTransaction::where('user_id', $user->id)
                    ->where('type', 'deposit')
                    ->where('status', 'success')
                    ->sum('amount'),
            ]
        );
    }

    public function markDepositSuccess(WalletTransaction $transaction, ?string $bankTransactionId = null, ?int $adminId = null): WalletTransaction
    {
        return DB::transaction(function () use ($transaction, $bankTransactionId, $adminId) {
            $lockedTransaction = WalletTransaction::whereKey($transaction->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedTransaction->status !== 'pending') {
                throw new \RuntimeException('Giao dịch không còn ở trạng thái chờ xử lý.');
            }

            if ($bankTransactionId) {
                $duplicated = WalletTransaction::where('bank_transaction_id', $bankTransactionId)
                    ->where('id', '!=', $lockedTransaction->id)
                    ->exists();

                if ($duplicated) {
                    throw new \RuntimeException('Mã giao dịch ngân hàng đã được xử lý trước đó.');
                }
            }

            $user = User::whereKey($lockedTransaction->user_id)
                ->lockForUpdate()
                ->firstOrFail();

            $wallet = Wallet::where('user_id', $user->id)
                ->lockForUpdate()
                ->first();

            if (!$wallet) {
                $wallet = Wallet::create([
                    'user_id' => $user->id,
                    'balance' => (int) $user->balance,
                    'total_deposit' => 0,
                ]);
            }

            $before = (int) $wallet->balance;
            $amount = (int) $lockedTransaction->amount;
            $after = $before + $amount;

            $wallet->update([
                'balance' => $after,
                'total_deposit' => (int) $wallet->total_deposit + $amount,
            ]);

            // Giữ tương thích với phần mua gói/đẩy tin hiện đang đọc users.balance.
            $user->update([
                'balance' => $after,
            ]);

            $lockedTransaction->update([
                'wallet_id' => $wallet->id,
                'status' => 'success',
                'balance_before' => $before,
                'balance_after' => $after,
                'bank_transaction_id' => $bankTransactionId ?: $lockedTransaction->bank_transaction_id,
                'approved_by' => $adminId ?: $lockedTransaction->approved_by,
                'processed_at' => now(),
                'paid_at' => now(),
            ]);

            return $lockedTransaction->fresh(['wallet', 'user']);
        });
    }
}
