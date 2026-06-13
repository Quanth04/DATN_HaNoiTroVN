@extends('layouts.frontend.app')

@section('content')
    <div class="container tm-category-page">
        <div class="tm-category-header">
            <div>
                <h1>{{ $title }}</h1>
                <p>Có <strong>{{ $posts->total() }}</strong> bài đăng phù hợp</p>
            </div>
            <a href="{{ route('frontend.home', request()->except('page')) }}" class="tm-back-home">
                <i class="bi bi-house"></i> Trang chủ
            </a>
        </div>

        @if($posts->count())
            <div class="tm-post-grid">
                @foreach($posts as $post)
                    @include('frontend.partials.post-card', ['post' => $post])
                @endforeach
            </div>

            <div class="lp-pagination mt-4">
                {{ $posts->links() }}
            </div>
        @else
            <div class="tm-section-empty">Chưa có bài đăng nào.</div>
        @endif
    </div>
@endsection
