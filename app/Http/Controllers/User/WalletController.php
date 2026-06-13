<?php

namespace App\Http\Controllers\User;

use App\Http\Controllers\Controller;
use App\Models\WalletTransaction;
use App\Services\WalletService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class WalletController extends Controller
{
    public function index(WalletService $walletService)
    {
        $wallet = $walletService->getOrCreateWallet(Auth::user());
        $totalDeposit = (int) $wallet->total_deposit;

        return view('user.wallet.index', compact('wallet', 'totalDeposit'));
    }

    public function storeDeposit(Request $request, WalletService $walletService)
    {
        $request->validate([
            'amount' => ['required', 'integer', 'min:10000', 'max:10000000'],
        ]);

        $bank = config('services.bank');
        if (empty($bank['bin']) || empty($bank['account_no']) || empty($bank['account_name']) || empty($bank['name'])) {
            return back()->withInput()->with('error', 'Chưa cấu hình tài khoản ngân hàng nhận tiền trong .env.');
        }

        $user = Auth::user();
        $wallet = $walletService->getOrCreateWallet($user);

        $transaction = DB::transaction(function () use ($request, $user, $wallet, $bank) {
            $code = $this->generateTransactionCode();

            return WalletTransaction::create([
                'user_id' => $user->id,
                'wallet_id' => $wallet->id,
                'transaction_code' => $code,
                'payment_code' => null,
                'type' => 'deposit',
                'amount' => (int) $request->amount,
                'balance_before' => (int) $wallet->balance,
                'balance_after' => (int) $wallet->balance,
                'payment_gateway' => 'bank_transfer',
                'bank_name' => $bank['name'],
                'bank_account_name' => $bank['account_name'],
                'bank_account_number' => $bank['account_no'],
                'transfer_content' => $code,
                'status' => 'pending',
                'description' => 'Tạo yêu cầu nạp tiền qua VietQR',
                'requested_at' => now(),
                'expired_at' => now()->addMinutes(30),
            ]);
        });

        return redirect()->route('user.wallet.deposit.checkout', $transaction->transaction_code);
    }

    public function checkout(string $transactionCode)
    {
        $transaction = WalletTransaction::where('user_id', Auth::id())
            ->where('transaction_code', $transactionCode)
            ->where('type', 'deposit')
            ->firstOrFail();

        if ($transaction->status === 'success') {
            return redirect()->route('user.wallet.index')->with('success', 'Giao dịch đã được xác nhận.');
        }

        if ($transaction->status === 'pending' && $transaction->expired_at && $transaction->expired_at->isPast()) {
            $transaction->update(['status' => 'expired']);
        }

        $bank = config('services.bank');
        $qrUrl = $this->vietQrUrl($transaction);

        return view('user.wallet.checkout', compact('transaction', 'bank', 'qrUrl'));
    }

    public function downloadQr(string $transactionCode)
    {
        $transaction = WalletTransaction::where('user_id', Auth::id())
            ->where('transaction_code', $transactionCode)
            ->where('type', 'deposit')
            ->firstOrFail();

        return redirect()->away($this->vietQrUrl($transaction));
    }

    public function depositHistory()
    {
        $transactions = WalletTransaction::where('user_id', Auth::id())
            ->whereIn('type', ['deposit', 'promotion'])
            ->latest()
            ->paginate(10);

        return view('user.wallet.history-deposit', compact('transactions'));
    }

    public function paymentHistory()
    {
        $transactions = WalletTransaction::where('user_id', Auth::id())
            ->whereIn('type', ['payment', 'push_post', 'renew_membership', 'buy_membership'])
            ->latest()
            ->paginate(10);

        return view('user.wallet.history-payment', compact('transactions'));
    }

    public function fakeBank(WalletTransaction $transaction)
    {
        return redirect()->route('user.wallet.deposit.checkout', $transaction->transaction_code);
    }

    public function confirmTransfer(WalletTransaction $transaction)
    {
        return redirect()->route('user.wallet.deposit.checkout', $transaction->transaction_code)
            ->with('success', 'Giao dịch đã được tạo. Vui lòng chờ admin xác nhận sau khi chuyển khoản.');
    }

    public function cancelDeposit(WalletTransaction $transaction)
    {
        abort_unless($transaction->user_id === Auth::id(), 403);

        if ($transaction->type !== 'deposit' || $transaction->status !== 'pending') {
            return redirect()->route('user.wallet.index')->with('error', 'Không thể hủy giao dịch này.');
        }

        $transaction->update([
            'status' => 'cancelled',
            'processed_at' => now(),
            'admin_note' => 'Người dùng hủy giao dịch nạp tiền.',
        ]);

        return redirect()->route('user.wallet.index')->with('success', 'Đã hủy giao dịch nạp tiền.');
    }

    private function generateTransactionCode(): string
    {
        do {
            $code = 'THQ101104' . strtoupper(Str::random(6));
        } while (WalletTransaction::where('transaction_code', $code)->exists());

        return $code;
    }

    private function vietQrUrl(WalletTransaction $transaction): string
    {
        $bankBin = config('services.bank.bin');
        $accountNo = config('services.bank.account_no');
        $accountName = config('services.bank.account_name');

        $params = http_build_query([
            'amount' => (int) $transaction->amount,
            'addInfo' => $transaction->transaction_code,
            'accountName' => $accountName,
        ]);

        return "https://img.vietqr.io/image/{$bankBin}-{$accountNo}-compact2.png?{$params}";
    }
}
