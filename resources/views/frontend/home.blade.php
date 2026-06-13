@extends('layouts.frontend.app')

@section('content')
  <section class="hero">
    <div class="container">
      <div class="hero-inner">
        <div class="hero-badge">
          <i class="bi bi-geo-alt-fill"></i> Nền tảng tìm thuê nhà tại Hà Nội
        </div>
        <h1 class="hero-title">
          Tìm phòng trọ, căn hộ,<br>
          nhà thuê <span class="highlight">ưng ý nhất</span>
        </h1>
        <p class="hero-sub">Tin đăng mới được cập nhật mỗi ngày - tìm nhanh, thuê dễ</p>
      </div>
    </div>
  </section>

  <div class="stats-bar">
    <div class="container">
      <div class="row text-center g-0">
        <div class="col stat-item py-1">
          <strong>{{ number_format($totalPosts, 0, ',', '.') }}</strong> tin đang đăng
        </div>
        <div class="col stat-item py-1">
          <strong>{{ number_format($newPostsToday, 0, ',', '.') }}</strong> tin mới hôm nay
        </div>
        <div class="col stat-item py-1 d-none d-sm-block">
          <strong>{{ number_format($totalViewsPerDay, 0, ',', '.') }}</strong> lượt xem
        </div>
      </div>
    </div>
  </div>

  <div class="search-bar-wrap">
    <div class="container">
      <div class="search-box">
        <div class="search-tabs d-flex">
          <a href="{{ route('frontend.home', request()->except('category', 'page')) }}"
             class="search-tab {{ request('category') ? '' : 'active' }}">Tất cả</a>
          @foreach ($categories as $category)
            <a href="{{ route('frontend.home', array_merge(request()->except('page'), ['category' => $category->slug])) }}"
               class="search-tab {{ request('category') === $category->slug ? 'active' : '' }}">
              {{ $category->display_name }}
            </a>
          @endforeach
        </div>

        <form action="{{ route('frontend.home') }}" method="GET" class="search-form d-flex align-items-center">
          @if(request('category'))
            <input type="hidden" name="category" value="{{ request('category') }}">
          @endif

          <div class="search-input-group flex-grow-1 position-relative">
            <i class="bi bi-search position-absolute top-50 start-0 translate-middle-y ms-3 text-muted"></i>
            <input type="text" name="keyword" class="form-control" placeholder="Bạn muốn tìm trọ ở đâu?" value="{{ request('keyword') }}">
          </div>

          <div class="search-select-group dropdown location-select-group">
            <i class="bi bi-map position-absolute top-50 start-0 translate-middle-y ms-3 text-muted" style="z-index:5"></i>
            <button class="btn form-select text-start bg-white" type="button" id="locationDropdown" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false" style="padding-left:44px !important;">
              <span id="locationLabel">Chọn khu vực</span>
            </button>
            <div class="dropdown-menu p-3 custom-dropdown-menu location-dropdown-menu" aria-labelledby="locationDropdown">
              <div class="location-dropdown-title">
                <i class="bi bi-map-fill"></i> Chọn khu vực Hà Nội
              </div>
              <select class="form-select mb-2" id="homeDistrictSelect" name="district" data-current="{{ request('district') }}">
                <option value="">Quận/Huyện...</option>
              </select>
              <select class="form-select" id="homeWardSelect" name="ward" data-current="{{ request('ward') }}" disabled>
                <option value="">Phường/Xã...</option>
              </select>
              <div class="dropdown-footer d-flex border-top pt-3 mt-3">
                <button type="button" class="btn btn-light flex-fill me-2" id="btn-reset-location">
                  <i class="bi bi-arrow-counterclockwise"></i> Đặt lại
                </button>
                <button type="button" class="btn btn-primary flex-fill text-white" onclick="document.querySelector('.search-form').submit()">Tìm ngay</button>
              </div>
            </div>
          </div>

          <div class="search-select-group dropdown">
            <i class="bi bi-currency-dollar position-absolute top-50 start-0 translate-middle-y ms-3 text-muted" style="z-index:5"></i>
            <button class="btn form-select text-start bg-white" type="button" id="priceDropdown" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false" style="padding-left:44px !important;">
              @if(request('min_price') || request('max_price'))
                {{ request('min_price', 0) }} - {{ request('max_price', 'Max') }} triệu
              @elseif(request('price') && request('price') !== 'all')
                {{ request('price') }}
              @else
                Mức giá
              @endif
            </button>
            <div class="dropdown-menu p-3 custom-dropdown-menu" aria-labelledby="priceDropdown" style="min-width:320px;box-shadow:0 4px 12px rgba(0,0,0,.15);border-radius:8px;">
              <div class="d-flex justify-content-between mb-2">
                <small class="fw-bold">Giá thấp nhất</small>
                <small class="fw-bold">Giá cao nhất</small>
              </div>
              <div class="d-flex align-items-center mb-3">
                <input type="number" class="form-control text-center me-2" id="input-min-price" placeholder="0" min="0" max="50" value="{{ request('min_price', '') }}">
                <i class="bi bi-arrow-right text-muted"></i>
                <input type="number" class="form-control text-center ms-2" id="input-max-price" placeholder="50" min="0" max="50" value="{{ request('max_price', '') }}">
              </div>
              <div class="slider-container position-relative mb-4" style="height:5px;background:#e2e8f0;border-radius:5px;margin-top:15px;">
                <div class="slider-track position-absolute h-100 bg-primary" id="price-slider-track" style="left:0%;right:100%;border-radius:5px;"></div>
                <input type="range" id="range-min-price" min="0" max="50" value="{{ request('min_price', 0) }}" step="0.5" class="custom-range-slider position-absolute w-100" style="top:-6px;">
                <input type="range" id="range-max-price" min="0" max="50" value="{{ request('max_price', 50) }}" step="0.5" class="custom-range-slider position-absolute w-100" style="top:-6px;">
              </div>
              <div class="options-list mb-3" style="max-height:200px;overflow-y:auto;">
                @foreach([
                  'all' => 'Tất cả mức giá',
                  'Dưới 1 triệu' => 'Dưới 1 triệu',
                  '1 - 10 triệu' => '1 - 10 triệu',
                  '10 - 30 triệu' => '10 - 30 triệu',
                  '30 - 50 triệu' => '30 - 50 triệu',
                  'Trên 50 triệu' => 'Trên 50 triệu',
                ] as $value => $label)
                  <label class="custom-radio-item">
                    <input class="form-check-input price-radio" type="radio" name="price" value="{{ $value }}"
                           data-min="{{ match($value) { 'Dưới 1 triệu' => 0, '1 - 10 triệu' => 1, '10 - 30 triệu' => 10, '30 - 50 triệu' => 30, 'Trên 50 triệu' => 50, default => 0 } }}"
                           data-max="{{ match($value) { 'Dưới 1 triệu' => 1, '1 - 10 triệu' => 10, '10 - 30 triệu' => 30, '30 - 50 triệu' => 50, 'Trên 50 triệu' => 50, default => 50 } }}"
                           {{ request('price', 'all') === $value && !request('min_price') && !request('max_price') ? 'checked' : '' }}>
                    <span class="item-text">{{ $label }}</span>
                    <i class="bi bi-check-circle-fill check-icon"></i>
                  </label>
                @endforeach
              </div>
              <div class="dropdown-footer d-flex border-top pt-3">
                <button type="button" class="btn btn-light flex-fill me-2" id="btn-reset-price"><i class="bi bi-arrow-counterclockwise"></i> Đặt lại</button>
                <button type="button" class="btn btn-primary flex-fill text-white" onclick="document.querySelector('.search-form').submit()">Tìm ngay</button>
              </div>
            </div>
            <input type="hidden" name="min_price" id="hidden_min_price" value="{{ request('min_price') }}">
            <input type="hidden" name="max_price" id="hidden_max_price" value="{{ request('max_price') }}">
          </div>

          <div class="search-select-group dropdown">
            <i class="bi bi-bounding-box position-absolute top-50 start-0 translate-middle-y ms-3 text-muted" style="z-index:5"></i>
            <button class="btn form-select text-start bg-white" type="button" id="areaDropdown" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false" style="padding-left:44px !important;">
              {{ request('area') && request('area') !== 'all' ? request('area') : 'Diện tích' }}
            </button>
            <div class="dropdown-menu p-3 custom-dropdown-menu" aria-labelledby="areaDropdown" style="min-width:250px;box-shadow:0 4px 12px rgba(0,0,0,.15);border-radius:8px;">
              <div class="options-list mb-3">
                @foreach(['all' => 'Tất cả diện tích', 'Dưới 20m²' => 'Dưới 20m²', '20 - 30m²' => '20 - 30m²', '30 - 50m²' => '30 - 50m²', '50 - 70m²' => '50 - 70m²', 'Trên 70m²' => 'Trên 70m²'] as $value => $label)
                  <label class="custom-radio-item">
                    <input class="form-check-input area-radio" type="radio" name="area" value="{{ $value }}" {{ request('area', 'all') === $value ? 'checked' : '' }}>
                    <span class="item-text">{{ $label }}</span>
                    <i class="bi bi-check-circle-fill check-icon"></i>
                  </label>
                @endforeach
              </div>
              <div class="dropdown-footer d-flex border-top pt-3">
                <button type="button" class="btn btn-light flex-fill me-2" id="btn-reset-area"><i class="bi bi-arrow-counterclockwise"></i> Đặt lại</button>
                <button type="button" class="btn btn-primary flex-fill text-white" onclick="document.querySelector('.search-form').submit()">Tìm ngay</button>
              </div>
            </div>
          </div>

          <button type="submit" class="btn btn-search">
            <i class="bi bi-search me-1"></i> Tìm kiếm
          </button>
        </form>
      </div>
    </div>
  </div>

  <main class="tm-home-sections">
    <div class="container">
      @forelse($homeSections as $section)
        <section class="tm-listing-section">
          <div class="tm-section-head">
            <h2>{{ $section['title'] }} cho thuê</h2>
            <a href="{{ route('frontend.category.show', array_merge(request()->except('page', 'category'), ['slug' => $section['category']->slug])) }}">
              Xem tất cả <i class="bi bi-arrow-right"></i>
            </a>
          </div>

          <div class="tm-post-grid">
            @forelse($section['posts'] as $post)
              @include('frontend.partials.post-card', ['post' => $post])
            @empty
              <div class="tm-section-empty">Chưa có tin nào.</div>
            @endforelse
          </div>
        </section>
      @empty
        <div class="tm-section-empty">Chưa có danh mục phù hợp.</div>
      @endforelse
    </div>
  </main>

  @if(request()->routeIs('frontend.home'))
    <div class="modal fade" id="warningModal" tabindex="-1" aria-labelledby="warningModalLabel" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius:18px; overflow:hidden;">
          <div class="modal-header text-dark border-0" style="background:linear-gradient(135deg,#fff3cd,#ffe69c);">
            <h5 class="modal-title fw-bold d-flex align-items-center" id="warningModalLabel">
              <i class="bi bi-exclamation-triangle-fill text-warning me-2 fs-4"></i>
              Cảnh báo
            </h5>
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Đóng"></button>
          </div>
          <div class="modal-body p-4">
            <h4 class="fw-bold text-center mb-3 text-warning-emphasis">Website chỉ mang tính mô phỏng</h4>
            <div class="alert alert-warning border-0 mb-3" style="border-radius:12px;">
              <strong>Lưu ý:</strong> Đây là website phục vụ cho đồ án tốt nghiệp.
            </div>
            <p class="text-danger fw-semibold mb-0" style="line-height:1.8;">
              Các chức năng thanh toán, ví tiền và mua gói chỉ là mô phỏng, không phát sinh giá trị thực tế.
            </p>
          </div>
          <div class="modal-footer border-0 bg-light px-4 pb-4">
            <button type="button" class="btn btn-warning fw-semibold px-4" data-bs-dismiss="modal">Tôi đã hiểu</button>
          </div>
        </div>
      </div>
    </div>

    <script>
      document.addEventListener('DOMContentLoaded', function () {
        const modalEl = document.getElementById('warningModal');
        if (modalEl && !localStorage.getItem('warning_modal_shown')) {
          const modal = new bootstrap.Modal(modalEl);
          modal.show();
          modalEl.addEventListener('hidden.bs.modal', function () {
            localStorage.setItem('warning_modal_shown', '1');
          });
        }
      });
    </script>
  @endif
@endsection
