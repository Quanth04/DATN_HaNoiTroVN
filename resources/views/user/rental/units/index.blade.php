@extends('layouts.user.app')

@section('content')
@include('user.rental._style')
@php
    $statusLabels = [
        'vacant' => ['Đang trống','green'],
        'occupied' => ['Đang thuê','blue'],
        'reserved' => ['Đã đặt cọc','orange'],
        'maintenance' => ['Bảo trì','orange'],
        'inactive' => ['Ngưng','gray'],
        'soon_expiring' => ['Sắp hết hạn','orange'],
        'debt' => ['Đang nợ','red'],
    ];
    $typeLabels = ['room' => 'Phòng', 'apartment' => 'Căn hộ', 'whole_house' => 'Toàn bộ nhà'];
@endphp

<div class="rm-head">
    <div class="rm-title"><i class="bi bi-door-open text-success"></i> Quản lý phòng</div>
    <a href="{{ route('user.rental-units.create', array_filter(['property_id' => $propertyId])) }}" class="rm-btn primary">
        <i class="bi bi-plus-circle"></i> Thêm phòng
    </a>
</div>

<form class="rm-filter" method="GET">
    <input class="form-control" name="q" value="{{ $keyword }}" placeholder="Tìm tên phòng hoặc mã phòng">
    <select class="form-select" name="property_id">
        <option value="">Tất cả nhà trọ</option>
        @foreach($properties as $property)
            <option value="{{ $property->id }}" @selected((int)$propertyId === $property->id)>{{ $property->name }}</option>
        @endforeach
    </select>
    <select class="form-select" name="status">
        <option value="all">Tất cả trạng thái</option>
        @foreach($statusLabels as $value => $item)
            <option value="{{ $value }}" @selected($status === $value)>{{ $item[0] }}</option>
        @endforeach
    </select>
    <button class="rm-btn blue" type="submit"><i class="bi bi-search"></i> Lọc</button>
    <a class="rm-btn gray" href="{{ route('user.rental-units.index') }}">Đặt lại</a>
</form>

<div style="display:flex;gap:10px;flex-wrap:wrap;margin-bottom:16px">
    @foreach([
        'all' => ['Tất cả', 'blue'],
        'occupied' => ['Đang thuê', 'blue'],
        'vacant' => ['Đang trống', 'green'],
        'reserved' => ['Đặt cọc', 'orange'],
        'debt' => ['Đang nợ', 'red'],
        'soon_expiring' => ['Sắp hết hạn', 'orange'],
        'maintenance' => ['Bảo trì', 'gray'],
    ] as $value => [$label, $tone])
        <a class="rm-badge {{ ($status ?: 'all') === $value ? $tone : 'gray' }}"
           href="{{ route('user.rental-units.index', array_filter(['status' => $value === 'all' ? null : $value, 'property_id' => $propertyId, 'q' => $keyword])) }}"
           style="text-decoration:none;padding:9px 13px">
            {{ $label }} <span>{{ $statusCounts[$value] ?? 0 }}</span>
        </a>
    @endforeach
</div>

<div class="rm-card rm-table-wrap">
    <table class="rm-table">
        <thead>
            <tr>
                <th>Phòng</th>
                <th>Nhà trọ</th>
                <th>Diện tích</th>
                <th>Sức chứa</th>
                <th>Giá thuê</th>
                <th>Dịch vụ</th>
                <th>Trạng thái</th>
                <th>Khách thuê hiện tại</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
        @forelse($units as $unit)
            @php
                $active = $unit->activeContract;
                $representative = $active?->tenants?->firstWhere('pivot.role', 'representative') ?: $active?->tenants?->first();
                $badge = $statusLabels[$unit->status] ?? ['Khác','gray'];
            @endphp
            <tr>
                <td>
                    <strong>{{ $unit->name }}</strong>
                    <br>
                    <small>{{ $unit->room_code ?: ($typeLabels[$unit->type] ?? $unit->type) }}</small>
                </td>
                <td>{{ $unit->property?->name ?: 'Phòng trọ đơn lẻ' }}</td>
                <td>{{ $unit->area ? rtrim(rtrim($unit->area, '0'), '.') . ' m2' : '-' }}</td>
                <td>{{ $active ? $active->tenants->count() : 0 }}{{ $unit->max_occupants ? '/' . $unit->max_occupants : '' }}</td>
                <td>
                    <div class="rm-money">{{ number_format($unit->base_price, 0, ',', '.') }}đ</div>
                    @if($unit->deposit_amount)
                        <small>Cọc {{ number_format($unit->deposit_amount, 0, ',', '.') }}đ</small>
                    @endif
                </td>
                <td>
                    <small>
                        Điện: {{ $unit->electricity_price ? number_format($unit->electricity_price, 0, ',', '.') . 'đ' : '-' }}<br>
                        Nước: {{ $unit->water_price ? number_format($unit->water_price, 0, ',', '.') . 'đ' : '-' }}<br>
                        DV: {{ $unit->service_price ? number_format($unit->service_price, 0, ',', '.') . 'đ' : '-' }}
                    </small>
                </td>
                <td><span class="rm-badge {{ $badge[1] }}">{{ $badge[0] }}</span></td>
                <td>
                    {{ $representative?->full_name ?? '-' }}
                    @if($active)
                        <br><small>{{ $active->contract_code }} · {{ $active->tenants->count() }} người</small>
                    @endif
                </td>
                <td>
                    <div class="rm-actions">
                        <a class="rm-btn gray" href="{{ route('user.rental-units.edit', $unit) }}"><i class="bi bi-pencil"></i> Sửa</a>
                        @if(!$active && $unit->property_id)
                            <a class="rm-btn blue" href="{{ route('user.contracts.create', ['rental_unit_id' => $unit->id]) }}"><i class="bi bi-file-earmark-text"></i> Lập HĐ</a>
                        @endif
                        <form method="POST" action="{{ route('user.rental-units.destroy', $unit) }}" onsubmit="return confirm('Xóa hoặc ngưng hoạt động phòng này?')">
                            @csrf
                            @method('DELETE')
                            <button class="rm-btn red" type="submit"><i class="bi bi-trash"></i></button>
                        </form>
                    </div>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="9">
                    <div class="rm-empty">
                        Chưa có phòng nào. Hãy thêm phòng mới hoặc tạo phòng mẫu từ màn hình thêm nhà trọ.
                    </div>
                </td>
            </tr>
        @endforelse
        </tbody>
    </table>
</div>

{{ $units->links() }}
@endsection
