@extends('layouts.user.app')

@section('content')
@php
    $presets = [10000, 50000, 100000, 200000, 300000, 500000, 1000000, 1500000, 2000000];
    $defaultAmount = old('amount', 200000);
@endphp
<style>
    .deposit-wrap { max-width: 880px; margin: 0 auto; padding: 18px 0 42px; }
    .deposit-title { display:flex; align-items:center; gap:9px; font-size:1.25rem; font-weight:900; color:#0f172a; margin-bottom:16px; }
    .wallet-summary { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:16px; margin-bottom:26px; }
    .wallet-card { background:#fff; border:1px solid #dbe4ef; border-radius:14px; padding:24px 28px; box-shadow:0 10px 24px rgba(15,23,42,.06); display:flex; justify-content:space-between; align-items:center; }
    .wallet-dot { width:9px; height:9px; border-radius:50%; background:#2563eb; display:inline-block; margin-right:8px; }
    .wallet-label { color:#475569; text-transform:uppercase; letter-spacing:.12em; font-size:.72rem; font-weight:900; }
    .wallet-money { font-size:2rem; font-weight:900; color:#0f172a; margin:8px 0 4px; }
    .wallet-sub { color:#64748b; font-size:.78rem; font-weight:700; }
    .wallet-icon { width:54px; height:54px; border-radius:14px; display:grid; place-items:center; background:#eff6ff; color:#2563eb; font-size:1.35rem; }
    .deposit-panel { background:#fff; border:1px solid #dbe4ef; border-radius:14px; padding:32px 36px; box-shadow:0 12px 30px rgba(15,23,42,.07); }
    .panel-title { font-size:.95rem; text-transform:uppercase; color:#0f172a; font-weight:900; padding-bottom:16px; border-bottom:1px solid #edf2f7; margin-bottom:22px; }
    .amount-label { color:#64748b; font-size:.82rem; font-weight:800; margin-bottom:14px; }
    .amount-grid { display:grid; grid-template-columns:repeat(3,minmax(0,1fr)); gap:14px; margin-bottom:28px; }
    .amount-option { position:relative; display:flex; align-items:center; gap:13px; border:1.5px solid #dbe4ef; border-radius:12px; padding:18px 20px; cursor:pointer; font-weight:900; color:#0f172a; background:#fff; transition:.15s; min-height:62px; }
    .amount-option input { display:none; }
    .fake-radio { width:22px; height:22px; border:2px solid #dbe4ef; border-radius:50%; display:inline-flex; align-items:center; justify-content:center; flex:0 0 auto; }
    .fake-radio:after { content:""; width:10px; height:10px; border-radius:50%; background:#2563eb; opacity:0; }
    .amount-option.active { border-color:#2563eb; background:#f8fbff; }
    .amount-option.active .fake-radio { border-color:#bfdbfe; }
    .amount-option.active .fake-radio:after { opacity:1; }
    .custom-amount { display:none; margin-top:-12px; margin-bottom:24px; }
    .custom-amount input { width:100%; border:1px solid #dbe4ef; border-radius:11px; padding:13px 14px; font-weight:800; }
    .detail-title { font-size:.92rem; font-weight:900; color:#0f172a; text-transform:uppercase; padding-bottom:12px; border-bottom:1px solid #edf2f7; }
    .detail-row { display:flex; justify-content:space-between; gap:14px; padding:17px 0; border-bottom:1px solid #f1f5f9; color:#64748b; font-weight:800; }
    .detail-value { color:#0f172a; text-align:right; }
    .credit-row { border:1px solid #e2e8f0; border-radius:13px; margin:16px 0 28px; padding:18px 20px; display:flex; justify-content:space-between; align-items:center; background:#f8fafc; color:#2563eb; font-weight:900; }
    .credit-row strong { font-size:1.35rem; text-decoration:underline; }
    .submit-btn { width:100%; border:0; border-radius:14px; padding:18px 20px; background:#1d5cff; color:#fff; font-weight:900; text-transform:uppercase; box-shadow:0 12px 26px rgba(29,92,255,.22); }
    @media (max-width: 760px) { .wallet-summary, .amount-grid { grid-template-columns:1fr; } .deposit-panel { padding:22px 18px; } }
</style>

<div class="deposit-wrap">
    <div class="deposit-title"><i class="bi bi-credit-card-2-front text-primary"></i> Nạp tiền</div>

    @if(session('success')) <div class="alert alert-success">{{ session('success') }}</div> @endif
    @if(session('error')) <div class="alert alert-danger">{{ session('error') }}</div> @endif

    <div class="wallet-summary">
        <div class="wallet-card">
            <div>
                <div class="wallet-label"><span class="wallet-dot"></span>Tài khoản chính</div>
                <div class="wallet-money">{{ number_format($wallet->balance, 0, ',', '.') }} <span style="font-size:1rem">đ</span></div>
                <div class="wallet-sub">Tổng nạp: {{ number_format($totalDeposit, 0, ',', '.') }} đ</div>
            </div>
            <div class="wallet-icon"><i class="bi bi-wallet2"></i></div>
        </div>
        <div class="wallet-card">
            <div>
                <div class="wallet-label"><span class="wallet-dot" style="background:#ff6500"></span>Tài khoản khuyến mãi</div>
                <div class="wallet-money">0 <span style="font-size:1rem">đ</span></div>
                <div class="wallet-sub">Đã nhận: 0 đ</div>
            </div>
            <div class="wallet-icon" style="background:#fff7ed;color:#ff6500"><i class="bi bi-percent"></i></div>
        </div>
    </div>

    <form method="POST" action="{{ route('user.wallet.deposit.store') }}" class="deposit-panel" id="depositForm">
        @csrf
        <div class="panel-title">Nạp tiền</div>
        <div class="amount-label">Chọn nhanh số tiền nạp:</div>
        <div class="amount-grid">
            @foreach($presets as $amount)
                <label class="amount-option" data-amount="{{ $amount }}">
                    <input type="radio" name="amount_choice" value="{{ $amount }}" {{ (int)$defaultAmount === $amount ? 'checked' : '' }}>
                    <span class="fake-radio"></span>
                    <span>{{ number_format($amount, 0, ',', '.') }} đ</span>
                </label>
            @endforeach
            <label class="amount-option" data-custom="1">
                <input type="radio" name="amount_choice" value="custom" {{ !in_array((int)$defaultAmount, $presets, true) ? 'checked' : '' }}>
                <span class="fake-radio"></span>
                <span>Số khác</span>
            </label>
        </div>

        <div class="custom-amount" id="customAmountWrap">
            <input type="number" min="10000" max="10000000" step="1000" id="customAmount" placeholder="Nhập số tiền muốn nạp">
        </div>
        <input type="hidden" name="amount" id="amountInput" value="{{ $defaultAmount }}">
        @error('amount') <div class="text-danger small mb-3">{{ $message }}</div> @enderror

        <div class="detail-title">Chi tiết giao dịch</div>
        <div class="detail-row">
            <span>Nạp vào tài khoản:</span>
            <span class="detail-value">{{ auth()->user()->name }}</span>
        </div>
        <div class="detail-row">
            <span>Số tiền thanh toán:</span>
            <span class="detail-value" id="payAmountText"></span>
        </div>
        <div class="credit-row">
            <span><i class="bi bi-plus-circle me-2"></i>Số tiền cộng vào ví</span>
            <strong id="creditAmountText"></strong>
        </div>

        <button class="submit-btn" type="submit">Chuyển tiền</button>
        <div class="text-center mt-3" style="font-size:.72rem;color:#64748b;font-weight:700">
            <i class="bi bi-info-circle"></i> Phí thanh toán có thể thay đổi tùy thuộc vào phương thức bạn chọn ở bước tiếp theo.
        </div>
    </form>
</div>

<script>
    const amountOptions = document.querySelectorAll('.amount-option');
    const amountInput = document.getElementById('amountInput');
    const customAmountWrap = document.getElementById('customAmountWrap');
    const customAmount = document.getElementById('customAmount');
    const payAmountText = document.getElementById('payAmountText');
    const creditAmountText = document.getElementById('creditAmountText');

    function formatMoney(value) {
        return new Intl.NumberFormat('vi-VN').format(Number(value || 0)) + ' đ';
    }

    function setAmount(value, isCustom = false) {
        const amount = Math.max(0, Number(value || 0));
        amountInput.value = amount;
        payAmountText.textContent = formatMoney(amount);
        creditAmountText.textContent = formatMoney(amount);
        customAmountWrap.style.display = isCustom ? 'block' : 'none';
    }

    amountOptions.forEach(option => {
        const input = option.querySelector('input');
        option.addEventListener('click', () => {
            amountOptions.forEach(item => item.classList.remove('active'));
            option.classList.add('active');
            input.checked = true;

            if (option.dataset.custom) {
                setAmount(customAmount.value || 10000, true);
                customAmount.focus();
            } else {
                setAmount(option.dataset.amount, false);
            }
        });

        if (input.checked) {
            option.classList.add('active');
            setAmount(option.dataset.custom ? (customAmount.value || amountInput.value) : option.dataset.amount, !!option.dataset.custom);
        }
    });

    customAmount?.addEventListener('input', () => setAmount(customAmount.value, true));
</script>
@endsection
