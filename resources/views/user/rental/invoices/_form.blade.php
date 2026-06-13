@include('user.rental._style')
@php
    $statuses = [
        'unpaid' => 'Chưa thanh toán',
        'paid' => 'Đã thanh toán',
        'overdue' => 'Quá hạn',
        'cancelled' => 'Đã hủy',
    ];
@endphp

<div class="rm-card">
    <div class="rm-title mb-3" style="font-size:1.05rem">Thông tin hóa đơn</div>
    <div class="rm-form-grid">
        <div class="full">
            <div class="rm-label">Hợp đồng đang hiệu lực *</div>
            <select class="form-select" name="contract_id" id="invoice-contract" required>
                <option value="">-- Chọn hợp đồng --</option>
                @foreach($contracts as $contract)
                    @php
                        $unit = $contract->rentalUnit;
                        $rep = $contract->tenants->firstWhere('pivot.role', 'representative') ?: $contract->tenants->first();
                    @endphp
                    <option
                        value="{{ $contract->id }}"
                        data-rent="{{ (int) $contract->rent_price }}"
                        data-electricity="{{ (int) ($contract->electricity_price ?? $unit?->electricity_price ?? 0) }}"
                        data-water="{{ (int) ($contract->water_price ?? $unit?->water_price ?? 0) }}"
                        data-service="{{ (int) ($unit?->service_price ?? 0) }}"
                        data-internet="{{ (int) ($contract->internet_amount ?? 0) }}"
                        data-garbage="{{ (int) ($contract->garbage_amount ?? 0) }}"
                        data-parking="{{ (int) ($contract->parking_amount ?? 0) }}"
                        data-due-day="{{ (int) ($contract->payment_due_day ?: 1) }}"
                        @selected((int) old('contract_id', $invoice->contract_id) === $contract->id)
                    >
                        {{ $contract->contract_code }} - {{ $unit?->property?->name }} / {{ $unit?->name }} - {{ $rep?->full_name }}
                    </option>
                @endforeach
            </select>
        </div>

        <div>
            <div class="rm-label">Tháng *</div>
            <input type="number" min="1" max="12" class="form-control" name="month" id="invoice-month" value="{{ old('month', $invoice->month ?: now()->month) }}" required>
        </div>
        <div>
            <div class="rm-label">Năm *</div>
            <input type="number" min="2020" max="2100" class="form-control" name="year" id="invoice-year" value="{{ old('year', $invoice->year ?: now()->year) }}" required>
        </div>
        <div>
            <div class="rm-label">Hạn thanh toán</div>
            <input type="date" class="form-control" name="due_date" id="invoice-due-date" value="{{ old('due_date', optional($invoice->due_date)->format('Y-m-d')) }}">
        </div>
        <div>
            <div class="rm-label">Trạng thái</div>
            <select class="form-select" name="status" id="invoice-status">
                @foreach($statuses as $value => $label)
                    <option value="{{ $value }}" @selected(old('status', $invoice->status ?: 'unpaid') === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
    </div>
</div>

<div class="rm-card">
    <div class="rm-title mb-3" style="font-size:1.05rem">Điện nước</div>
    <div class="rm-form-grid">
        <div>
            <div class="rm-label">Chỉ số điện cũ</div>
            <input type="number" step="0.1" min="0" class="form-control js-invoice-calc" name="electricity_old_index" value="{{ old('electricity_old_index', $invoice->electricity_old_index) }}">
        </div>
        <div>
            <div class="rm-label">Chỉ số điện mới</div>
            <input type="number" step="0.1" min="0" class="form-control js-invoice-calc" name="electricity_new_index" value="{{ old('electricity_new_index', $invoice->electricity_new_index) }}">
        </div>
        <div>
            <div class="rm-label">Chỉ số nước cũ</div>
            <input type="number" step="0.1" min="0" class="form-control js-invoice-calc" name="water_old_index" value="{{ old('water_old_index', $invoice->water_old_index) }}">
        </div>
        <div>
            <div class="rm-label">Chỉ số nước mới</div>
            <input type="number" step="0.1" min="0" class="form-control js-invoice-calc" name="water_new_index" value="{{ old('water_new_index', $invoice->water_new_index) }}">
        </div>
    </div>
    <div class="mt-2 text-muted small">
        Giá điện/nước ưu tiên lấy từ hợp đồng, nếu hợp đồng chưa có thì lấy từ phòng.
    </div>
</div>

<div class="rm-card">
    <div class="rm-title mb-3" style="font-size:1.05rem">Dịch vụ và thanh toán</div>
    <div class="rm-form-grid">
        <div>
            <div class="rm-label">Internet</div>
            <input type="number" min="0" class="form-control js-invoice-calc" name="internet_amount" value="{{ old('internet_amount', $invoice->internet_amount ?: 0) }}">
        </div>
        <div>
            <div class="rm-label">Rác</div>
            <input type="number" min="0" class="form-control js-invoice-calc" name="garbage_amount" value="{{ old('garbage_amount', $invoice->garbage_amount ?: 0) }}">
        </div>
        <div>
            <div class="rm-label">Giữ xe</div>
            <input type="number" min="0" class="form-control js-invoice-calc" name="parking_amount" value="{{ old('parking_amount', $invoice->parking_amount ?: 0) }}">
        </div>
        <div>
            <div class="rm-label">Phí khác</div>
            <input type="number" min="0" class="form-control js-invoice-calc" name="other_amount" value="{{ old('other_amount', $invoice->other_amount ?: 0) }}">
        </div>
        <div>
            <div class="rm-label">Giảm giá</div>
            <input type="number" min="0" class="form-control js-invoice-calc" name="discount_amount" value="{{ old('discount_amount', $invoice->discount_amount ?: 0) }}">
        </div>
        <div>
            <div class="rm-label">Đã thanh toán</div>
            <input type="number" min="0" class="form-control js-invoice-calc" name="paid_amount" id="invoice-paid" value="{{ old('paid_amount', $invoice->paid_amount ?: 0) }}">
        </div>
        <div class="full">
            <div class="rm-label">Ghi chú thanh toán</div>
            <input class="form-control" name="payment_note" value="{{ old('payment_note', $invoice->payment_note) }}" placeholder="Ví dụ: chuyển khoản, tiền mặt...">
        </div>
        <div class="full">
            <div class="rm-label">Ghi chú</div>
            <textarea class="form-control" rows="4" name="note">{{ old('note', $invoice->note) }}</textarea>
        </div>
    </div>

    <div class="rm-stats-grid mt-4">
        <div class="rm-stat">
            <span>Tiền phòng</span>
            <strong id="preview-room">{{ number_format((int) $invoice->room_amount, 0, ',', '.') }}đ</strong>
        </div>
        <div class="rm-stat">
            <span>Điện</span>
            <strong id="preview-electricity">{{ number_format((int) $invoice->electricity_amount, 0, ',', '.') }}đ</strong>
        </div>
        <div class="rm-stat">
            <span>Nước</span>
            <strong id="preview-water">{{ number_format((int) $invoice->water_amount, 0, ',', '.') }}đ</strong>
        </div>
        <div class="rm-stat">
            <span>Dịch vụ</span>
            <strong id="preview-service">{{ number_format((int) ($invoice->service_amount + $invoice->internet_amount + $invoice->garbage_amount + $invoice->parking_amount + $invoice->other_amount), 0, ',', '.') }}đ</strong>
        </div>
        <div class="rm-stat">
            <span>Tổng hóa đơn</span>
            <strong class="text-primary" id="preview-total">{{ number_format((int) $invoice->total_amount, 0, ',', '.') }}đ</strong>
        </div>
        <div class="rm-stat">
            <span>Còn nợ</span>
            <strong class="text-danger" id="preview-debt">{{ number_format((int) $invoice->debt_amount, 0, ',', '.') }}đ</strong>
        </div>
    </div>
</div>

<div class="d-flex gap-2 justify-content-end">
    <a class="rm-btn gray" href="{{ route('user.invoices.index') }}">Hủy</a>
    <button class="rm-btn primary" type="submit"><i class="bi bi-check2"></i> Lưu hóa đơn</button>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const contractSelect = document.getElementById('invoice-contract');
    const monthInput = document.getElementById('invoice-month');
    const yearInput = document.getElementById('invoice-year');
    const dueDateInput = document.getElementById('invoice-due-date');
    const statusSelect = document.getElementById('invoice-status');
    const paidInput = document.getElementById('invoice-paid');

    const money = new Intl.NumberFormat('vi-VN');
    const val = (name) => Number(document.querySelector(`[name="${name}"]`)?.value || 0);
    const selected = () => contractSelect.options[contractSelect.selectedIndex];
    const dataNum = (key) => Number(selected()?.dataset[key] || 0);

    function setDefaultDueDate(force = false) {
        if (!force && dueDateInput.value) return;
        const month = Math.min(12, Math.max(1, Number(monthInput.value || new Date().getMonth() + 1)));
        const year = Number(yearInput.value || new Date().getFullYear());
        const lastDay = new Date(year, month, 0).getDate();
        const dueDay = Math.min(lastDay, Math.max(1, dataNum('dueDay') || 1));
        dueDateInput.value = `${year}-${String(month).padStart(2, '0')}-${String(dueDay).padStart(2, '0')}`;
    }

    function fillServiceDefaults() {
        ['internet', 'garbage', 'parking'].forEach((key) => {
            const input = document.querySelector(`[name="${key}_amount"]`);
            if (input && Number(input.value || 0) === 0) {
                input.value = dataNum(key);
            }
        });
    }

    function calculate() {
        const electricityUsed = Math.max(0, val('electricity_new_index') - val('electricity_old_index'));
        const waterUsed = Math.max(0, val('water_new_index') - val('water_old_index'));
        const room = dataNum('rent');
        const electricity = Math.round(electricityUsed * dataNum('electricity'));
        const water = Math.round(waterUsed * dataNum('water'));
        const service = dataNum('service') + val('internet_amount') + val('garbage_amount') + val('parking_amount') + val('other_amount');
        const discount = val('discount_amount');
        const total = Math.max(0, room + electricity + water + service - discount);

        if (statusSelect.value === 'paid' && Number(paidInput.value || 0) === 0) {
            paidInput.value = total;
        }

        const paid = val('paid_amount');
        document.getElementById('preview-room').textContent = money.format(room) + 'đ';
        document.getElementById('preview-electricity').textContent = money.format(electricity) + 'đ';
        document.getElementById('preview-water').textContent = money.format(water) + 'đ';
        document.getElementById('preview-service').textContent = money.format(service) + 'đ';
        document.getElementById('preview-total').textContent = money.format(total) + 'đ';
        document.getElementById('preview-debt').textContent = money.format(Math.max(0, total - paid)) + 'đ';
    }

    contractSelect?.addEventListener('change', function () {
        fillServiceDefaults();
        setDefaultDueDate(true);
        calculate();
    });
    monthInput?.addEventListener('change', () => setDefaultDueDate(true));
    yearInput?.addEventListener('change', () => setDefaultDueDate(true));
    statusSelect?.addEventListener('change', calculate);
    document.querySelectorAll('.js-invoice-calc').forEach((input) => input.addEventListener('input', calculate));

    fillServiceDefaults();
    setDefaultDueDate(false);
    calculate();
});
</script>
@endpush
