@include('user.rental._style')
@php
    $selectedTenants = collect(old('tenant_ids', $contract->exists ? $contract->tenants->pluck('id')->all() : []))->map(fn($id) => (int) $id)->all();
    $rep = old('representative_tenant_id', $contract->exists ? optional($contract->tenants->firstWhere('pivot.role', 'representative'))->id : null);
    $utilitiesIncluded = (bool) old('utilities_included', $contract->exists ? $contract->utilities_included : true);
    $unitPayload = $units->mapWithKeys(fn($unit) => [$unit->id => [
        'property' => $unit->property?->name ?: 'Phòng lẻ',
        'room' => trim(($unit->room_code ? $unit->room_code . ' - ' : '') . $unit->name),
        'address' => $unit->property?->address ?: 'Chưa cập nhật',
        'area' => $unit->area ? (float) $unit->area : null,
        'rent_price' => (int) $unit->base_price,
        'deposit_amount' => (int) ($unit->deposit_amount ?? 0),
        'electricity_price' => (int) ($unit->electricity_price ?? 0),
        'water_price' => (int) ($unit->water_price ?? 0),
        'electricity_start_index' => (float) ($unit->current_electricity_index ?? 0),
        'water_start_index' => (float) ($unit->current_water_index ?? 0),
        'other_service_amount' => (int) ($unit->service_price ?? 0),
    ]]);
    $oldNewNames = old('new_tenant_name', ['']);
    $defaultTermsText = "1. Bên thuê sử dụng phòng đúng mục đích để ở, giữ gìn tài sản và an ninh trật tự.\n"
        . "2. Bên thuê thanh toán tiền thuê, tiền cọc và các khoản dịch vụ đúng hạn theo thỏa thuận.\n"
        . "3. Giá điện, nước và dịch vụ được tính theo chỉ số hoặc mức phí ghi trong hợp đồng.\n"
        . "4. Mọi thay đổi nội dung hợp đồng phải được hai bên xác nhận.\n"
        . "5. Khi chấm dứt hợp đồng, hai bên đối chiếu công nợ và bàn giao phòng.";
@endphp

<style>
    .contract-wizard {
        display: grid;
        gap: 18px;
    }
    .cw-steps {
        display: grid;
        grid-template-columns: repeat(5, 1fr);
        gap: 10px;
        margin-bottom: 4px;
    }
    .cw-step {
        border: 1px solid #dbe4ef;
        border-radius: 10px;
        background: #fff;
        padding: 12px;
        color: #64748b;
        font-weight: 700;
        font-size: .86rem;
    }
    .cw-step.active {
        border-color: #2563eb;
        background: #eff6ff;
        color: #1d4ed8;
    }
    .cw-card {
        border: 1px solid #dbe4ef;
        border-radius: 12px;
        background: #fff;
        box-shadow: 0 10px 26px rgba(15, 23, 42, .05);
        padding: 22px;
    }
    .cw-title {
        font-size: 1.08rem;
        font-weight: 700;
        color: #0f172a;
        margin-bottom: 14px;
    }
    .cw-section {
        display: none;
    }
    .cw-section.active {
        display: block;
    }
    .cw-grid {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 16px;
    }
    .cw-grid .full {
        grid-column: 1 / -1;
    }
    .cw-readonly {
        background: #f8fafc;
        border: 1px dashed #cbd5e1;
        border-radius: 10px;
        padding: 14px;
        min-height: 48px;
        color: #334155;
    }
    .cw-money {
        display: flex;
        align-items: stretch;
    }
    .cw-money .form-control {
        border-top-right-radius: 0;
        border-bottom-right-radius: 0;
    }
    .cw-unit {
        min-width: 92px;
        padding: 0 12px;
        border: 1px solid #d5dde8;
        border-left: 0;
        border-radius: 0 8px 8px 0;
        background: #f8fafc;
        color: #475569;
        font-weight: 700;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        white-space: nowrap;
    }
    .cw-tenant-list {
        display: grid;
        grid-template-columns: repeat(2, minmax(0, 1fr));
        gap: 10px;
    }
    .cw-tenant {
        border: 1px solid #dbe4ef;
        border-radius: 10px;
        padding: 12px;
    }
    .cw-new-tenant {
        border: 1px solid #e2e8f0;
        background: #f8fafc;
        border-radius: 10px;
        padding: 14px;
        margin-bottom: 10px;
    }
    .cw-actions {
        display: flex;
        justify-content: space-between;
        gap: 12px;
        flex-wrap: wrap;
    }
    .cw-preview {
        display: grid;
        grid-template-columns: repeat(3, minmax(0, 1fr));
        gap: 12px;
    }
    .cw-preview-item {
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        padding: 12px;
        background: #f8fafc;
    }
    .cw-preview-item span {
        display: block;
        color: #64748b;
        font-size: .78rem;
        margin-bottom: 4px;
    }
    .cw-preview-item strong {
        color: #0f172a;
        font-weight: 700;
    }
    @media (max-width: 900px) {
        .cw-steps,
        .cw-grid,
        .cw-tenant-list,
        .cw-preview {
            grid-template-columns: 1fr;
        }
    }
