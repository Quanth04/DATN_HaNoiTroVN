@extends('layouts.user.app')

@section('content')
@include('user.rental._style')
@php
    $mode = $mode ?? 'managed';
    $isMine = $mode === 'mine';
    $indexRoute = $isMine ? route('user.contracts.mine') : route('user.contracts.index');
    $statusLabels = [
        'draft' => ['Nháp', 'gray'],
        'pending_confirmation' => ['Chờ xác nhận', 'orange'],
        'active' => ['Hiệu lực', 'green'],
        'expired' => ['Quá hạn', 'red'],
        'ended' => ['Kết thúc', 'gray'],
        'liquidated' => ['Thanh lý', 'gray'],
        'cancelled' => ['Đã hủy', 'red'],
        'rejected' => ['Từ chối', 'red'],
    ];
@endphp

<style>
    .qltd-main { min-width:0; }
    .contract-page-shell { width:100%; max-width:100%; min-width:0; overflow:hidden; }
    .contract-page-title { font-size: 1.75rem; font-weight: 700; color: #0f172a; margin-bottom: 22px; }
    .contract-mode-grid { display:grid; grid-template-columns:repeat(2,minmax(0,1fr)); gap:18px; max-width:820px; margin-bottom:24px; }
    .contract-mode-card { display:flex; align-items:center; gap:16px; min-height:108px; padding:22px 24px; border:1.5px solid #dbe4ef; border-radius:10px; background:#fff; color:#334155; text-decoration:none; box-shadow:0 8px 22px rgba(15,23,42,.04); }
    .contract-mode-card.active { border-color:#93c5fd; background:#eff6ff; box-shadow:0 12px 28px rgba(37,99,235,.08); }
    .contract-mode-icon { width:44px; height:44px; display:inline-flex; align-items:center; justify-content:center; border-radius:12px; background:#ecfdf5; color:#059669; font-size:1.45rem; flex:0 0 auto; }
    .contract-mode-card:not(.active) .contract-mode-icon { background:#f8fafc; color:#334155; }
    .contract-mode-title { display:block; font-size:1.05rem; font-weight:700; color:#1d4ed8; margin-bottom:6px; }
    .contract-mode-card:not(.active) .contract-mode-title { color:#1e293b; }
    .contract-mode-desc { font-size:.88rem; color:#475569; line-height:1.5; }
    .contract-panel { background:#fff; border:1.5px solid #dbe4ef; border-radius:12px; box-shadow:0 14px 34px rgba(15,23,42,.06); padding:24px; margin-bottom:22px; max-width:100%; min-width:0; overflow:hidden; }
    .contract-filter-row { display:flex; flex-wrap:wrap; gap:12px; align-items:center; margin-bottom:24px; max-width:100%; min-width:0; }
    .contract-filter-row > .contract-search-wrap { flex:1 1 220px; min-width:180px; }
    .contract-filter-row > .contract-select { flex:1 1 180px; min-width:160px; max-width:240px; }
    .contract-filter-row > .rm-btn { flex:0 0 auto; }
    .contract-search,.contract-select { height:48px; border:1.5px solid #dbe4ef; border-radius:9px; background-color:#fff; color:#0f172a; font-size:.92rem; }
    .contract-search { padding-left:42px; }
    .contract-search-wrap { position:relative; }
    .contract-search-wrap i { position:absolute; left:16px; top:50%; transform:translateY(-50%); color:#94a3b8; font-size:1rem; }
    .contract-create-slot { flex:0 0 auto; margin-left:auto; max-width:100%; }
    .contract-create-slot .rm-btn { max-width:100%; }
    .contract-status-row { display:flex; gap:12px; flex-wrap:wrap; }
    .contract-status-pill { display:inline-flex; align-items:center; gap:8px; border-radius:999px; padding:10px 16px; background:#f1f5f9; color:#334155; text-decoration:none; font-weight:700; font-size:.86rem; white-space:nowrap; }
    .contract-status-pill.active { background:#dbeafe; color:#1d4ed8; }
    .contract-table-card { padding:0; overflow-x:auto; overflow-y:hidden; }
    .contract-table-card .rm-table { width:100%; min-width:980px; table-layout:fixed; }
    .contract-table-card .rm-table th,
    .contract-table-card .rm-table td { padding-left:12px; padding-right:12px; overflow-wrap:anywhere; word-break:normal; }
    .contract-table-managed th:nth-child(1), .contract-table-managed td:nth-child(1) { width:10%; }
    .contract-table-managed th:nth-child(2), .contract-table-managed td:nth-child(2) { width:24%; }
    .contract-table-managed th:nth-child(3), .contract-table-managed td:nth-child(3) { width:10%; }
    .contract-table-managed th:nth-child(4), .contract-table-managed td:nth-child(4) { width:9%; }
    .contract-table-managed th:nth-child(5), .contract-table-managed td:nth-child(5) { width:10%; }
    .contract-table-managed th:nth-child(6), .contract-table-managed td:nth-child(6) { width:11%; }
    .contract-table-managed th:nth-child(7), .contract-table-managed td:nth-child(7) { width:10%; }
    .contract-table-managed th:nth-child(8), .contract-table-managed td:nth-child(8) { width:16%; }
    .contract-table-mine th:nth-child(1), .contract-table-mine td:nth-child(1) { width:11%; }
    .contract-table-mine th:nth-child(2), .contract-table-mine td:nth-child(2) { width:25%; }
    .contract-table-mine th:nth-child(3), .contract-table-mine td:nth-child(3) { width:18%; }
    .contract-table-mine th:nth-child(4), .contract-table-mine td:nth-child(4) { width:12%; }
    .contract-table-mine th:nth-child(5), .contract-table-mine td:nth-child(5) { width:12%; }
    .contract-table-mine th:nth-child(6), .contract-table-mine td:nth-child(6) { width:10%; }
    .contract-table-mine th:nth-child(7), .contract-table-mine td:nth-child(7) { width:12%; }
    .contract-actions { display:flex; justify-content:flex-start; gap:6px; flex-wrap:wrap; max-width:100%; }
    .contract-actions .rm-btn { min-height:34px; height:34px; padding:0 10px !important; font-size:.84rem; white-space:nowrap; }
    .contract-actions form { display:inline-flex; max-width:100%; }
    .contract-action-icon { width:36px; height:36px; padding:0; justify-content:center; }
    .contract-more { position:relative; display:inline-flex; }
    .contract-more-toggle { width:36px; height:34px; border:0; border-radius:9px; background:#f1f5f9; color:#334155; font-size:1.1rem; display:inline-flex; align-items:center; justify-content:center; }
    .contract-more-toggle.is-open { background:#dbeafe; color:#1d4ed8; }
    .contract-more-menu { position:fixed; z-index:1050; min-width:200px; display:none; padding:6px; border:1px solid #dbe4ef; border-radius:10px; background:#fff; box-shadow:0 16px 34px rgba(15,23,42,.16); }
    .contract-more-menu.is-open { display:grid; gap:4px; }
    .contract-more-menu .rm-btn, .contract-more-menu form, .contract-more-menu button { width:100%; justify-content:flex-start; }
    .contract-more-menu form { display:block; }
    .contract-empty { min-height:250px; display:flex; flex-direction:column; align-items:center; justify-content:center; text-align:center; color:#64748b; padding:42px 18px; }
    .contract-empty i { font-size:3rem; color:#94a3b8; margin-bottom:14px; }
    .contract-empty-title { color:#334155; font-size:1.05rem; font-weight:700; margin-bottom:8px; }
    @media (max-width: 1200px) {
        .contract-filter-row > .contract-search-wrap,
        .contract-filter-row > .contract-select { max-width:none; }
        .contract-create-slot { margin-left:0; }
    }
    @media (max-width: 760px) {
        .contract-mode-grid { grid-template-columns:1fr; }
        .contract-filter-row { display:grid; grid-template-columns:1fr; }
        .contract-filter-row > .contract-search-wrap,
        .contract-filter-row > .contract-select,
        .contract-filter-row > .rm-btn,
        .contract-create-slot,
        .contract-create-slot .rm-btn { width:100%; max-width:100%; justify-content:center; }
        .contract-panel { padding:16px; }
    }
</style>

<div class="contract-page-shell">
<div class="contract-page-title">Hợp đồng</div>

<div class="contract-mode-grid">
    <a href="{{ route('user.contracts.index') }}" class="contract-mode-card {{ !$isMine ? 'active' : '' }}">
        <span class="contract-mode-icon"><i class="bi bi-file-earmark-check"></i></span>
        <span>
            <span class="contract-mode-title">Quản lý hợp đồng</span>
            <span class="contract-mode-desc d-block">Quản lý các hợp đồng bạn đã tạo cho người thuê.</span>
        </span>
    </a>
    <a href="{{ route('user.contracts.mine') }}" class="contract-mode-card {{ $isMine ? 'active' : '' }}">
        <span class="contract-mode-icon"><i class="bi bi-person-check"></i></span>
        <span>
            <span class="contract-mode-title">Hợp đồng của tôi</span>
            <span class="contract-mode-desc d-block">Xem các hợp đồng do chủ trọ tạo cho bạn.</span>
        </span>
    </a>
</div>

<div class="contract-panel">
    <form class="contract-filter-row" method="GET" action="{{ $indexRoute }}">
        <div class="contract-search-wrap">
            <i class="bi bi-search"></i>
            <input class="form-control contract-search" name="q" value="{{ $keyword }}" placeholder="{{ $isMine ? 'Mã HĐ, phòng' : 'Mã HĐ, khách thuê, phòng' }}">
        </div>
        <select class="form-select contract-select" name="property_id">
            <option value="all">Tất cả nhà trọ</option>
            <option value="standalone" @selected(($propertyFilter ?? 'all') === 'standalone')>Phòng trọ lẻ</option>
            @foreach(($filterProperties ?? collect()) as $property)
                <option value="{{ $property->id }}" @selected((string)($propertyFilter ?? 'all') === (string)$property->id)>{{ $property->name }}</option>
            @endforeach
        </select>
        <select class="form-select contract-select" name="rental_unit_id">
            <option value="all">Tất cả phòng</option>
            @foreach(($filterUnits ?? collect()) as $unit)
                <option value="{{ $unit->id }}" @selected((string)($unitFilter ?? 'all') === (string)$unit->id)>
                    {{ $unit->property?->name ?: 'Phòng lẻ' }} - {{ $unit->room_code ?: $unit->name }}
                </option>
            @endforeach
        </select>
        <select class="form-select contract-select" name="status">
            <option value="all">Tất cả trạng thái</option>
            @foreach($statusLabels as $value => $item)
                <option value="{{ $value }}" @selected($status === $value)>{{ $item[0] }}</option>
            @endforeach
            <option value="soon_expiring" @selected($status === 'soon_expiring')>Sắp hết hạn</option>
        </select>
        <button class="rm-btn blue" type="submit" style="height:48px;padding:0 26px"><i class="bi bi-search"></i> Lọc</button>
        <a class="rm-btn gray" href="{{ $indexRoute }}" style="height:48px;padding:0 24px"><i class="bi bi-arrow-clockwise"></i> Đặt lại</a>
        <div class="contract-create-slot">
            @unless($isMine)
                <a href="{{ route('user.contracts.create') }}" class="rm-btn primary" style="height:48px;padding:0 24px"><i class="bi bi-file-earmark-plus"></i> Tạo hợp đồng</a>
            @endunless
        </div>
    </form>

    <div class="contract-status-row">
        @foreach(['all'=>'Tất cả','active'=>'Hiệu lực','soon_expiring'=>'Sắp hết hạn','expired'=>'Quá hạn','ended'=>'Kết thúc','liquidated'=>'Thanh lý'] as $value => $label)
            <a class="contract-status-pill {{ ($status ?: 'all') === $value ? 'active' : '' }}" href="{{ $indexRoute . '?' . http_build_query(array_filter(['status' => $value, 'q' => $keyword ?: null, 'property_id' => ($propertyFilter ?? 'all') !== 'all' ? $propertyFilter : null, 'rental_unit_id' => ($unitFilter ?? 'all') !== 'all' ? $unitFilter : null], fn($item) => $item !== null && $item !== '')) }}">
                {{ $label }} <span>{{ $contractCounts[$value] ?? 0 }}</span>
            </a>
        @endforeach
    </div>
</div>

<div class="contract-panel contract-table-card rm-table-wrap">
    <table class="rm-table {{ $isMine ? 'contract-table-mine' : 'contract-table-managed' }}">
        <thead>
            @if($isMine)
                <tr>
                    <th>Mã HĐ</th>
                    <th>Nhà / Phòng</th>
                    <th>Chủ trọ</th>
                    <th>Đại diện</th>
                    <th>Hiệu lực đến</th>
                    <th>Trạng thái</th>
                    <th>Thao tác</th>
                </tr>
            @else
                <tr>
                    <th>Mã HĐ</th>
                    <th>Nhà / Phòng</th>
                    <th>Đại diện</th>
                    <th>Số người thuê</th>
                    <th>Ngày ký</th>
                    <th>Hiệu lực đến</th>
                    <th>Trạng thái</th>
                    <th>Thao tác</th>
                </tr>
            @endif
        </thead>
        <tbody>
        @forelse($contracts as $contract)
            @php
                $rep = $contract->tenants->firstWhere('pivot.role', 'representative') ?: $contract->tenants->first();
                $isSoon = $contract->status === 'active' && $contract->end_date && $contract->end_date->toDateString() >= now()->toDateString() && $contract->end_date->toDateString() <= now()->addDays(30)->toDateString();
                $badge = $isSoon ? ['Sắp hết hạn', 'orange'] : ($statusLabels[$contract->status] ?? ['Khác','gray']);
            @endphp
            <tr>
                <td><strong>{{ $contract->contract_code }}</strong></td>
                <td>
                    {{ $contract->property?->name ?: 'Phòng lẻ' }}
                    <br><small>{{ $contract->rentalUnit?->room_code ?: $contract->rentalUnit?->name }}</small>
                </td>
                @if($isMine)
                    <td>{{ $contract->owner?->name ?? '-' }}<br><small>{{ $contract->owner?->phone ?: $contract->owner?->email }}</small></td>
                    <td>{{ $rep?->full_name ?? '-' }}</td>
                    <td>{{ optional($contract->end_date)->format('d/m/Y') ?: 'Không thời hạn' }}</td>
                    <td><span class="rm-badge {{ $badge[1] }}">{{ $badge[0] }}</span></td>
                    <td>
                        <div class="contract-actions">
                            <a class="rm-btn gray" href="{{ route('user.contracts.show', $contract) }}"><i class="bi bi-eye"></i> Xem</a>
                            <div class="contract-more">
                                <button class="contract-more-toggle" type="button" title="Thao tác khác"><i class="bi bi-three-dots-vertical"></i></button>
                                <div class="contract-more-menu">
                                    @if($isMine && ($contract->latestRenewal?->status ?? null) === 'pending_tenant')
                                        <form method="POST" action="{{ route('user.contracts.renewals.accept', $contract->latestRenewal) }}">@csrf<button class="rm-btn primary" type="submit">Đồng ý gia hạn</button></form>
                                        <form method="POST" action="{{ route('user.contracts.renewals.reject', $contract->latestRenewal) }}" onsubmit="const n=prompt('Lý do từ chối gia hạn:'); this.tenant_note.value=n || ''; return confirm('Từ chối đề xuất gia hạn?');">@csrf<input type="hidden" name="tenant_note"><button class="rm-btn red" type="submit">Từ chối gia hạn</button></form>
                                    @endif
                                    @if($contract->status === 'pending_confirmation' && $isMine)
                                        <form method="POST" action="{{ route('user.contracts.accept', $contract) }}">@csrf<button class="rm-btn primary" type="submit">Đồng ý hợp đồng</button></form>
                                        <form method="POST" action="{{ route('user.contracts.reject', $contract) }}" onsubmit="return confirm('Từ chối hợp đồng này?')">@csrf<button class="rm-btn red" type="submit">Từ chối hợp đồng</button></form>
                                    @endif
                                    @if(!$isMine && $contract->status === 'draft')
                                        <a class="rm-btn blue" href="{{ route('user.contracts.edit', $contract) }}"><i class="bi bi-pencil"></i> Sửa</a>
                                        <form method="POST" action="{{ route('user.contracts.destroy', $contract) }}" onsubmit="return confirm('Xóa hợp đồng nháp này?')">@csrf @method('DELETE')<button class="rm-btn red" type="submit">Xóa</button></form>
                                        <form method="POST" action="{{ route('user.contracts.send-confirmation', $contract) }}">@csrf<button class="rm-btn primary" type="submit">Gửi xác nhận</button></form>
                                    @endif
                                    @if(!$isMine && $contract->status === 'pending_confirmation')
                                        <form method="POST" action="{{ route('user.contracts.send-confirmation', $contract) }}">@csrf<button class="rm-btn blue" type="submit">Gửi lại</button></form>
                                        <form method="POST" action="{{ route('user.contracts.cancel', $contract) }}" onsubmit="return confirm('Hủy hợp đồng đang chờ xác nhận?')">@csrf<button class="rm-btn red" type="submit">Hủy</button></form>
                                    @endif
                                    @if($contract->status === 'active')
                                        <a class="rm-btn blue" href="{{ route('user.contracts.pdf', $contract) }}"><i class="bi bi-filetype-pdf"></i> PDF</a>
                                        <a class="rm-btn gray" target="_blank" href="{{ route('user.contracts.print', $contract) }}"><i class="bi bi-printer"></i> In hợp đồng</a>
                                    @endif
                                    @if(!$isMine && $contract->status === 'active')
                                        <a class="rm-btn blue" href="{{ route('user.contracts.renew.create', $contract) }}"><i class="bi bi-arrow-repeat"></i> Gia hạn</a>
                                        <form method="POST" action="{{ route('user.contracts.liquidate', $contract) }}" onsubmit="const n=prompt('Ghi chú thanh lý:'); this.liquidation_note.value=n || ''; return confirm('Thanh lý hợp đồng này?');">@csrf<input type="hidden" name="liquidation_note"><button class="rm-btn orange" type="submit">Thanh lý</button></form>
                                    @endif
                                    @if(($contract->renewals_count ?? 0) > 0)
                                        <a class="rm-btn gray" target="_blank" href="{{ route('user.contracts.renewal.print', $contract) }}"><i class="bi bi-file-earmark-plus"></i> Phụ lục</a>
                                    @endif
                                    @if($contract->status === 'liquidated')
                                        <a class="rm-btn gray" target="_blank" href="{{ route('user.contracts.liquidation.print', $contract) }}"><i class="bi bi-file-earmark-check"></i> BB thanh lý</a>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </td>
                @else
                    <td>{{ $rep?->full_name ?? '-' }}</td>
                    <td>{{ $contract->tenants->count() }} người</td>
                    <td>{{ optional($contract->signed_at)->format('d/m/Y') ?: optional($contract->created_at)->format('d/m/Y') }}</td>
                    <td>{{ optional($contract->end_date)->format('d/m/Y') ?: 'Không thời hạn' }}</td>
                    <td><span class="rm-badge {{ $badge[1] }}">{{ $badge[0] }}</span></td>
                    <td>
                        <div class="contract-actions">
                            <a class="rm-btn gray" href="{{ route('user.contracts.show', $contract) }}"><i class="bi bi-eye"></i> Xem</a>
                            <div class="contract-more">
                                <button class="contract-more-toggle" type="button" title="Thao tác khác"><i class="bi bi-three-dots-vertical"></i></button>
                                <div class="contract-more-menu">
                                    @if($isMine && ($contract->latestRenewal?->status ?? null) === 'pending_tenant')
                                        <form method="POST" action="{{ route('user.contracts.renewals.accept', $contract->latestRenewal) }}">@csrf<button class="rm-btn primary" type="submit">Đồng ý gia hạn</button></form>
                                        <form method="POST" action="{{ route('user.contracts.renewals.reject', $contract->latestRenewal) }}" onsubmit="const n=prompt('Lý do từ chối gia hạn:'); this.tenant_note.value=n || ''; return confirm('Từ chối đề xuất gia hạn?');">@csrf<input type="hidden" name="tenant_note"><button class="rm-btn red" type="submit">Từ chối gia hạn</button></form>
                                    @endif
                                    @if($contract->status === 'pending_confirmation' && $isMine)
                                        <form method="POST" action="{{ route('user.contracts.accept', $contract) }}">@csrf<button class="rm-btn primary" type="submit">Đồng ý hợp đồng</button></form>
                                        <form method="POST" action="{{ route('user.contracts.reject', $contract) }}" onsubmit="return confirm('Từ chối hợp đồng này?')">@csrf<button class="rm-btn red" type="submit">Từ chối hợp đồng</button></form>
                                    @endif
                                    @if(!$isMine && $contract->status === 'draft')
                                        <a class="rm-btn blue" href="{{ route('user.contracts.edit', $contract) }}"><i class="bi bi-pencil"></i> Sửa</a>
                                        <form method="POST" action="{{ route('user.contracts.destroy', $contract) }}" onsubmit="return confirm('Xóa hợp đồng nháp này?')">@csrf @method('DELETE')<button class="rm-btn red" type="submit">Xóa</button></form>
                                        <form method="POST" action="{{ route('user.contracts.send-confirmation', $contract) }}">@csrf<button class="rm-btn primary" type="submit">Gửi xác nhận</button></form>
                                    @endif
                                    @if(!$isMine && $contract->status === 'pending_confirmation')
                                        <form method="POST" action="{{ route('user.contracts.send-confirmation', $contract) }}">@csrf<button class="rm-btn blue" type="submit">Gửi lại</button></form>
                                        <form method="POST" action="{{ route('user.contracts.cancel', $contract) }}" onsubmit="return confirm('Hủy hợp đồng đang chờ xác nhận?')">@csrf<button class="rm-btn red" type="submit">Hủy</button></form>
                                    @endif
                                    @if($contract->status === 'active')
                                        <a class="rm-btn blue" href="{{ route('user.contracts.pdf', $contract) }}"><i class="bi bi-filetype-pdf"></i> PDF</a>
                                        <a class="rm-btn gray" target="_blank" href="{{ route('user.contracts.print', $contract) }}"><i class="bi bi-printer"></i> In hợp đồng</a>
                                    @endif
                                    @if(!$isMine && $contract->status === 'active')
                                        <a class="rm-btn blue" href="{{ route('user.contracts.renew.create', $contract) }}"><i class="bi bi-arrow-repeat"></i> Gia hạn</a>
                                        <form method="POST" action="{{ route('user.contracts.liquidate', $contract) }}" onsubmit="const n=prompt('Ghi chú thanh lý:'); this.liquidation_note.value=n || ''; return confirm('Thanh lý hợp đồng này?');">@csrf<input type="hidden" name="liquidation_note"><button class="rm-btn orange" type="submit">Thanh lý</button></form>
                                    @endif
                                    @if(($contract->renewals_count ?? 0) > 0)
                                        <a class="rm-btn gray" target="_blank" href="{{ route('user.contracts.renewal.print', $contract) }}"><i class="bi bi-file-earmark-plus"></i> Phụ lục</a>
                                    @endif
                                    @if($contract->status === 'liquidated')
                                        <a class="rm-btn gray" target="_blank" href="{{ route('user.contracts.liquidation.print', $contract) }}"><i class="bi bi-file-earmark-check"></i> BB thanh lý</a>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </td>
                @endif
            </tr>
        @empty
            <tr>
                <td colspan="{{ $isMine ? 7 : 8 }}">
                    <div class="contract-empty">
                        <i class="bi bi-file-earmark-text"></i>
                        <div class="contract-empty-title">{{ $isMine ? 'Chưa có hợp đồng nào được liên kết với tài khoản của bạn.' : 'Chưa có hợp đồng nào' }}</div>
                        @unless($isMine)
                            <div class="mb-3">Hãy tạo hợp đồng từ phòng đang trống.</div>
                            <a href="{{ route('user.contracts.create') }}" class="rm-btn blue"><i class="bi bi-plus-lg"></i> Tạo hợp đồng</a>
                        @endunless
                    </div>
                </td>
            </tr>
        @endforelse
        </tbody>
    </table>
</div>

{{ $contracts->links() }}
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const closeMenus = () => {
            document.querySelectorAll('.contract-more-menu.is-open').forEach((menu) => menu.classList.remove('is-open'));
            document.querySelectorAll('.contract-more-toggle.is-open').forEach((button) => button.classList.remove('is-open'));
        };

        const positionMenu = (button, menu) => {
            const rect = button.getBoundingClientRect();
            menu.classList.add('is-open');
            button.classList.add('is-open');

            const menuRect = menu.getBoundingClientRect();
            const gap = 8;
            let left = rect.right - menuRect.width;
            let top = rect.bottom + gap;

            if (left < gap) {
                left = gap;
            }

            if (left + menuRect.width > window.innerWidth - gap) {
                left = window.innerWidth - menuRect.width - gap;
            }

            if (top + menuRect.height > window.innerHeight - gap) {
                top = rect.top - menuRect.height - gap;
            }

            menu.style.left = `${Math.max(gap, left)}px`;
            menu.style.top = `${Math.max(gap, top)}px`;
        };

        document.querySelectorAll('.contract-more-toggle').forEach((button) => {
            button.addEventListener('click', function (event) {
                event.preventDefault();
                event.stopPropagation();

                const menu = button.closest('.contract-more')?.querySelector('.contract-more-menu');
                const isOpen = menu?.classList.contains('is-open');
                closeMenus();

                if (menu && !isOpen) {
                    positionMenu(button, menu);
                }
            });
        });

        document.addEventListener('click', function (event) {
            if (!event.target.closest('.contract-more-menu')) {
                closeMenus();
            }
        });

        window.addEventListener('scroll', closeMenus, true);
        window.addEventListener('resize', closeMenus);
    });
</script>
@endsection
