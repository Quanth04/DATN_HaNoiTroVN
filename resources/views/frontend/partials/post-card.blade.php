@php
    $cardColor = $post->membership?->color ?? '#0f172a';
    $thumbnail = $post->images->firstWhere('is_thumbnail', true)
        ?? $post->images->sortBy('sort_order')->first()
        ?? $post->images->first();
    $phone = $post->user?->phone ?? '';
    $categoryName = $post->category?->display_name
        ?? match ($post->category?->slug) {
            'chung-cu' => 'Căn hộ',
            default => $post->category?->name,
        };
    $isHotAd = $post->hot_ad_expires_at && $post->hot_ad_expires_at->isFuture();
@endphp

<article class="tm-post-card">
    <a href="{{ route('frontend.post.show', ['id' => $post->id, 'slug' => $post->slug]) }}" class="tm-card-image">
        @if($thumbnail)
            <img src="{{ asset('storage/' . $thumbnail->image) }}" alt="{{ $post->title }}" loading="lazy">
        @else
            <div class="tm-card-placeholder">
                <i class="bi bi-image"></i>
            </div>
        @endif

        @if($isHotAd || $post->membership)
            <span class="tm-hot-tag" style="background: {{ $isHotAd ? '#ff6500' : $cardColor }}">
                HOT
            </span>
        @endif

        @if($post->images->count() > 1)
            <span class="tm-image-count">
                <i class="bi bi-images"></i> {{ $post->images->count() }}
            </span>
        @endif
    </a>

    <div class="tm-card-body">
        <a href="{{ route('frontend.post.show', ['id' => $post->id, 'slug' => $post->slug]) }}" class="tm-card-title">
            {{ \Illuminate\Support\Str::limit($post->title, 58) }}
        </a>

        <div class="tm-card-price">
            Từ {{ number_format($post->price / 1000000, 1, ',', '.') }} triệu/{{ $post->price_unit === 'day' ? 'ngày' : 'tháng' }}
        </div>

        <div class="tm-card-tags">
            @if($categoryName)
                <span>{{ $categoryName }}</span>
            @endif
            <span>{{ rtrim(rtrim(number_format((float) $post->area, 1, ',', ''), '0'), ',') }}m²</span>
        </div>

        <div class="tm-card-location">
            <i class="bi bi-geo-alt"></i>
            <span>
                {{ collect([$post->ward?->name, $post->ward?->district?->name, 'Hà Nội'])->filter()->implode(', ') }}
            </span>
        </div>

        <div class="tm-card-footer">
            <span><i class="bi bi-clock"></i> {{ $post->created_at->diffForHumans() }}</span>
            @if($phone)
                <button type="button" class="phone-btn tm-card-phone" data-phone="{{ $phone }}">
                    <i class="bi bi-telephone-fill"></i>
                    {{ substr($phone, 0, 3) }}*****{{ substr($phone, -2) }}
                </button>
            @endif
        </div>
    </div>
</article>
