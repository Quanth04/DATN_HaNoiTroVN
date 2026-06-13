@extends('layouts.frontend.app')

@section('content')
    <style>
        .auth-page {
            min-height: calc(100vh - 60px);
            background: var(--bg);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 32px 16px;
        }

        .auth-card {
            background: var(--surface);
            border-radius: var(--radius);
            border: 1.5px solid var(--border);
            box-shadow: var(--shadow);
            width: 100%;
            max-width: 420px;
            overflow: hidden;
        }

        .auth-card-header {
            background: linear-gradient(135deg, #0f1e4a 0%, #0d2b6e 50%, #0d6efd 100%);
            padding: 28px 32px 24px;
            text-align: center;
            position: relative;
        }

        .auth-card-header::after {
            content: '';
            position: absolute;
            bottom: 0;
            left: 0;
            right: 0;
            height: 2px;
            background: linear-gradient(90deg, transparent, var(--gold), transparent);
        }

        .auth-logo {
            font-family: 'Sora', sans-serif;
            font-size: 1.3rem;
            font-weight: 800;
            color: #fff;
            margin-bottom: 6px;
            letter-spacing: -.5px;
        }

        .auth-logo span {
            color: var(--gold);
        }

        .auth-subtitle {
            font-size: .78rem;
            color: rgba(255, 255, 255, .65);
        }

        .auth-card-body {
            padding: 28px 32px 32px;
        }

        .auth-alert-success {
            background: #ecfdf5;
            border: 1.5px solid #a7f3d0;
            border-radius: var(--radius-sm);
            padding: 10px 14px;
            font-size: .78rem;
            color: #047857;
            margin-bottom: 16px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .auth-alert-error {
            background: #fff1f2;
            border: 1.5px solid #fecdd3;
            border-radius: var(--radius-sm);
            padding: 10px 14px;
            font-size: .78rem;
            color: #be123c;
            margin-bottom: 16px;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .auth-form-group {
            margin-bottom: 18px;
        }

        .auth-label {
            display: block;
            font-size: .78rem;
            font-weight: 700;
            color: var(--muted);
            margin-bottom: 6px;
            letter-spacing: .02em;
        }

        .auth-input-wrap {
            position: relative;
        }

        .auth-input-icon {
            position: absolute;
            left: 12px;
            top: 50%;
            transform: translateY(-50%);
            color: #94a3b8;
            font-size: .9rem;
        }

        .auth-input {
            width: 100%;
            padding: 11px 12px 11px 36px;
            border: 1.5px solid var(--border);
            border-radius: var(--radius-sm);
            font-size: .88rem;
            color: var(--text);
            background: #fff;
            transition: all .2s;
        }

        .auth-input:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(13, 110, 253, .15);
        }

        .auth-invalid {
            display: block;
            font-size: .72rem;
            color: #e11d48;
            margin-top: 6px;
            font-weight: 500;
        }

        .auth-btn-submit {
            width: 100%;
            padding: 12px;
            background: var(--primary);
            color: #fff;
            border: none;
            border-radius: var(--radius-sm);
            font-family: 'Be Vietnam Pro', sans-serif;
            font-size: .88rem;
            font-weight: 700;
            cursor: pointer;
            transition: background .18s, transform .1s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            margin-top: 6px;
        }

        .auth-btn-submit:hover {
            background: var(--primary-dark);
            transform: translateY(-1px);
        }

        .auth-back-link {
            display: block;
            text-align: center;
            margin-top: 20px;
            font-size: .8rem;
            color: var(--primary);
            text-decoration: none;
            font-weight: 600;
        }

        .auth-back-link:hover {
            text-decoration: underline;
        }
    </style>

    <div class="auth-page">
        <div class="auth-card">
            {{-- Header --}}
            <div class="auth-card-header">
                <div class="auth-logo"><span style="color:#ff7b00 !important">HaNoiTro</span><span style="color:#fff !important">VN</span></div>
                <div class="auth-subtitle">Khôi phục mật khẩu tài khoản</div>
            </div>

            {{-- Body --}}
            <div class="auth-card-body">
                @if (session('status'))
                    <div class="auth-alert-success">
                        <i class="bi bi-check-circle-fill"></i>
                        {{ session('status') }}
                    </div>
                @endif

                @if ($errors->any())
                    <div class="auth-alert-error">
                        <i class="bi bi-exclamation-circle-fill"></i>
                        {{ $errors->first() }}
                    </div>
                @endif

                <form method="POST" action="{{ route('password.otp.verify') }}">
                    @csrf
                    <div class="auth-form-group">
                        <label class="auth-label" for="email">Email đã đăng ký</label>
                        <div style="display: flex; gap: 10px;">
                            <div class="auth-input-wrap" style="flex: 1;">
                                <i class="bi bi-envelope auth-input-icon"></i>
                                <input
                                    id="email"
                                    type="email"
                                    name="email"
                                    class="auth-input @error('email') is-invalid @enderror"
                                    value="{{ old('email') }}"
                                    placeholder="Nhập địa chỉ email..."
                                    required
                                    autofocus
                                    autocomplete="email"
                                >
                            </div>
                            <button type="button" id="sendOtpBtn" class="auth-btn-submit" style="width: auto; margin-top: 0; padding: 0 16px;">
                                <i class="bi bi-send"></i> Gửi OTP
                            </button>
                        </div>
                        <div id="countdown" style="font-size: 0.8rem; color: var(--primary); margin-top: 8px; font-weight: 600;"></div>
                    </div>

                    <div class="auth-form-group">
                        <label class="auth-label" for="otp">Mã OTP</label>
                        <div class="auth-input-wrap">
                            <i class="bi bi-shield-lock auth-input-icon"></i>
                            <input
                                id="otp"
                                type="text"
                                name="otp"
                                class="auth-input @error('otp') is-invalid @enderror"
                                placeholder="Nhập mã OTP 6 chữ số..."
                                required
                                maxlength="6"
                                inputmode="numeric"
                            >
                        </div>
                    </div>

                    <button type="submit" class="auth-btn-submit">
                        <i class="bi bi-check2-circle"></i> Xác nhận OTP
                    </button>
                </form>

                <script>
                    document.addEventListener('DOMContentLoaded', () => {
                        let timeLeft = 0;
                        let timer;
                        const btn = document.getElementById('sendOtpBtn');
                        const countdownEl = document.getElementById('countdown');

                        btn.addEventListener('click', () => {
                            const emailInput = document.getElementById('email');
                            const email = emailInput.value.trim();

                            if (!email) {
                                emailInput.focus();
                                showMessage('Vui lòng nhập email!', true);
                                return;
                            }
                            if (timeLeft > 0) return;

                            btn.disabled = true;
                            btn.innerHTML = '<span class="spinner-border spinner-border-sm" role="status"></span>...';

                            fetch("{{ route('password.email') }}", {
                                method: 'POST',
                                headers: {
                                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                                    'Content-Type': 'application/json',
                                    'Accept': 'application/json'
                                },
                                body: JSON.stringify({ email })
                            })
                            .then(res => res.json().then(data => ({ status: res.status, ok: res.ok, body: data })))
                            .then(res => {
                                if (res.ok) {
                                    btn.innerHTML = '<i class="bi bi-check2"></i> Đã gửi';
                                    showMessage(res.body.message || 'OTP đã được gửi đến email của bạn', false);
                                    timeLeft = 300;
                                    timer = setInterval(() => {
                                        timeLeft--;
                                        const m = String(Math.floor(timeLeft / 60)).padStart(2, '0');
                                        const s = String(timeLeft % 60).padStart(2, '0');
                                        countdownEl.innerHTML = `<i class="bi bi-clock"></i> Gửi lại sau ${m}:${s}`;
                                        if (timeLeft <= 0) {
                                            clearInterval(timer);
                                            countdownEl.innerHTML = '';
                                            countdownEl.style.color = 'var(--primary)';
                                            btn.disabled = false;
                                            btn.innerHTML = '<i class="bi bi-send"></i> Gửi OTP';
                                        }
                                    }, 1000);
                                } else {
                                    showMessage(res.body.message || res.body.errors?.email?.[0] || 'Có lỗi xảy ra', true);
                                    btn.disabled = false;
                                    btn.innerHTML = '<i class="bi bi-send"></i> Gửi OTP';
                                }
                            })
                            .catch(() => {
                                showMessage('Lỗi kết nối!', true);
                                btn.disabled = false;
                                btn.innerHTML = '<i class="bi bi-send"></i> Gửi OTP';
                            });
                        });

                        function showMessage(msg, isError) {
                            countdownEl.style.color = isError ? '#e02424' : '#047857';
                            countdownEl.innerHTML = msg;
                            if (isError) {
                                setTimeout(() => { countdownEl.innerHTML = ''; countdownEl.style.color = 'var(--primary)'; }, 3000);
                            }
                        }
                    });
                </script>
                <a href="{{ route('login') }}" class="auth-back-link"><i class="bi bi-arrow-left"></i> Quay lại Đăng nhập</a>
            </div>
        </div>
    </div>
@endsection
