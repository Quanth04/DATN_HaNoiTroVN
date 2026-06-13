@extends('layouts.user.app')

@section('content')
<style>
    .checkout-wrap { max-width: 1010px; margin: 0 auto; padding: 18px 0 44px; }
    .warn-box { background:#fff1f2; color:#e11d48; border:1px solid #fecdd3; border-radius:13px; text-align:center; padding:18px 20px; font-weight:800; font-style:italic; margin-bottom:18px; }
    .checkout-card { background:#fff; border:1px solid #dbe4ef; border-radius:15px; box-shadow:0 14px 34px rgba(15,23,42,.08); overflow:hidden; }
    .qr-section { text-align:center; padding:38px 24px 34px; }
    .qr-title { text-transform:uppercase; font-size:1.25rem; font-weight:900; color:#0f172a; margin-bottom:10px; }
    .qr-sub { color:#64748b; font-weight:700; margin-bottom:28px; }
    .qr-img { width:330px; max-width:100%; border:4px solid #2f7cff; border-radius:24px; box-shadow:0 18px 40px rgba(15,23,42,.12); }
    .qr-amount { font-size:1.9rem; font-weight:900; color:#0f172a; margin:28px 0 16px; }
    .bank-info { color:#475569; font-size:.83rem; line-height:1.9; }
    .qr-download { display:inline-flex; align-items:center; gap:8px; margin-top:26px; border:1px solid #dbe4ef; border-radius:12px; padding:13px 24px; text-decoration:none; color:#0f172a; font-weight:800; background:#f8fafc; }
    .or-line { display:flex; align-items:center; gap:18px; padding:24px 90px; color:#475569; font-weight:900; text-transform:uppercase; }
    .or-line:before, .or-line:after { content:""; height:1px; background:#dbe4ef; flex:1; }
    .manual-section { padding:30px 24px 42px; text-align:center; }
    .manual-title { text-transform:uppercase; font-size:1.2rem; font-weight:900; color:#0f172a; margin-bottom:28px; }
    .manual-table { max-width:760px; margin:0 auto; border:1px solid #e2e8f0; border-radius:13px; overflow:hidden; text-align:left; }
    .manual-row { display:grid; grid-template-columns:180px 1fr 120px; align-items:center; gap:14px; padding:16px 18px; border-bottom:1px solid #edf2f7; }
    .manual-row:last-child { border-bottom:0; }
    .manual-label { color:#64748b; font-weight:700; }
    .manual-value { color:#0f172a; font-weight:900; overflow-wrap:anywhere; }
    .copy-btn { border:1px solid #bbf7d0; background:#ecfdf5; color:#059669; border-radius:8px; padding:9px 11px; font-weight:800; }
    .note-box { max-width:760px; margin:18px auto 0; background:#fff7ed; border:1px solid #fed7aa; color:#9a3412; border-radius:12px; padding:15px 18px; font-weight:800; }
    @media (max-width: 720px) { .or-line { padding:20px; } .manual-row { grid-template-columns:1fr; } .copy-btn { width:max-content; } }
</style>

<div class="checkout-wrap">
    @if(session('success')) <div class="alert alert-success">{{ session('success') }}</div> @endif
    @if(session('error')) <div class="alert alert-danger">{{ session('error') }}</div> @endif

    <div class="warn-box">Quý khách vui lòng không tắt trình duyệt cho đến khi nhận được kết quả giao dịch trên website. Xin cảm ơn!</div>

    <div class="checkout-card">
        <div class="qr-section">
            <div class="qr-title">Quét mã QR để chuyển khoản</div>
            <div class="qr-sub">Dùng ứng dụng ngân hàng, ví điện tử có chức năng QRCode để quét mã</div>
            <img src="{{ $qrUrl }}" alt="VietQR {{ $transaction->transaction_code }}" class="qr-img">
            <div class="qr-amount">{{ number_format($transaction->amount, 0, ',', '.') }} đ</div>
            <div class="bank-info">
                <div>{{ $bank['name'] }}</div>
                <div>Chủ TK: <strong>{{ $bank['account_name'] }}</strong></div>
                <div>Số TK: <strong>{{ $bank['account_no'] }}</strong></div>
            </div>
            <a class="qr-download" href="{{ route('user.wallet.deposit.qr-download', $transaction->transaction_code) }}" target="_blank">
                <i class="bi bi-download"></i> Tải xuống mã QR
            </a>
        </div>

        <div class="or-line">Hoặc</div>

        <div class="manual-section">
            <div class="manual-title">Chuyển khoản thủ công</div>
            <div class="manual-table">
                @foreach([
                    'Ngân hàng' => $bank['name'],
                    'Chủ tài khoản' => $bank['account_name'],
                    'Số tài khoản' => $bank['account_no'],
                    'Số tiền' => number_format($transaction->amount, 0, ',', '.') . ' đ',
                    'Nội dung' => $transaction->transaction_code,
                ] as $label => $value)
                    <div class="manual-row">
                        <div class="manual-label">{{ $label }}:</div>
                        <div class="manual-value">{{ $value }}</div>
                        <button type="button" class="copy-btn" data-copy="{{ $value }}">
                            <i class="bi bi-copy"></i> Sao chép
                        </button>
                    </div>
                @endforeach
            </div>
            <div class="note-box">
                Lưu ý: Nhập chính xác nội dung <span style="color:red">{{ $transaction->transaction_code }}</span> khi chuyển khoản
            </div>

            <form method="POST" action="{{ route('user.wallet.fake.confirm', $transaction) }}" class="mt-4">
                @csrf
                <button class="btn btn-primary rounded-pill px-4 fw-bold" type="submit">
                    Tôi đã chuyển khoản, chờ admin xác nhận
                </button>
                <a href="{{ route('user.wallet.index') }}" class="btn btn-light border rounded-pill px-4 ms-2">Quay lại</a>
            </form>
        </div>
    </div>
</div>

<script>
    document.querySelectorAll('[data-copy]').forEach(button => {
        button.addEventListener('click', async () => {
            await navigator.clipboard.writeText(button.dataset.copy);
            const old = button.innerHTML;
            button.innerHTML = '<i class="bi bi-check2"></i> Đã copy';
            setTimeout(() => button.innerHTML = old, 1200);
        });
    });
</script>
@endsection