</style>

<div class="contract-wizard" id="contractWizard">
    <div class="cw-steps">
        @foreach(['Chọn phòng', 'Khách thuê', 'Đại diện', 'Thông tin', 'Xác nhận'] as $i => $label)
            <div class="cw-step {{ $i === 0 ? 'active' : '' }}" data-step-label="{{ $i + 1 }}">{{ $i + 1 }}. {{ $label }}</div>
        @endforeach
    </div>

    <section class="cw-card cw-section active" data-step="1">
        <div class="cw-title">Bước 1 - Chọn phòng đang trống</div>
        <div class="mb-3">
            <label class="rm-label">Phòng *</label>
            <select class="form-select" name="rental_unit_id" id="cwUnit" required>
                <option value="">-- Chọn phòng trống --</option>
                @foreach($units as $unit)
                    <option value="{{ $unit->id }}" @selected((int) old('rental_unit_id', $contract->rental_unit_id) === $unit->id)>
                        {{ $unit->property?->name ?: 'Phòng lẻ' }} - {{ $unit->room_code ?: $unit->name }}{{ $unit->room_code ? ' - ' . $unit->name : '' }}
                    </option>
                @endforeach
            </select>
            <small class="text-muted">Chỉ hiển thị phòng trống và chưa có hợp đồng hiệu lực/chờ xác nhận.</small>
        </div>
        <div class="cw-grid">
            <div><div class="rm-label">Nhà trọ</div><div class="cw-readonly" data-unit-field="property">-</div></div>
            <div><div class="rm-label">Phòng</div><div class="cw-readonly" data-unit-field="room">-</div></div>
            <div class="full"><div class="rm-label">Địa chỉ</div><div class="cw-readonly" data-unit-field="address">-</div></div>
            <div>
                <div class="rm-label">Diện tích</div>
                <div class="cw-money">
                    <input type="number" step="0.1" min="0" class="form-control" name="unit_area" id="unitArea" value="{{ old('unit_area') }}">
                    <span class="cw-unit">m2</span>
                </div>
            </div>
            <div>
                <div class="rm-label">Giá thuê gợi ý</div>
                <div class="cw-money">
                    <input type="number" min="0" class="form-control" name="suggested_rent_price" id="suggestedRentPrice" value="{{ old('suggested_rent_price') }}">
                    <span class="cw-unit">VNĐ</span>
                </div>
            </div>
        </div>
    </section>

    <section class="cw-card cw-section" data-step="2">
        <div class="cw-title">Bước 2 - Chọn hoặc tạo nhanh khách thuê</div>
        <div class="cw-tenant-list mb-3">
            @forelse($tenants as $tenant)
                <label class="cw-tenant">
                    <input class="form-check-input me-2 js-contract-tenant" type="checkbox" name="tenant_ids[]" value="{{ $tenant->id }}" @checked(in_array($tenant->id, $selectedTenants, true))>
                    <strong>{{ $tenant->full_name }}</strong>
                    <div class="text-muted small">{{ $tenant->phone }}{{ $tenant->email ? ' - ' . $tenant->email : '' }}</div>
                </label>
            @empty
                <div class="text-muted">Bạn chưa có khách thuê nào trong hệ thống.</div>
            @endforelse
        </div>

        <div class="cw-title" style="font-size:.98rem">Tạo nhanh khách thuê mới</div>
        <div id="newTenantRows">
            @foreach($oldNewNames as $index => $name)
                <div class="cw-new-tenant">
                    <div class="cw-grid">
                        <div><label class="rm-label">Họ tên</label><input class="form-control js-new-tenant-name" name="new_tenant_name[]" value="{{ $name }}"></div>
                        <div><label class="rm-label">Số điện thoại</label><input class="form-control" name="new_tenant_phone[]" value="{{ old("new_tenant_phone.$index") }}"></div>
                        <div><label class="rm-label">Email</label><input class="form-control" name="new_tenant_email[]" value="{{ old("new_tenant_email.$index") }}"></div>
                        <div><label class="rm-label">CCCD</label><input class="form-control" name="new_tenant_identity[]" value="{{ old("new_tenant_identity.$index") }}"></div>
                        <div class="full"><label class="rm-label">Địa chỉ thường trú</label><input class="form-control" name="new_tenant_permanent_address[]" value="{{ old("new_tenant_permanent_address.$index") }}"></div>
                    </div>
                </div>
            @endforeach
        </div>
        <button class="rm-btn gray" type="button" id="addTenantRow"><i class="bi bi-plus-lg"></i> Thêm khách thuê mới</button>
    </section>

    <section class="cw-card cw-section" data-step="3">
        <div class="cw-title">Bước 3 - Chọn người đại diện hợp đồng</div>
        <label class="rm-label">Người đại diện *</label>
        <select class="form-select" name="representative_tenant_id" id="representativeSelect">
            <option value="">-- Chọn từ danh sách khách thuê --</option>
            @foreach($tenants as $tenant)
                @if(in_array($tenant->id, $selectedTenants, true))
                    <option value="{{ $tenant->id }}" @selected((int) $rep === $tenant->id)>{{ $tenant->full_name }} - {{ $tenant->phone }}</option>
                @endif
            @endforeach
        </select>
        <small class="text-muted d-block mt-2">Người đại diện là người đứng tên chính, nhận thông báo, xác nhận hợp đồng và làm việc với chủ trọ.</small>
    </section>

    <section class="cw-card cw-section" data-step="4">
        <div class="cw-title">Bước 4 - Thông tin hợp đồng, chi phí và điều khoản</div>
        <div class="cw-grid">
            <div><label class="rm-label">Ngày bắt đầu *</label><input type="date" class="form-control" name="start_date" value="{{ old('start_date', optional($contract->start_date)->format('Y-m-d') ?: now()->toDateString()) }}" required></div>
            <div><label class="rm-label">Ngày kết thúc</label><input type="date" class="form-control" name="end_date" value="{{ old('end_date', optional($contract->end_date)->format('Y-m-d')) }}"></div>
            <div><label class="rm-label">Giá thuê *</label><div class="cw-money"><input type="number" min="0" class="form-control" name="rent_price" id="rentPrice" value="{{ old('rent_price', $contract->rent_price) }}" required><span class="cw-unit">VNĐ</span></div></div>
            <div><label class="rm-label">Tiền cọc *</label><div class="cw-money"><input type="number" min="0" class="form-control" name="deposit_amount" id="depositAmount" value="{{ old('deposit_amount', $contract->deposit_amount) }}" required><span class="cw-unit">VNĐ</span></div></div>
            <div><label class="rm-label">Chu kỳ thanh toán</label><select class="form-select" name="payment_cycle">@foreach(['monthly'=>'Hàng tháng','quarterly'=>'Hàng quý','yearly'=>'Hàng năm'] as $v=>$l)<option value="{{ $v }}" @selected(old('payment_cycle', $contract->payment_cycle ?: 'monthly') === $v)>{{ $l }}</option>@endforeach</select></div>
            <div><label class="rm-label">Ngày thu tiền</label><input type="number" min="1" max="31" class="form-control" name="payment_due_day" value="{{ old('payment_due_day', $contract->payment_due_day ?: 1) }}"></div>
            <div class="full">
                <label class="form-check">
                    <input type="hidden" name="utilities_included" value="0">
                    <input class="form-check-input" type="checkbox" name="utilities_included" value="1" id="utilitiesIncluded" @checked($utilitiesIncluded)>
                    <span class="form-check-label fw-bold">Giá thuê đã bao gồm điện nước</span>
                </label>
            </div>
            <div><label class="rm-label">Giá điện</label><div class="cw-money"><input type="number" min="0" class="form-control" name="electricity_price" id="electricityPrice" value="{{ old('electricity_price', $contract->electricity_price ?? 0) }}"><span class="cw-unit">VNĐ/kWh</span></div></div>
            <div><label class="rm-label">Chỉ số điện đầu</label><input type="number" step="0.1" min="0" class="form-control" name="electricity_start_index" id="electricityStart" value="{{ old('electricity_start_index', $contract->electricity_start_index ?? 0) }}"></div>
            <div><label class="rm-label">Loại tính điện</label><select class="form-select" name="electricity_billing_type">@foreach(['by_index'=>'Theo chỉ số','fixed'=>'Cố định','per_person'=>'Theo người'] as $v=>$l)<option value="{{ $v }}" @selected(old('electricity_billing_type', $contract->electricity_billing_type ?: 'by_index') === $v)>{{ $l }}</option>@endforeach</select></div>
            <div><label class="rm-label">Ảnh đồng hồ điện</label><input type="file" class="form-control" name="electricity_meter_image" accept="image/*"></div>
            <div><label class="rm-label">Giá nước</label><div class="cw-money"><input type="number" min="0" class="form-control" name="water_price" id="waterPrice" value="{{ old('water_price', $contract->water_price ?? 0) }}"><span class="cw-unit">VNĐ</span></div></div>
            <div><label class="rm-label">Chỉ số nước đầu</label><input type="number" step="0.1" min="0" class="form-control" name="water_start_index" id="waterStart" value="{{ old('water_start_index', $contract->water_start_index ?? 0) }}"></div>
            <div><label class="rm-label">Loại tính nước</label><select class="form-select" name="water_billing_type">@foreach(['by_index'=>'Theo chỉ số','fixed'=>'Cố định','per_person'=>'Theo người'] as $v=>$l)<option value="{{ $v }}" @selected(old('water_billing_type', $contract->water_billing_type ?: 'by_index') === $v)>{{ $l }}</option>@endforeach</select></div>
            <div><label class="rm-label">Ảnh đồng hồ nước</label><input type="file" class="form-control" name="water_meter_image" accept="image/*"></div>
            <div><label class="rm-label">Internet</label><div class="cw-money"><input type="number" min="0" class="form-control" name="internet_amount" value="{{ old('internet_amount', $contract->internet_amount ?: 0) }}"><span class="cw-unit">VNĐ</span></div></div>
            <div><label class="rm-label">Rác</label><div class="cw-money"><input type="number" min="0" class="form-control" name="garbage_amount" value="{{ old('garbage_amount', $contract->garbage_amount ?: 0) }}"><span class="cw-unit">VNĐ</span></div></div>
            <div><label class="rm-label">Gửi xe</label><div class="cw-money"><input type="number" min="0" class="form-control" name="parking_amount" value="{{ old('parking_amount', $contract->parking_amount ?: 0) }}"><span class="cw-unit">VNĐ</span></div></div>
            <div><label class="rm-label">Dịch vụ khác</label><div class="cw-money"><input type="number" min="0" class="form-control" name="other_service_amount" id="otherService" value="{{ old('other_service_amount', $contract->other_service_amount ?: 0) }}"><span class="cw-unit">VNĐ</span></div></div>
            <div class="full">
                <div class="d-flex justify-content-between gap-2 align-items-center mb-2">
                    <label class="rm-label mb-0">Điều khoản hợp đồng</label>
                    <button class="rm-btn gray" type="button" id="defaultTermsBtn">Sử dụng mẫu mặc định</button>
                </div>
                <textarea class="form-control" name="terms" id="termsTextarea" rows="9">{{ old('terms', $contract->terms) }}</textarea>
            </div>
            <div><label class="rm-label">PDF hợp đồng</label><input type="file" class="form-control" name="contract_pdf" accept="application/pdf"></div>
            <div><label class="rm-label">Ảnh hợp đồng giấy</label><input type="file" class="form-control" name="paper_contract_images[]" accept="image/*" multiple></div>
            <div class="full"><label class="rm-label">Biên bản bàn giao</label><input type="file" class="form-control" name="handover_files[]" accept=".pdf,image/*" multiple></div>
        </div>
    </section>

    <section class="cw-card cw-section" data-step="5">
        <div class="cw-title">Bước 5 - Xem trước và xác nhận tạo hợp đồng</div>
        <div class="cw-preview" id="contractPreview"></div>
        <div class="alert alert-info mt-3 mb-0">Khi gửi cho người thuê, hợp đồng sẽ ở trạng thái <strong>Chờ xác nhận</strong>. Khi người thuê đồng ý, hợp đồng chuyển sang <strong>Hiệu lực</strong> và bị khóa chỉnh sửa.</div>
    </section>

    <div class="cw-actions">
        <button class="rm-btn gray" type="button" id="prevStep"><i class="bi bi-arrow-left"></i> Quay lại</button>
        <div class="d-flex gap-2 flex-wrap">
            <a class="rm-btn gray" href="{{ route('user.contracts.index') }}">Hủy</a>
            <button class="rm-btn blue" type="button" id="nextStep">Tiếp tục <i class="bi bi-arrow-right"></i></button>
            <button class="rm-btn gray d-none" type="submit" name="action" value="draft" id="saveDraftBtn"><i class="bi bi-file-earmark"></i> Lưu nháp</button>
            <button class="rm-btn primary d-none" type="submit" name="action" value="send" id="submitContractBtn"><i class="bi bi-send"></i> {{ $contract->exists ? 'Cập nhật và gửi' : 'Tạo hợp đồng' }}</button>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const unitData = @json($unitPayload);
    const defaultTerms = {!! json_encode($contract->terms ?: $defaultTermsText, JSON_UNESCAPED_UNICODE) !!};
    let step = 1;
    const sections = [...document.querySelectorAll('.cw-section')];
    const labels = [...document.querySelectorAll('.cw-step')];
    const nextBtn = document.getElementById('nextStep');
    const prevBtn = document.getElementById('prevStep');
    const saveDraftBtn = document.getElementById('saveDraftBtn');
    const submitBtn = document.getElementById('submitContractBtn');
    const unitSelect = document.getElementById('cwUnit');
    const repSelect = document.getElementById('representativeSelect');
    const unitAreaInput = document.getElementById('unitArea');
    const suggestedRentInput = document.getElementById('suggestedRentPrice');

    function money(value) {
        return new Intl.NumberFormat('vi-VN').format(Number(value || 0)) + 'đ';
    }

    function setStep(next) {
        step = Math.max(1, Math.min(5, next));
        sections.forEach(section => section.classList.toggle('active', Number(section.dataset.step) === step));
        labels.forEach((label, index) => label.classList.toggle('active', index + 1 === step));
        prevBtn.disabled = step === 1;
        nextBtn.classList.toggle('d-none', step === 5);
        saveDraftBtn.classList.toggle('d-none', step !== 5);
        submitBtn.classList.toggle('d-none', step !== 5);
        if (step === 5) renderPreview();
    }

    function updateUnitInfo() {
        const data = unitData[unitSelect.value] || {};
        document.querySelectorAll('[data-unit-field]').forEach(el => {
            const key = el.dataset.unitField;
            el.textContent = key === 'rent_price_text' ? money(data.rent_price) : (data[key] || '-');
        });
        if (data.rent_price && !document.getElementById('rentPrice').value) document.getElementById('rentPrice').value = data.rent_price;
        if (data.deposit_amount && !document.getElementById('depositAmount').value) document.getElementById('depositAmount').value = data.deposit_amount;
        if (!document.getElementById('electricityPrice').value) document.getElementById('electricityPrice').value = data.electricity_price || 0;
        if (!document.getElementById('waterPrice').value) document.getElementById('waterPrice').value = data.water_price || 0;
        if (!document.getElementById('electricityStart').value) document.getElementById('electricityStart').value = data.electricity_start_index || 0;
        if (!document.getElementById('waterStart').value) document.getElementById('waterStart').value = data.water_start_index || 0;
        if (!document.getElementById('otherService').value) document.getElementById('otherService').value = data.other_service_amount || 0;
        unitAreaInput.value = unitAreaInput.value || data.area || '';
        suggestedRentInput.value = suggestedRentInput.value || data.rent_price || '';
        if (suggestedRentInput.value && !document.getElementById('rentPrice').value) {
            document.getElementById('rentPrice').value = suggestedRentInput.value;
        }
    }

    function syncRepresentativeOptions() {
        const selected = [...document.querySelectorAll('.js-contract-tenant:checked')].map(input => input.value);
        const current = repSelect.value;
        repSelect.querySelectorAll('option').forEach(option => {
            if (!option.value) return;
            option.remove();
        });
        document.querySelectorAll('.js-contract-tenant').forEach(input => {
            if (!selected.includes(input.value)) return;
            const label = input.closest('.cw-tenant').querySelector('strong').textContent.trim();
            const option = new Option(label, input.value, false, current === input.value);
            repSelect.add(option);
        });
    }

    function renderPreview() {
        const data = unitData[unitSelect.value] || {};
        const repText = repSelect.selectedOptions[0]?.textContent || 'Chưa chọn';
        const selectedCount = document.querySelectorAll('.js-contract-tenant:checked').length +
            [...document.querySelectorAll('.js-new-tenant-name')].filter(input => input.value.trim()).length;
        const items = [
            ['Nhà / Phòng', `${data.property || '-'} / ${data.room || '-'}`],
            ['Địa chỉ', data.address || '-'],
            ['Số người thuê', `${selectedCount} người`],
            ['Đại diện', repText],
            ['Ngày bắt đầu', document.querySelector('[name="start_date"]').value || '-'],
            ['Ngày kết thúc', document.querySelector('[name="end_date"]').value || 'Không thời hạn'],
            ['Giá thuê', money(document.getElementById('rentPrice').value)],
            ['Tiền cọc', money(document.getElementById('depositAmount').value)],
            ['Điện / Nước', `${money(document.getElementById('electricityPrice').value)} / ${money(document.getElementById('waterPrice').value)}`],
        ];
        document.getElementById('contractPreview').innerHTML = items.map(([label, value]) => `<div class="cw-preview-item"><span>${label}</span><strong>${value}</strong></div>`).join('');
    }

    document.getElementById('addTenantRow').addEventListener('click', function () {
        document.getElementById('newTenantRows').insertAdjacentHTML('beforeend', `
            <div class="cw-new-tenant">
                <div class="cw-grid">
                    <div><label class="rm-label">Họ tên</label><input class="form-control js-new-tenant-name" name="new_tenant_name[]"></div>
                    <div><label class="rm-label">Số điện thoại</label><input class="form-control" name="new_tenant_phone[]"></div>
                    <div><label class="rm-label">Email</label><input class="form-control" name="new_tenant_email[]"></div>
                    <div><label class="rm-label">CCCD</label><input class="form-control" name="new_tenant_identity[]"></div>
                    <div class="full"><label class="rm-label">Địa chỉ thường trú</label><input class="form-control" name="new_tenant_permanent_address[]"></div>
                </div>
            </div>
        `);
    });

    document.getElementById('defaultTermsBtn').addEventListener('click', () => document.getElementById('termsTextarea').value = defaultTerms);
    suggestedRentInput.addEventListener('input', () => document.getElementById('rentPrice').value = suggestedRentInput.value);
    nextBtn.addEventListener('click', () => setStep(step + 1));
    prevBtn.addEventListener('click', () => setStep(step - 1));
    unitSelect.addEventListener('change', updateUnitInfo);
    document.querySelectorAll('.js-contract-tenant').forEach(input => input.addEventListener('change', syncRepresentativeOptions));

    updateUnitInfo();
    syncRepresentativeOptions();
    setStep(1);
});
</script>
