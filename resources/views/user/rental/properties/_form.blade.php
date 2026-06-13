@include('user.rental._style')
@php
    $types = ['motel' => 'Nhà trọ', 'whole_house' => 'Nhà nguyên căn', 'apartment' => 'Căn hộ'];
    $statuses = ['active' => 'Đang hoạt động', 'inactive' => 'Ngưng hoạt động'];
    $oldProvince = old('province', $property->province ?: 'Hà Nội');
@endphp

<div class="rm-card">
    <div class="rm-form-grid">
        <div>
            <div class="rm-label">Loại hình *</div>
            <select class="form-select" name="type" required>
                @foreach($types as $value => $label)
                    <option value="{{ $value }}" @selected(old('type', $property->type ?: 'motel') === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <div class="rm-label">Trạng thái</div>
            <select class="form-select" name="status">
                @foreach($statuses as $value => $label)
                    <option value="{{ $value }}" @selected(old('status', $property->status ?: 'active') === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>

        <div class="full">
            <div class="rm-label">Tên nhà trọ *</div>
            <input class="form-control" name="name" value="{{ old('name', $property->name) }}" placeholder="VD: Nhà trọ Xuân Phương" required>
        </div>

        <div>
            <div class="rm-label">Số lượng phòng dự kiến</div>
            <input type="number" min="0" class="form-control" name="room_count" value="{{ old('room_count', $property->room_count) }}" placeholder="VD: 12">
        </div>

        <div>
            <div class="rm-label">Diện tích tổng</div>
            <input type="number" min="0" step="0.01" class="form-control" name="area" value="{{ old('area', $property->area) }}" placeholder="m2">
        </div>

        <div class="full">
            <label class="rm-checkline">
                <input type="checkbox" name="auto_create_units" value="1" @checked(old('auto_create_units'))>
                <span>
                    <strong>Tự tạo phòng mẫu theo số lượng phòng dự kiến</strong>
                    <small>Ví dụ 5 phòng sẽ tạo P001 đến P005. Nếu không tích, bạn có thể tạo từng phòng sau trong Quản lý phòng.</small>
                </span>
            </label>
        </div>

        <div>
            <div class="rm-label">Tỉnh/Thành phố</div>
            <input class="form-control" name="province" value="{{ $oldProvince }}">
        </div>

        <div>
            <div class="rm-label">Quận/Huyện</div>
            <input class="form-control js-address-part" name="district" value="{{ old('district', $property->district) }}" placeholder="VD: Quận Nam Từ Liêm">
        </div>

        <div>
            <div class="rm-label">Phường/Xã</div>
            <input class="form-control js-address-part" name="ward" value="{{ old('ward', $property->ward) }}" placeholder="VD: Phường Xuân Phương">
        </div>

        <div>
            <div class="rm-label">Số nhà / đường</div>
            <input class="form-control js-address-part" name="street_address" value="{{ old('street_address', $property->street_address) }}" placeholder="VD: Số 89, ngõ 80 đường Xuân Phương">
        </div>

        <div class="full">
            <div class="rm-label">Địa chỉ đầy đủ</div>
            <input class="form-control" id="property-full-address" name="address" value="{{ old('address', $property->address) }}" placeholder="Tự động cập nhật từ địa chỉ phía trên">
        </div>

        <div class="full">
            <div class="rm-label">Mô tả</div>
            <textarea class="form-control" name="description" rows="5" placeholder="Mô tả vị trí, tiện ích, đối tượng thuê phù hợp...">{{ old('description', $property->description) }}</textarea>
        </div>

        <div class="full">
            <div class="rm-label">Nội quy</div>
            <textarea class="form-control" name="house_rules" rows="5" placeholder="VD: Giờ giấc tự do, không gây ồn sau 22h, giữ vệ sinh chung...">{{ old('house_rules', $property->house_rules) }}</textarea>
        </div>

        <div class="full">
            <div class="rm-label">Hình ảnh nhà trọ</div>
            <input class="form-control" type="file" name="images[]" multiple accept="image/jpeg,image/png,image/webp">
            <small class="text-muted">Hỗ trợ JPG, PNG, WEBP. Tối đa 5MB mỗi ảnh.</small>
        </div>

        <div class="full">
            <div class="rm-label">Ảnh đại diện cũ / URL tùy chọn</div>
            <input class="form-control" name="image" value="{{ old('image', $property->image) }}" placeholder="Có thể bỏ trống nếu upload ảnh mới">
        </div>

        @if($property->exists && $property->images->isNotEmpty())
            <div class="full">
                <div class="rm-label">Ảnh đã tải lên</div>
                <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(120px,1fr));gap:12px">
                    @foreach($property->images as $image)
                        <div style="border:1px solid #e2e8f0;border-radius:10px;overflow:hidden;background:#f8fafc">
                            <img src="{{ asset('storage/' . $image->image_path) }}" alt="Ảnh nhà trọ" style="width:100%;height:90px;object-fit:cover">
                            @if($image->is_cover)
                                <div style="padding:6px 8px;font-size:.78rem;font-weight:700;color:#059669">Ảnh đại diện</div>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>
        @endif
    </div>
</div>

<div class="d-flex gap-2 justify-content-end">
    <a class="rm-btn gray" href="{{ route('user.rental-properties.index') }}">Hủy</a>
    <button class="rm-btn primary" type="submit"><i class="bi bi-check2"></i> Lưu</button>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const addressInput = document.getElementById('property-full-address');
    const streetInput = document.querySelector('[name="street_address"]');
    const wardInput = document.querySelector('[name="ward"]');
    const districtInput = document.querySelector('[name="district"]');
    const provinceInput = document.querySelector('[name="province"]');

    function updateAddress() {
        const parts = [
            streetInput?.value,
            wardInput?.value,
            districtInput?.value,
            provinceInput?.value || 'Hà Nội',
        ].map(value => (value || '').trim()).filter(Boolean);

        addressInput.value = parts.join(', ');
    }

    document.querySelectorAll('.js-address-part, [name="province"]').forEach(input => {
        input.addEventListener('input', updateAddress);
        input.addEventListener('change', updateAddress);
    });
});
</script>
@endpush
