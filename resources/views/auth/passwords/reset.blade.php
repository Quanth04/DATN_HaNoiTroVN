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
    </style>

    <div class="auth-page">
        <div class="auth-card">
            <div class="auth-card-header">
                <div class="auth-logo"><span style="color:#ff7b00 !important">HaNoiTro</span><span style="color:#fff !important">VN</span></div>
                <div class="auth-subtitle">Cập nhật mật khẩu mới</div>
            </div>

            <div class="auth-card-body">
                @if ($errors->any())
                    <div class="auth-alert-error">
                        <i class="bi bi-exclamation-circle-fill"></i>
                        {{ $errors->first() }}
                    </div>
                @endif

                <form method="POST" action="{{ route('password.update') }}">
                    @csrf
                    
                    <div class="auth-form-group">
                        <label class="auth-label" for="password">Mật khẩu mới</label>
                        <div class="auth-input-wrap">
                            <i class="bi bi-lock auth-input-icon"></i>
                            <input
                                id="password"
                                type="password"
                                name="password"
                                class="auth-input @error('password') is-invalid @enderror"
                                required
                                autocomplete="new-password"
                            >
                        </div>
                    </div>

                    <div class="auth-form-group">
                        <label class="auth-label" for="password-confirm">Xác nhận mật khẩu mới</label>
                        <div class="auth-input-wrap">
                            <i class="bi bi-lock-fill auth-input-icon"></i>
                            <input
                                id="password-confirm"
                                type="password"
                                name="password_confirmation"
                                class="auth-input"
                                required
                                autocomplete="new-password"
                            >
                        </div>
                    </div>

                    <button type="submit" class="auth-btn-submit">
                        <i class="bi bi-check-circle"></i> Xác nhận & Đổi mật khẩu
                    </button>
                </form>
            </div>
        </div>
    </div>
@endsection
