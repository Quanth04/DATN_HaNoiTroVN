@include('user.rental._style')
@php
    $types = ['room' => 'Phòng', 'apartment' => 'Căn hộ', 'whole_house' => 'Toàn bộ nhà'];
    $statuses = [
        'vacant' => 'Đang trống',
        'reserved' => 'Đã đặt cọc',
        'maintenance' => 'Bảo trì',
        'inactive' => 'Ngưng hoạt động',
        'occupied' => 'Đang thuê',
        'soon_expiring' => 'Sắp hết hạn',
        'debt' => 'Đang nợ',
    ];
    $selectedPropertyId = old('property_id', $unit->property_id);
@endphp

<div class="rm-card">
    <div class="rm-title" style="font-size:1rem;margin-bottom:14px">
        <i class="bi bi-house-door text-success"></i> Nhà trọ
    </div>
    <div class="rm-form-grid">
        <div class="full">
            <div class="rm-label">Nhà trọ</div>
            <select class="form-select" name="property_id">
                <option value="">Phòng trọ đơn lẻ / không thuộc nhà trọ</option>
                @foreach($properties as $property)
                    <option value="{{ $property->id }}" data-type="{{ $property->type }}" @selected((int) $selectedPropertyId === $property->id)>
                        {{ $property->name }}
                    </option>
                @endforeach
            </select>
            <small class="text-muted">
                Nếu bạn bấm từ một nhà trọ trong Quản lý nhà trọ, trường này sẽ được chọn sẵn. Nếu là phòng cho thuê đơn lẻ, có thể bỏ qua.
            </small>
        </div>
    </div>
</div>

<div class="rm-card">
    <div class="rm-title" style="font-size:1rem;margin-bottom:14px">
        <i class="bi bi-door-open text-success"></i> Thông tin phòng
    </div>
    <div class="rm-form-grid">
        <div>
            <div class="rm-label">Mã phòng</div>
            <input class="form-control" name="room_code" value="{{ old('room_code', $unit->room_code) }}" placeholder="VD: P101">
        </div>

        <div>
            <div class="rm-label">Tên phòng / đơn vị thuê *</div>
            <input class="form-control" name="name" value="{{ old('name', $unit->name) }}" placeholder="VD: Phòng 101" required>
        </div>

        <div>
            <div class="rm-label">Loại *</div>
            <select class="form-select" name="type" required>
                @foreach($types as $value => $label)
                    <option value="{{ $value }}" @selected(old('type', $unit->type ?: 'room') === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <div class="rm-label">Trạng thái</div>
            <select class="form-select" name="status">
                @foreach($statuses as $value => $label)
                    <option value="{{ $value }}" @selected(old('status', $unit->status ?: 'vacant') === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <div class="rm-label">Tầng</div>
            <input class="form-control" name="floor" value="{{ old('floor', $unit->floor) }}" placeholder="VD: Tầng 1">
        </div>

        <div>
            <div class="rm-label">Diện tích</div>
            <input type="number" step="0.1" min="0" class="form-control" name="area" value="{{ old('area', $unit->area) }}" placeholder="m2">
        </div>

        <div>
            <div class="rm-label">Sức chứa tối đa</div>
            <input type="number" min="0" class="form-control" name="max_occupants" value="{{ old('max_occupants', $unit->max_occupants) }}" placeholder="VD: 4">
        </div>
    </div>
</div>

<div class="rm-card">
    <div class="rm-title" style="font-size:1rem;margin-bottom:14px">
        <i class="bi bi-cash-coin text-success"></i> Giá thuê
    </div>
    <div class="rm-form-grid">
        <div>
            <div class="rm-label">Giá thuê cơ bản *</div>
            <input type="number" min="0" class="form-control" name="base_price" value="{{ old('base_price', $unit->base_price) }}" placeholder="VD: 3500000" required>
        </div>

        <div>
            <div class="rm-label">Tiền cọc mặc định</div>
            <input type="number" min="0" class="form-control" name="deposit_amount" value="{{ old('deposit_amount', $unit->deposit_amount) }}" placeholder="VD: 3500000">
        </div>
    </div>
</div>

<div class="rm-card">
    <div class="rm-title" style="font-size:1rem;margin-bottom:14px">
        <i class="bi bi-lightning-charge text-warning"></i> Điện, nước và dịch vụ
    </div>
    <div class="rm-form-grid">
        <div>
            <div class="rm-label">Giá điện</div>
            <input type="number" min="0" class="form-control" name="electricity_price" value="{{ old('electricity_price', $unit->electricity_price) }}" placeholder="đ/kWh">
        </div>

        <div>
            <div class="rm-label">Chỉ số điện hiện tại</div>
            <input type="number" step="0.1" min="0" class="form-control" name="current_electricity_index" value="{{ old('current_electricity_index', $unit->current_electricity_index) }}">
        </div>

        <div>
            <div class="rm-label">Giá nước</div>
            <input type="number" min="0" class="form-control" name="water_price" value="{{ old('water_price', $unit->water_price) }}" placeholder="đ/m3 hoặc đ/người">
        </div>

        <div>
            <div class="rm-label">Chỉ số nước hiện tại</div>
            <input type="number" step="0.1" min="0" class="form-control" name="current_water_index" value="{{ old('current_water_index', $unit->current_water_index) }}">
        </div>

        <div>
            <div class="rm-label">Phí dịch vụ cố định</div>
            <input type="number" min="0" class="form-control" name="service_price" value="{{ old('service_price', $unit->service_price) }}" placeholder="đ/tháng">
        </div>

        <div class="full">
            <div class="rm-label">Ghi chú</div>
            <textarea class="form-control" name="note" rows="4" placeholder="Ghi chú nội bộ cho phòng này">{{ old('note', $unit->note) }}</textarea>
        </div>
    </div>
</div>

<div class="d-flex gap-2 justify-content-end">
    <a class="rm-btn gray" href="{{ route('user.rental-units.index', array_filter(['property_id' => $selectedPropertyId])) }}">Hủy</a>
    <button class="rm-btn primary" type="submit"><i class="bi bi-check2"></i> Lưu</button>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const propertySelect = document.querySelector('[name="property_id"]');
    const typeSelect = document.querySelector('[name="type"]');

    function syncTypeFromProperty() {
        const selectedType = propertySelect?.options[propertySelect.selectedIndex]?.dataset.type;
        if (selectedType === 'whole_house') {
            typeSelect.value = 'whole_house';
        } else if (selectedType === 'apartment') {
            typeSelect.value = 'apartment';
        } else if (!typeSelect.value || typeSelect.value === 'whole_house') {
            typeSelect.value = 'room';
        }
    }

    propertySelect?.addEventListener('change', syncTypeFromProperty);
});
</script>
@endpush
