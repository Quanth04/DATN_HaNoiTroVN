@extends('layouts.user.app')

@section('content')
<style>
    .store-wrap { padding: 10px 0 42px; }
    .store-head { display:flex; align-items:center; justify-content:space-between; gap:12px; margin-bottom:22px; }
    .store-title { font-size:1.35rem; font-weight:800; color:#0f172a; letter-spacing:.01em; }
    .store-balance { display:flex; gap:10px; flex-wrap:wrap; font-size:.82rem; color:#475569; }
    .store-pill { background:#fff; border:1px solid #e2e8f0; border-radius:999px; padding:8px 13px; box-shadow:0 8px 22px rgba(15,23,42,.05); }
    .store-tabs { display:grid; grid-template-columns:repeat(3,1fr); background:#eaf0f8; border:1px solid #dbe4ef; border-radius:14px; padding:6px; margin-bottom:34px; gap:6px; }
    .store-tab { border:0; border-radius:10px; background:transparent; color:#64748b; font-weight:700; font-size:.78rem; padding:13px 10px; text-align:center; text-decoration:none; }
    .store-tab.active { background:#fff; color:#0f172a; box-shadow:0 12px 24px rgba(15,23,42,.09); }
    .store-section { display:none; }
    .store-section.active { display:block; }
    .section-kicker { display:flex; align-items:center; gap:10px; color:#0f172a; font-weight:800; letter-spacing:.09em; text-transform:uppercase; font-size:.88rem; margin:18px 0 24px; }
    .section-kicker:before { content:""; width:38px; height:1px; background:#dbe4ef; }
    .section-note { color:#ff2d55; font-weight:700; font-size:.78rem; margin:16px 0 34px; }
    .package-grid { display:grid; grid-template-columns:repeat(3,minmax(0,1fr)); gap:22px; }
    .package-grid.hot { grid-template-columns:repeat(4,minmax(0,1fr)); }
    .package-card { position:relative; min-height:260px; background:#fff; border:1px solid #e2e8f0; border-left:4px solid var(--pkg-color,#ff6500); border-radius:18px; padding:26px 26px 22px; box-shadow:0 12px 28px rgba(15,23,42,.06); display:flex; flex-direction:column; gap:16px; }
    .package-card.hot { min-height:520px; }
    .package-card.push { min-height:300px; }
    .package-card.combo { border-left:0; background:linear-gradient(160deg,var(--pkg-bg,#e5fff3),#fff); }
    .package-badge { position:absolute; top:22px; right:22px; background:#fff; border-radius:999px; padding:7px 16px; font-size:.68rem; font-weight:800; color:#64748b; text-transform:uppercase; letter-spacing:.08em; }
    .package-name { color:#0f172a; font-size:.95rem; font-weight:800; text-transform:uppercase; letter-spacing:.04em; }
    .package-desc { color:#475569; font-size:.78rem; font-weight:700; line-height:1.7; min-height:42px; }
    .package-price { color:#ff6500; font-size:2rem; line-height:1; font-weight:900; letter-spacing:-.04em; }
    .package-card.hot .package-price, .package-card.push .package-price { color:#0f172a; font-size:1.5rem; }
    .package-old { color:#64748b; text-decoration:line-through; font-weight:800; font-size:.82rem; }
    .unit-price { color:#059669; background:#ecfdf5; border-radius:7px; padding:4px 8px; width:max-content; font-size:.68rem; font-weight:700; }
    .feature-list { display:flex; flex-direction:column; gap:12px; margin:2px 0 4px; }
    .package-card.hot .feature-list { flex:1; }
    .feature-row { display:flex; justify-content:space-between; gap:12px; color:#475569; font-size:.78rem; font-weight:700; line-height:1.45; }
    .feature-row:before { content:""; width:6px; height:6px; border-radius:50%; background:#10b981; margin-top:7px; flex:0 0 auto; }
    .feature-row span { flex:1; }
    .package-form { margin-top:auto; }
    .btn-buy { border:0; border-radius:10px; padding:12px 18px; font-size:.78rem; font-weight:900; color:#fff; background:var(--pkg-color,#ff6500); text-transform:uppercase; }
    .btn-buy:hover { filter:brightness(1.04); }
    .hot-picker { max-width:620px; margin:0 auto 26px; }
    .hot-picker label { display:block; color:#64748b; text-transform:uppercase; font-size:.75rem; font-weight:800; margin-bottom:10px; }
    .hot-picker select { width:100%; border:1px solid #dbe4ef; border-radius:9px; padding:12px 14px; color:#0f172a; background:#fff; }
    .apply-credit { margin:10px auto 30px; max-width:620px; display:flex; gap:10px; align-items:center; justify-content:space-between; background:#fff; border:1px dashed #cbd5e1; border-radius:12px; padding:12px 14px; color:#475569; font-size:.82rem; }
    .apply-credit button { border:0; border-radius:9px; padding:9px 13px; background:#0f766e; color:#fff; font-weight:800; }
    @media (max-width: 1100px) { .package-grid, .package-grid.hot { grid-template-columns:repeat(2,minmax(0,1fr)); } }
    @media (max-width: 720px) { .store-tabs { grid-template-columns:1fr; } .package-grid, .package-grid.hot { grid-template-columns:1fr; } .store-head { align-items:flex-start; flex-direction:column; } }
</style>

<div class="store-wrap">
    <div class="store-head">
        <div class="store-title">Cửa hàng</div>
        <div class="store-balance">
            <span class="store-pill">Số dư: <strong>{{ number_format(auth()->user()->balance ?? 0, 0, ',', '.') }}đ</strong></span>
            <span class="store-pill">Lượt đẩy: <strong>{{ auth()->user()->push_credits ?? 0 }}</strong></span>
            <span class="store-pill">Lượt HOT: <strong>{{ auth()->user()->hot_ad_credits ?? 0 }}</strong></span>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger">{{ session('error') }}</div>
    @endif

    <div class="store-tabs">
        <a href="?tab=combo" class="store-tab {{ $activeTab === 'combo' ? 'active' : '' }}">Gói quảng cáo trọ</a>
        <a href="?tab=hot" class="store-tab {{ $activeTab === 'hot' ? 'active' : '' }}">Bảng giá quảng cáo HOT</a>
        <a href="?tab=push" class="store-tab {{ $activeTab === 'push' ? 'active' : '' }}">Gói đẩy tin trọ</a>
    </div>

    <section class="store-section {{ $activeTab === 'combo' ? 'active' : '' }}">
        <div class="section-kicker">Gói quảng cáo trọ tiết kiệm</div>
        <div class="package-grid">
            @foreach($comboPackages as $package)
                @php
                    $bg = match($package->slug) {
                        'combo-tk2' => '#dbeafe',
                        'combo-tk3' => '#ffedd5',
                        default => '#d1fae5',
                    };
                @endphp
                <div class="package-card combo" style="--pkg-color:{{ $package->color }};--pkg-bg:{{ $bg }}">
                    <span class="package-badge">{{ $package->badge }}</span>
                    <div class="package-name">{{ $package->name }}</div>
                    <div>
                        <div class="package-price">{{ number_format($package->price, 0, ',', '.') }}đ</div>
                        <div style="font-weight:800;color:#ff6500;font-size:.75rem">/tháng</div>
                    </div>
                    @if($package->original_price)
                        <div class="package-old">{{ number_format($package->original_price, 0, ',', '.') }}đ</div>
                    @endif
                    <div class="package-desc">{{ $package->description }}</div>
                    <div class="feature-list">
                        @foreach($package->features ?? [] as $feature)
                            <div class="feature-row"><span>{{ $feature }}</span></div>
                        @endforeach
                    </div>
                    <form method="POST" action="{{ route('user.advertising-store.purchase', $package) }}" class="package-form">
                        @csrf
                        <button class="btn-buy" style="width:100%">Mua gói ngay</button>
                    </form>
                </div>
            @endforeach
        </div>
        <div class="section-note">* Giá trên đã bao gồm VAT 8%.</div>
    </section>

    <section class="store-section {{ $activeTab === 'hot' ? 'active' : '' }}">
        <div style="text-align:center;margin-bottom:30px">
            <div style="font-size:1.25rem;font-weight:900;color:#0f172a">Bảng giá <span style="color:#ff6500">quảng cáo HOT</span></div>
            <div style="color:#64748b;font-size:.78rem;font-weight:700;margin-top:8px">Tăng khả năng hiển thị và thu hút nhiều lượt xem hơn với tin đăng nổi bật</div>
        </div>

        <div class="hot-picker">
            <label for="hotPostSelect">Tin quảng cáo</label>
            <select id="hotPostSelect">
                <option value="">-- Chọn tin quảng cáo muốn nâng cấp --</option>
                @foreach($posts as $post)
                    <option value="{{ $post->id }}">
                        #{{ $post->id }} - {{ $post->title }}
                        @if($post->hot_ad_expires_at && $post->hot_ad_expires_at->isFuture())
                            (HOT đến {{ $post->hot_ad_expires_at->format('d/m/Y') }})
                        @endif
                    </option>
                @endforeach
            </select>
            @if($posts->isEmpty())
                <div class="text-danger small mt-2">Bạn chưa có tin đã duyệt. Vui lòng đăng tin và chờ duyệt trước khi nâng cấp.</div>
            @endif
        </div>

        <form method="POST" action="{{ route('user.advertising-store.apply-hot') }}" class="apply-credit">
            @csrf
            <input type="hidden" name="post_id" class="js-hot-post-id">
            <span>Bạn đang có <strong>{{ auth()->user()->hot_ad_credits ?? 0 }}</strong> lượt nâng HOT từ gói combo.</span>
            <button type="submit">Dùng lượt HOT</button>
        </form>

        <div class="package-grid hot">
            @foreach($hotPackages as $package)
                <div class="package-card hot" style="--pkg-color:{{ $package->color }}">
                    @if($package->badge)
                        <span class="package-badge" style="background:linear-gradient(90deg,#ff6500,#ff2d55);color:#fff">{{ $package->badge }}</span>
                    @endif
                    <div class="package-name">{{ $package->name }}</div>
                    <div style="color:#64748b;font-size:.78rem;font-weight:800;text-transform:uppercase">{{ $package->duration_days }} ngày</div>
                    @if($package->original_price)
                        <div class="package-old">{{ number_format($package->original_price, 0, ',', '.') }}đ</div>
                    @endif
                    <div class="package-price">{{ number_format($package->price, 0, ',', '.') }}đ</div>
                    <div class="unit-price">Ví: {{ number_format(round($package->price / 1.08), 0, ',', '.') }}đ</div>
                    <div class="feature-list">
                        @foreach($package->features ?? [] as $feature)
                            <div class="feature-row"><span>{{ $feature }}</span></div>
                        @endforeach
                    </div>
                    <form method="POST" action="{{ route('user.advertising-store.purchase', $package) }}" class="package-form">
                        @csrf
                        <input type="hidden" name="post_id" class="js-hot-post-id">
                        <button class="btn-buy" style="width:100%">Nâng cấp ngay</button>
                    </form>
                </div>
            @endforeach
        </div>
        <div class="section-note">* Giá trên đã bao gồm VAT 8%.</div>
    </section>

    <section class="store-section {{ $activeTab === 'push' ? 'active' : '' }}">
        <div class="section-kicker">Gói đẩy tin trọ</div>
        <div class="package-grid">
            @foreach($pushPackages as $package)
                <div class="package-card push" style="--pkg-color:{{ $package->color }}">
                    <div class="package-name" style="color:#2563eb">{{ $package->name }}</div>
                    <div class="package-price">{{ number_format($package->price, 0, ',', '.') }}đ</div>
                    <div class="unit-price">Ví: {{ number_format(round($package->price / 1.08), 0, ',', '.') }}đ</div>
                    <div class="feature-list">
                        @foreach($package->features ?? [] as $feature)
                            <div class="feature-row"><span>{{ $feature }}</span></div>
                        @endforeach
                    </div>
                    <form method="POST" action="{{ route('user.advertising-store.purchase', $package) }}" class="package-form">
                        @csrf
                        <button class="btn-buy" style="width:100%">Mua ngay</button>
                    </form>
                </div>
            @endforeach
        </div>
        <div class="section-note">* Giá trên đã bao gồm VAT 8%.</div>
    </section>
</div>

<script>
    const hotPostSelect = document.getElementById('hotPostSelect');
    const hotPostInputs = document.querySelectorAll('.js-hot-post-id');
    function syncHotPost() {
        hotPostInputs.forEach(input => input.value = hotPostSelect?.value || '');
    }
    hotPostSelect?.addEventListener('change', syncHotPost);
    syncHotPost();
</script>
@endsection
