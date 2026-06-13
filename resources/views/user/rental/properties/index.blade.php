@extends('layouts.user.app')

@section('content')
@include('user.rental._style')
@php
    $typeLabels = ['motel' => 'Nhà trọ', 'apartment' => 'Căn hộ', 'whole_house' => 'Nhà nguyên căn', 'other' => 'Khác'];
@endphp

<div class="rm-head">
    <div class="rm-title"><i class="bi bi-buildings text-success"></i> Nhà trọ</div>
    <a href="{{ route('user.rental-properties.create') }}" class="rm-btn primary"><i class="bi bi-plus-circle"></i> Thêm nhà trọ</a>
</div>

<form class="rm-filter" method="GET">
    <input class="form-control" name="q" value="{{ $keyword }}" placeholder="Tìm theo tên hoặc địa chỉ">
    <button class="rm-btn blue" type="submit"><i class="bi bi-search"></i> Tìm</button>
    <a class="rm-btn gray" href="{{ route('user.rental-properties.index') }}">Đặt lại</a>
</form>

<div class="rm-card rm-table-wrap">
    <table class="rm-table">
        <thead>
            <tr>
                <th>Nhà trọ</th>
                <th>Loại</th>
                <th>Địa chỉ</th>
                <th>Phòng</th>
                <th>Trống/Thuê</th>
                <th>Trạng thái</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
        @forelse($properties as $property)
            @php
                $cover = $property->coverImage?->image_path ?: $property->image;
                $coverUrl = $cover
                    ? (str_starts_with($cover, 'http') ? $cover : asset('storage/' . $cover))
                    : asset('images/support.jpg');
                $roomsUrl = route('user.rental-units.index', ['property_id' => $property->id]);
            @endphp
            <tr>
                <td>
                    <a href="{{ $roomsUrl }}" style="display:flex;align-items:center;gap:12px;min-width:260px;text-decoration:none;color:inherit">
                        <img src="{{ $coverUrl }}" alt="{{ $property->name }}" style="width:76px;height:58px;object-fit:cover;border-radius:8px;background:#e2e8f0">
                        <div>
                            <strong>{{ $property->name }}</strong>
                            @if($property->room_count)
                                <br><small>Dự kiến {{ $property->room_count }} phòng</small>
                            @endif
                            <br><small class="text-primary">Xem phòng của nhà trọ này</small>
                        </div>
                    </a>
                </td>
                <td>{{ $typeLabels[$property->type] ?? $property->type }}</td>
                <td>
                    {{ $property->address }}
                    @if($property->area)
                        <br><small>{{ rtrim(rtrim($property->area, '0'), '.') }} m2</small>
                    @endif
                </td>
                <td>{{ $property->rental_units_count }}</td>
                <td>{{ $property->vacant_units_count }} / {{ $property->occupied_units_count }}</td>
                <td>
                    <span class="rm-badge {{ $property->status === 'active' ? 'green' : 'gray' }}">
                        {{ $property->status === 'active' ? 'Đang hoạt động' : 'Ngưng' }}
                    </span>
                </td>
                <td>
                    <div class="rm-actions">
                        <a class="rm-btn blue" href="{{ $roomsUrl }}"><i class="bi bi-door-open"></i> Phòng</a>
                        <a class="rm-btn gray" href="{{ route('user.rental-properties.edit', $property) }}"><i class="bi bi-pencil"></i> Sửa</a>
                        <form method="POST" action="{{ route('user.rental-properties.destroy', $property) }}" onsubmit="return confirm('Xóa hoặc ngưng hoạt động nhà trọ này?')">
                            @csrf
                            @method('DELETE')
                            <button class="rm-btn red" type="submit"><i class="bi bi-trash"></i></button>
                        </form>
                    </div>
                </td>
            </tr>
        @empty
            <tr><td colspan="7"><div class="rm-empty">Chưa có nhà trọ nào.</div></td></tr>
        @endforelse
        </tbody>
    </table>
</div>

{{ $properties->links() }}
@endsection
