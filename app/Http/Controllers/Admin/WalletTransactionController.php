<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\WalletTransaction;
use App\Services\WalletService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class WalletTransactionController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->input('status', 'pending');

        $transactions = WalletTransaction::with(['user', 'wallet'])
            ->where('type', 'deposit')
            ->when($status !== 'all', fn($query) => $query->where('status', $status))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('admin.wallet_transactions.index', compact('transactions', 'status'));
    }

    public function confirm(WalletTransaction $transaction, WalletService $walletService)
    {
        if ($transaction->type !== 'deposit') {
            abort(404);
        }

        try {
            $walletService->markDepositSuccess($transaction, null, Auth::id());

            return back()->with('success', 'Đã xác nhận giao dịch và cộng tiền vào ví.');
        } catch (\RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        } catch (\Throwable $e) {
            report($e);
            return back()->with('error', 'Không thể xác nhận giao dịch lúc này.');
        }
    }

    public function reject(WalletTransaction $transaction)
    {
        if ($transaction->type !== 'deposit') {
            abort(404);
        }

        if ($transaction->status !== 'pending') {
            return back()->with('error', 'Chỉ có thể từ chối giao dịch đang chờ xử lý.');
        }

        $transaction->update([
            'status' => 'failed',
            'processed_at' => now(),
            'approved_by' => Auth::id(),
            'admin_note' => 'Admin từ chối giao dịch nạp tiền.',
        ]);

        return back()->with('success', 'Đã từ chối giao dịch.');
    }
}
