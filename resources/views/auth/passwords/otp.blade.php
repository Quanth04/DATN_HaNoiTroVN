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
            text-align: center;
        }

        .auth-input-wrap {
            position: relative;
        }

        .auth-input {
            width: 100%;
            padding: 12px;
            border: 1.5px solid var(--border);
            border-radius: var(--radius-sm);
            font-size: 1.5rem;
            text-align: center;
            letter-spacing: 4px;
            font-weight: bold;
            color: var(--text);
            background: #fff;
            transition: all .2s;
        }

        .auth-input:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 3px rgba(13, 110, 253, .15);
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

        .auth-resend {
            display: block;
            text-align: center;
            margin-top: 20px;
            font-size: .8rem;
            color: var(--muted);
        }

        .auth-resend a {
            color: var(--primary);
            font-weight: 600;
            text-decoration: none;
        }

        .auth-resend a:hover {
            text-decoration: underline;
        }
    </style>

    <div class="auth-page">
        <div class="auth-card">
            <div class="auth-card-header">
                <div class="auth-logo"><span style="color:#ff7b00 !important">HaNoiTro</span><span style="color:#fff !important">VN</span></div>
                <div class="auth-subtitle">Xác thực mã OTP</div>
            </div>

            <div class="auth-card-body">
                @if (session('success'))
                    <div class="auth-alert-success">
                        <i class="bi bi-check-circle-fill"></i>
                        {{ session('success') }}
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
                        <label class="auth-label" for="otp">Nhập mã 6 số được gửi về email {{ session('reset_password_email') }}</label>
                        <div class="auth-input-wrap">
                            <input
                                id="otp"
                                type="text"
                                name="otp"
                                class="auth-input @error('otp') is-invalid @enderror"
                                value="{{ old('otp') }}"
                                placeholder="------"
                                maxlength="6"
                                required
                                autofocus
                            >
                        </div>
                    </div>
                    <button type="submit" class="auth-btn-submit">
                        <i class="bi bi-shield-check"></i> Xác thực
                    </button>
                </form>

                <div class="auth-resend">
                    Không nhận được mã? <a href="{{ route('password.request') }}">Thử lại</a>
                </div>
            </div>
        </div>
    </div>
@endsection
