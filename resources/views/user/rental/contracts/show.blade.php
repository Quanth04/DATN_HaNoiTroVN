@extends('layouts.user.app')

@section('content')
@include('user.rental._style')
@php
    $isMine = ($mode ?? 'managed') === 'mine';
    $rep = $contract->tenants->firstWhere('pivot.role', 'representative') ?: $contract->tenants->first();
    $statusLabels = [
        'draft' => ['Nháp', 'gray'],
        'pending_confirmation' => ['Chờ xác nhận', 'orange'],
        'active' => ['Hiệu lực', 'green'],
        'expired' => ['Quá hạn', 'red'],
        'ended' => ['Kết thúc', 'gray'],
        'cancelled' => ['Đã hủy', 'red'],
        'liquidated' => ['Thanh lý', 'gray'],
        'rejected' => ['Từ chối', 'red'],
    ];
    $badge = $statusLabels[$contract->status] ?? ['Khác', 'gray'];
    $serviceTotal = (int) $contract->internet_amount + (int) $contract->garbage_amount + (int) $contract->parking_amount + (int) $contract->other_service_amount;
@endphp

<style>
    .contract-detail-grid { display:grid; grid-template-columns:2fr 1fr; gap:18px; }
    .contract-detail-card { background:#fff; border:1px solid #dbe4ef; border-radius:12px; box-shadow:0 10px 26px rgba(15,23,42,.05); padding:22px; margin-bottom:18px; }
    .contract-detail-title { font-size:1.05rem; font-weight:700; color:#0f172a; margin-bottom:14px; display:flex; align-items:center; gap:8px; }
    .contract-info-grid { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:14px; }
    .contract-info-grid .full { grid-column:1 / -1; }
    .contract-info-item { border:1px solid #edf2f7; border-radius:10px; padding:12px; background:#f8fafc; }
    .contract-info-item span { display:block; font-size:.78rem; color:#64748b; margin-bottom:4px; }
    .contract-info-item strong, .contract-info-item div { color:#0f172a; font-weight:700; }
    .contract-terms { white-space:pre-line; line-height:1.7; color:#334155; }
    .contract-file-list { display:grid; gap:8px; }
    .contract-file { display:flex; justify-content:space-between; gap:12px; align-items:center; padding:10px 12px; border:1px solid #e2e8f0; border-radius:10px; color:#334155; text-decoration:none; }
    .contract-file:hover { border-color:#2563eb; color:#1d4ed8; }
    .contract-timeline { display:grid; gap:10px; }
    .contract-timeline-item { border-left:3px solid #2563eb; padding-left:12px; }
    .contract-timeline-item small { color:#64748b; }
    .renewal-decision { border-color:#bfdbfe; background:#eff6ff; }
    .renewal-decision-row { display:grid; grid-template-columns:repeat(3,minmax(0,1fr)); gap:12px; margin:12px 0 16px; }
    .renewal-decision-row .contract-info-item { background:#fff; }
    @media (max-width: 1000px) {
        .contract-detail-grid, .contract-info-grid, .renewal-decision-row { grid-template-columns:1fr; }
        .contract-info-grid .full { grid-column:auto; }
    }
</style>

<div class="rm-head">
    <div class="rm-title">
        <i class="bi bi-file-earmark-text text-success"></i> Hợp đồng {{ $contract->contract_code }}
        <span class="rm-badge {{ $badge[1] }}">{{ $badge[0] }}</span>
    </div>
    <div class="rm-actions">
        <a href="{{ $isMine ? route('user.contracts.mine') : route('user.contracts.index') }}" class="rm-btn gray"><i class="bi bi-arrow-left"></i> Quay lại</a>
        @if($contract->status === 'active')
            <a href="{{ route('user.contracts.pdf', $contract) }}" class="rm-btn blue"><i class="bi bi-filetype-pdf"></i> Tải PDF</a>
            <a target="_blank" href="{{ route('user.contracts.print', $contract) }}" class="rm-btn gray"><i class="bi bi-printer"></i> In</a>
        @endif
        @if($contract->renewals->count() > 0)
            <a target="_blank" href="{{ route('user.contracts.renewal.print', $contract) }}" class="rm-btn gray"><i class="bi bi-file-earmark-plus"></i> Phụ lục</a>
        @endif
        @if($contract->status === 'liquidated')
            <a target="_blank" href="{{ route('user.contracts.liquidation.print', $contract) }}" class="rm-btn gray"><i class="bi bi-file-earmark-check"></i> BB thanh lý</a>
        @endif
        @if($isMine && $contract->status === 'pending_confirmation')
            <form method="POST" action="{{ route('user.contracts.accept', $contract) }}">@csrf<button class="rm-btn primary" type="submit">Đồng ý</button></form>
            <form method="POST" action="{{ route('user.contracts.reject', $contract) }}" onsubmit="return confirm('Từ chối hợp đồng này?')">@csrf<button class="rm-btn red" type="submit">Từ chối</button></form>
        @endif
        @unless($isMine)
            @if($contract->status === 'draft')
                <a href="{{ route('user.contracts.edit', $contract) }}" class="rm-btn blue"><i class="bi bi-pencil"></i> Sửa</a>
            @elseif($contract->status === 'active')
                <a href="{{ route('user.contracts.renew.create', $contract) }}" class="rm-btn blue"><i class="bi bi-arrow-repeat"></i> Gia hạn</a>
                <form method="POST" action="{{ route('user.contracts.liquidate', $contract) }}" onsubmit="const n=prompt('Ghi chú thanh lý:'); this.liquidation_note.value=n || ''; return confirm('Thanh lý hợp đồng này?');">@csrf<input type="hidden" name="liquidation_note"><button class="rm-btn orange" type="submit">Thanh lý</button></form>
            @endif
        @endunless
    </div>
</div>

<div class="contract-detail-grid">
    <main>
        @if($isMine && ($contract->latestRenewal?->status ?? null) === 'pending_tenant')
            <div class="contract-detail-card renewal-decision">
                <div class="contract-detail-title"><i class="bi bi-arrow-repeat text-primary"></i> Đề xuất gia hạn đang chờ bạn xác nhận</div>
                <div class="renewal-decision-row">
                    <div class="contract-info-item"><span>Hiệu lực cũ</span><strong>{{ optional($contract->latestRenewal->old_end_date)->format('d/m/Y') ?: 'Không thời hạn' }}</strong></div>
                    <div class="contract-info-item"><span>Gia hạn đến</span><strong>{{ optional($contract->latestRenewal->new_end_date)->format('d/m/Y') }}</strong></div>
                    <div class="contract-info-item"><span>Giá thuê đề xuất</span><strong>{{ $contract->latestRenewal->proposed_rent_price !== null ? number_format($contract->latestRenewal->proposed_rent_price, 0, ',', '.') . 'đ/tháng' : 'Giữ nguyên' }}</strong></div>
                </div>
                @if($contract->latestRenewal->note)
                    <div class="contract-info-item mb-3"><span>Ghi chú của chủ trọ</span><div>{{ $contract->latestRenewal->note }}</div></div>
                @endif
                <div class="rm-actions justify-content-start">
                    <form method="POST" action="{{ route('user.contracts.renewals.accept', $contract->latestRenewal) }}">
                        @csrf
                        <button class="rm-btn primary" type="submit"><i class="bi bi-check-circle"></i> Đồng ý gia hạn</button>
                    </form>
                    <form method="POST" action="{{ route('user.contracts.renewals.reject', $contract->latestRenewal) }}" onsubmit="const n=prompt('Lý do từ chối gia hạn:'); this.tenant_note.value=n || ''; return confirm('Từ chối đề xuất gia hạn?');">
                        @csrf
                        <input type="hidden" name="tenant_note">
                        <button class="rm-btn red" type="submit"><i class="bi bi-x-circle"></i> Từ chối</button>
                    </form>
                </div>
            </div>
        @endif

        <div class="contract-detail-card">
            <div class="contract-detail-title"><i class="bi bi-info-circle text-primary"></i> Thông tin hợp đồng</div>
            <div class="contract-info-grid">
                <div class="contract-info-item"><span>Mã hợp đồng</span><strong>{{ $contract->contract_code }}</strong></div>
                <div class="contract-info-item"><span>Người đại diện</span><strong>{{ $rep?->full_name ?: '-' }}</strong></div>
                <div class="contract-info-item"><span>Ngày ký/xác nhận</span><strong>{{ optional($contract->signed_at ?: $contract->confirmed_at)->format('d/m/Y H:i') ?: '-' }}</strong></div>
                <div class="contract-info-item"><span>Người xác nhận</span><strong>{{ $contract->confirmedBy?->name ?: '-' }}</strong></div>
                <div class="contract-info-item"><span>Ngày bắt đầu</span><strong>{{ optional($contract->start_date)->format('d/m/Y') ?: '-' }}</strong></div>
                <div class="contract-info-item"><span>Ngày kết thúc</span><strong>{{ optional($contract->end_date)->format('d/m/Y') ?: 'Không thời hạn' }}</strong></div>
                <div class="contract-info-item full"><span>Trạng thái khóa chỉnh sửa</span><strong>{{ $contract->isLocked() ? 'Đã khóa sau khi hiệu lực' : 'Chưa khóa' }}</strong></div>
            </div>
        </div>

        <div class="contract-detail-card">
            <div class="contract-detail-title"><i class="bi bi-house-door text-success"></i> Nhà / phòng</div>
            <div class="contract-info-grid">
                <div class="contract-info-item"><span>Nhà trọ</span><strong>{{ $contract->property?->name ?: 'Phòng lẻ' }}</strong></div>
                <div class="contract-info-item"><span>Phòng</span><strong>{{ $contract->rentalUnit?->room_code ?: $contract->rentalUnit?->name ?: '-' }}</strong></div>
                <div class="contract-info-item full"><span>Địa chỉ</span><strong>{{ $contract->property?->address ?: '-' }}</strong></div>
                <div class="contract-info-item"><span>Diện tích</span><strong>{{ $contract->rentalUnit?->area ? rtrim(rtrim(number_format((float)$contract->rentalUnit->area, 2, ',', '.'), '0'), ',') . ' m2' : '-' }}</strong></div>
                <div class="contract-info-item"><span>Sức chứa</span><strong>{{ $contract->rentalUnit?->max_occupants ?: '-' }}</strong></div>
            </div>
        </div>

        <div class="contract-detail-card">
            <div class="contract-detail-title"><i class="bi bi-cash-stack text-warning"></i> Chi phí</div>
            <div class="contract-info-grid">
                <div class="contract-info-item"><span>Giá thuê</span><strong>{{ number_format($contract->rent_price, 0, ',', '.') }}đ</strong></div>
                <div class="contract-info-item"><span>Tiền cọc</span><strong>{{ number_format($contract->deposit_amount, 0, ',', '.') }}đ</strong></div>
                <div class="contract-info-item"><span>Giá điện</span><strong>{{ number_format($contract->electricity_price ?? 0, 0, ',', '.') }}đ</strong></div>
                <div class="contract-info-item"><span>Giá nước</span><strong>{{ number_format($contract->water_price ?? 0, 0, ',', '.') }}đ</strong></div>
                <div class="contract-info-item"><span>Internet</span><strong>{{ number_format($contract->internet_amount ?? 0, 0, ',', '.') }}đ</strong></div>
                <div class="contract-info-item"><span>Rác</span><strong>{{ number_format($contract->garbage_amount ?? 0, 0, ',', '.') }}đ</strong></div>
                <div class="contract-info-item"><span>Gửi xe</span><strong>{{ number_format($contract->parking_amount ?? 0, 0, ',', '.') }}đ</strong></div>
                <div class="contract-info-item"><span>Dịch vụ khác</span><strong>{{ number_format($contract->other_service_amount ?? 0, 0, ',', '.') }}đ</strong></div>
                <div class="contract-info-item full"><span>Tổng dịch vụ cố định</span><strong>{{ number_format($serviceTotal, 0, ',', '.') }}đ</strong></div>
            </div>
        </div>

        <div class="contract-detail-card">
            <div class="contract-detail-title"><i class="bi bi-card-text text-primary"></i> Điều khoản hợp đồng</div>
            <div class="contract-terms">{{ $contract->terms ?: $contract->note ?: 'Chưa có điều khoản.' }}</div>
        </div>

        <div class="contract-detail-card">
            <div class="contract-detail-title"><i class="bi bi-people text-success"></i> Danh sách người thuê</div>
            <div class="rm-table-wrap">
                <table class="rm-table">
                    <thead><tr><th>Họ tên</th><th>SĐT</th><th>Email</th><th>CCCD</th><th>Vai trò</th><th>Xác nhận</th></tr></thead>
                    <tbody>
                    @forelse($contract->tenants as $tenant)
                        <tr>
                            <td>{{ $tenant->full_name }}</td>
                            <td>{{ $tenant->phone ?: '-' }}</td>
                            <td>{{ $tenant->email ?: '-' }}</td>
                            <td>{{ $tenant->identity_number ?: '-' }}</td>
                            <td>{{ $tenant->pivot->role === 'representative' ? 'Đại diện' : 'Người ở cùng' }}</td>
                            <td>{{ ['pending'=>'Chờ xác nhận','accepted'=>'Đã đồng ý','rejected'=>'Đã từ chối'][$tenant->pivot->confirmation_status ?? 'pending'] ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6"><div class="rm-empty">Chưa có khách thuê.</div></td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="contract-detail-card" id="invoices">
            <div class="contract-detail-title"><i class="bi bi-receipt text-primary"></i> Hóa đơn liên quan</div>
            <div class="rm-table-wrap">
                <table class="rm-table">
                    <thead><tr><th>Mã hóa đơn</th><th>Tháng</th><th>Tổng tiền</th><th>Đã trả</th><th>Còn nợ</th><th>Trạng thái</th></tr></thead>
                    <tbody>
                    @forelse($contract->invoices as $invoice)
                        <tr>
                            <td><strong>{{ $invoice->invoice_code }}</strong></td>
                            <td>{{ str_pad($invoice->month, 2, '0', STR_PAD_LEFT) }}/{{ $invoice->year }}</td>
                            <td>{{ number_format($invoice->total_amount, 0, ',', '.') }}đ</td>
                            <td>{{ number_format($invoice->paid_amount, 0, ',', '.') }}đ</td>
                            <td>{{ number_format($invoice->debt_amount, 0, ',', '.') }}đ</td>
                            <td><span class="rm-badge {{ $invoice->status === 'paid' ? 'green' : ($invoice->status === 'cancelled' ? 'gray' : 'orange') }}">{{ $invoice->status }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="6"><div class="rm-empty">Chưa có hóa đơn liên quan.</div></td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </main>

    <aside>
        <div class="contract-detail-card">
            <div class="contract-detail-title"><i class="bi bi-person-badge text-primary"></i> Chủ trọ</div>
            <div class="contract-info-item"><span>Họ tên</span><strong>{{ $contract->owner?->name ?: '-' }}</strong></div>
            <div class="contract-info-item mt-2"><span>Liên hệ</span><strong>{{ $contract->owner?->phone ?: $contract->owner?->email ?: '-' }}</strong></div>
        </div>

        <div class="contract-detail-card">
            <div class="contract-detail-title"><i class="bi bi-paperclip text-primary"></i> File đính kèm</div>
            <div class="contract-file-list">
                @forelse($contract->files as $file)
                    <a class="contract-file" target="_blank" href="{{ asset('storage/' . $file->path) }}">
                        <span><i class="bi bi-file-earmark"></i> {{ $file->original_name ?: basename($file->path) }}</span>
                        <small>{{ ['pdf'=>'PDF','paper_image'=>'Ảnh giấy','handover'=>'Bàn giao','other'=>'Khác'][$file->type] ?? $file->type }}</small>
                    </a>
                @empty
                    <div class="text-muted">Chưa có file đính kèm.</div>
                @endforelse
            </div>
        </div>

        <div class="contract-detail-card">
            <div class="contract-detail-title"><i class="bi bi-clock-history text-primary"></i> Lịch sử trạng thái</div>
            <div class="contract-timeline">
                @forelse($contract->statusLogs as $log)
                    <div class="contract-timeline-item">
                        <strong>{{ $statusLabels[$log->to_status][0] ?? $log->to_status }}</strong>
                        <div>{{ $log->note ?: '-' }}</div>
                        <small>{{ $log->actor?->name ?: 'Hệ thống' }} - {{ $log->created_at->format('d/m/Y H:i') }}</small>
                    </div>
                @empty
                    <div class="text-muted">Chưa có lịch sử trạng thái.</div>
                @endforelse
            </div>
        </div>

        @if($contract->confirmed_at || $contract->reject_reason || $contract->cancel_reason || $contract->liquidation_note)
            <div class="contract-detail-card">
                <div class="contract-detail-title"><i class="bi bi-shield-check text-success"></i> Lịch sử xác nhận</div>
                @if($contract->confirmed_at)
                    <div class="contract-info-item"><span>Đã xác nhận</span><strong>{{ $contract->confirmed_at->format('d/m/Y H:i') }}</strong></div>
                @endif
                @if($contract->reject_reason)
                    <div class="contract-info-item mt-2"><span>Lý do từ chối</span><div>{{ $contract->reject_reason }}</div></div>
                @endif
                @if($contract->cancel_reason)
                    <div class="contract-info-item mt-2"><span>Lý do hủy</span><div>{{ $contract->cancel_reason }}</div></div>
                @endif
                @if($contract->liquidation_note)
                    <div class="contract-info-item mt-2"><span>Ghi chú thanh lý</span><div>{{ $contract->liquidation_note }}</div></div>
                @endif
            </div>
        @endif
    </aside>
</div>
@endsection
