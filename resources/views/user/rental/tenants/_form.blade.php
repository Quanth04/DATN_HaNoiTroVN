@include('user.rental._style')
@php
    $genders = ['male' => 'Nam', 'female' => 'Nữ', 'other' => 'Khác'];
@endphp

<div class="rm-card">
    <div class="rm-title mb-3" style="font-size:1.05rem"><i class="bi bi-person-vcard text-primary"></i> Thông tin cá nhân</div>
    <div class="rm-form-grid">
        <div>
            <div class="rm-label">Họ và tên *</div>
            <input class="form-control" name="full_name" value="{{ old('full_name', $tenant->full_name) }}" placeholder="Nhập họ tên khách thuê" required>
        </div>

        <div>
            <div class="rm-label">Số điện thoại *</div>
            <input class="form-control" name="phone" value="{{ old('phone', $tenant->phone) }}" placeholder="VD: 09xxxxxxxx" required>
        </div>

        <div>
            <div class="rm-label">Email</div>
            <input type="email" class="form-control" name="email" value="{{ old('email', $tenant->email) }}" placeholder="email@example.com">
        </div>

        <div>
            <div class="rm-label">Nghề nghiệp</div>
            <input class="form-control" name="occupation" value="{{ old('occupation', $tenant->occupation) }}" placeholder="VD: Sinh viên, nhân viên văn phòng">
        </div>

        <div>
            <div class="rm-label">Ngày sinh</div>
            <input type="date" class="form-control" name="date_of_birth" value="{{ old('date_of_birth', optional($tenant->date_of_birth)->format('Y-m-d')) }}">
        </div>

        <div>
            <div class="rm-label">Giới tính</div>
            <select class="form-select" name="gender">
                <option value="">-- Chọn giới tính --</option>
                @foreach($genders as $value => $label)
                    <option value="{{ $value }}" @selected(old('gender', $tenant->gender) === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>

        <div class="full">
            <div class="rm-label">Quê quán</div>
            <input class="form-control" name="hometown" value="{{ old('hometown', $tenant->hometown) }}" placeholder="Tỉnh/thành, quận/huyện, phường/xã">
        </div>
    </div>
</div>

<div class="rm-card">
    <div class="rm-title mb-3" style="font-size:1.05rem"><i class="bi bi-credit-card-2-front text-success"></i> Căn cước công dân</div>
    <div class="rm-form-grid">
        <div>
            <div class="rm-label">Số CCCD/CMND</div>
            <input class="form-control" name="identity_number" value="{{ old('identity_number', $tenant->identity_number) }}" placeholder="Nhập số CCCD/CMND">
        </div>

        <div>
            <div class="rm-label">Ngày cấp</div>
            <input type="date" class="form-control" name="identity_issued_date" value="{{ old('identity_issued_date', optional($tenant->identity_issued_date)->format('Y-m-d')) }}">
        </div>

        <div class="full">
            <div class="rm-label">Nơi cấp</div>
            <input class="form-control" name="identity_issued_place" value="{{ old('identity_issued_place', $tenant->identity_issued_place) }}" placeholder="VD: Cục CSQLHC về TTXH">
        </div>

        <div>
            <div class="rm-label">Ảnh CCCD mặt trước</div>
            <input type="file" class="form-control" name="identity_front_image" accept="image/jpeg,image/png,image/webp">
            @if($tenant->identity_front_image)
                <div style="margin-top:8px">
                    <a href="{{ asset('storage/' . $tenant->identity_front_image) }}" target="_blank">
                        <img src="{{ asset('storage/' . $tenant->identity_front_image) }}" alt="CCCD mặt trước" style="width:160px;height:96px;object-fit:cover;border-radius:8px;border:1px solid #e2e8f0">
                    </a>
                </div>
            @endif
        </div>

        <div>
            <div class="rm-label">Ảnh CCCD mặt sau</div>
            <input type="file" class="form-control" name="identity_back_image" accept="image/jpeg,image/png,image/webp">
            @if($tenant->identity_back_image)
                <div style="margin-top:8px">
                    <a href="{{ asset('storage/' . $tenant->identity_back_image) }}" target="_blank">
                        <img src="{{ asset('storage/' . $tenant->identity_back_image) }}" alt="CCCD mặt sau" style="width:160px;height:96px;object-fit:cover;border-radius:8px;border:1px solid #e2e8f0">
                    </a>
                </div>
            @endif
        </div>
    </div>
</div>

<div class="rm-card">
    <div class="rm-title mb-3" style="font-size:1.05rem"><i class="bi bi-geo-alt text-danger"></i> Địa chỉ và tạm trú</div>
    <div class="rm-form-grid">
        <div class="full">
            <div class="rm-label">Địa chỉ hiện tại</div>
            <input class="form-control" name="address" value="{{ old('address', $tenant->address) }}" placeholder="Số nhà, đường, phường/xã, quận/huyện">
        </div>

        <div class="full">
            <div class="rm-label">Địa chỉ thường trú</div>
            <input class="form-control" name="permanent_address" value="{{ old('permanent_address', $tenant->permanent_address) }}">
        </div>

        <div class="full">
            <div class="rm-label">Địa chỉ tạm trú</div>
            <input class="form-control" name="temporary_address" value="{{ old('temporary_address', $tenant->temporary_address) }}">
        </div>

        <div class="full">
            <label class="d-flex align-items-center gap-2" style="font-weight:700;color:#334155">
                <input type="checkbox" name="temporary_residence_registered" value="1" @checked(old('temporary_residence_registered', $tenant->temporary_residence_registered))>
                <span>Đã đăng ký tạm trú</span>
            </label>
        </div>
    </div>
</div>

<div class="rm-card">
    <div class="rm-title mb-3" style="font-size:1.05rem"><i class="bi bi-telephone text-warning"></i> Thông tin người thân</div>
    <div class="rm-form-grid">
        <div>
            <div class="rm-label">Họ tên người thân</div>
            <input class="form-control" name="emergency_contact_name" value="{{ old('emergency_contact_name', $tenant->emergency_contact_name) }}">
        </div>

        <div>
            <div class="rm-label">Mối quan hệ</div>
            <input class="form-control" name="emergency_contact_relationship" value="{{ old('emergency_contact_relationship', $tenant->emergency_contact_relationship) }}" placeholder="VD: Bố, mẹ, anh/chị">
        </div>

        <div>
            <div class="rm-label">Số điện thoại người thân</div>
            <input class="form-control" name="emergency_contact_phone" value="{{ old('emergency_contact_phone', $tenant->emergency_contact_phone) }}">
        </div>

        <div class="full">
            <div class="rm-label">Ghi chú</div>
            <textarea class="form-control" name="note" rows="4" placeholder="Ghi chú nội bộ về khách thuê">{{ old('note', $tenant->note) }}</textarea>
        </div>
    </div>
</div>

<div class="d-flex gap-2 justify-content-end">
    <a class="rm-btn gray" href="{{ route('user.tenants.index') }}">Hủy</a>
    <button class="rm-btn primary" type="submit"><i class="bi bi-check2"></i> Lưu</button>
</div>
