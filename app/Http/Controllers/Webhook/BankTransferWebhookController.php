<?php

namespace App\Http\Controllers\Webhook;

use App\Http\Controllers\Controller;
use App\Models\BankWebhookLog;
use App\Models\WalletTransaction;
use App\Services\WalletService;
use Illuminate\Http\Request;

class BankTransferWebhookController extends Controller
{
    public function __invoke(Request $request, WalletService $walletService)
    {
        $expectedToken = config('services.bank_webhook.token');
        if ($expectedToken && !$this->tokenMatches($request, $expectedToken)) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        $payload = $request->all();
        $bankTransactionId = (string) ($payload['bank_transaction_id'] ?? $payload['referenceCode'] ?? $payload['id'] ?? $payload['transaction_id'] ?? '');
        $content = (string) ($payload['code'] ?? $payload['content'] ?? $payload['description'] ?? $payload['transfer_content'] ?? '');
        $amount = (int) ($payload['transferAmount'] ?? $payload['amount'] ?? 0);
        $transferType = (string) ($payload['transferType'] ?? '');
        $accountNumber = (string) ($payload['accountNumber'] ?? '');
        $transactionCode = $this->extractTransactionCode($content);

        $log = BankWebhookLog::create([
            'provider' => (string) ($payload['provider'] ?? 'sepay'),
            'bank_transaction_id' => $bankTransactionId ?: null,
            'transaction_code' => $transactionCode ?: null,
            'amount' => $amount ?: null,
            'status' => 'received',
            'payload' => $payload,
        ]);

        if ($transferType && strtolower($transferType) !== 'in') {
            $log->update(['status' => 'ignored', 'message' => 'Khong phai giao dich tien vao.']);
            return response()->json(['success' => true]);
        }

        if ($accountNumber && config('services.bank.account_no') && $accountNumber !== config('services.bank.account_no')) {
            $log->update(['status' => 'ignored', 'message' => 'So tai khoan nhan khong khop cau hinh.']);
            return response()->json(['success' => true]);
        }

        if (!$transactionCode || !$bankTransactionId || $amount <= 0) {
            $log->update(['status' => 'ignored', 'message' => 'Thieu ma giao dich, ma ngan hang hoac so tien.']);
            return response()->json(['success' => true]);
        }

        $transaction = WalletTransaction::where('transaction_code', $transactionCode)
            ->where('type', 'deposit')
            ->where('status', 'pending')
            ->first();

        if (!$transaction || (int) $transaction->amount !== $amount) {
            $log->update(['status' => 'ignored', 'message' => 'Khong tim thay giao dich pending hoac so tien khong khop.']);
            return response()->json(['success' => true]);
        }

        try {
            $walletService->markDepositSuccess($transaction, $bankTransactionId);
            $log->update(['status' => 'success', 'message' => 'Da cong tien vao vi.']);

            return response()->json(['success' => true]);
        } catch (\Throwable $e) {
            $log->update(['status' => 'failed', 'message' => $e->getMessage()]);
            return response()->json(['success' => false], 422);
        }
    }

    private function tokenMatches(Request $request, string $expectedToken): bool
    {
        $authorization = (string) $request->header('Authorization', '');

        return hash_equals($expectedToken, (string) $request->bearerToken())
            || hash_equals('Apikey ' . $expectedToken, $authorization)
            || hash_equals($expectedToken, (string) $request->header('X-Webhook-Token'));
    }

    private function extractTransactionCode(string $content): string
    {
        preg_match('/THQ101104[0-9A-Z]+|HTV[0-9A-Z]+|NAPTIEN[0-9A-Z]+/i', $content, $matches);

        return strtoupper($matches[0] ?? '');
    }
}
