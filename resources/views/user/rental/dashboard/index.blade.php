@extends('layouts.user.app')

@section('content')
@include('user.rental._style')
@php
    $cards = [
        ['label' => 'Nhà trọ', 'value' => $stats['properties'], 'icon' => 'bi-building', 'tone' => 'blue'],
        ['label' => 'Tổng phòng', 'value' => $stats['units'], 'icon' => 'bi-door-open', 'tone' => 'gray'],
        ['label' => 'Đang thuê', 'value' => $stats['occupied_units'], 'icon' => 'bi-person-check', 'tone' => 'green'],
        ['label' => 'Đang trống', 'value' => $stats['vacant_units'], 'icon' => 'bi-house-check', 'tone' => 'orange'],
        ['label' => 'Khách thuê', 'value' => $stats['tenants'], 'icon' => 'bi-people', 'tone' => 'blue'],
        ['label' => 'Hợp đồng hiệu lực', 'value' => $stats['active_contracts'], 'icon' => 'bi-file-earmark-text', 'tone' => 'green'],
        ['label' => 'Sắp hết hạn', 'value' => $stats['soon_expiring'], 'icon' => 'bi-calendar2-week', 'tone' => 'orange'],
        ['label' => 'Hóa đơn chưa thu', 'value' => $stats['unpaid_invoices'], 'icon' => 'bi-receipt', 'tone' => 'red'],
    ];
@endphp

<style>
    .rdb-grid { display:grid; grid-template-columns:repeat(4,minmax(0,1fr)); gap:14px; margin-bottom:16px; }
    .rdb-card { background:#fff; border:1.5px solid #dbe4ef; border-radius:14px; padding:16px; box-shadow:0 10px 24px rgba(15,23,42,.06); display:flex; gap:12px; align-items:center; min-height:94px; }
    .rdb-icon { width:44px; height:44px; border-radius:12px; display:grid; place-items:center; font-size:1.3rem; flex:0 0 auto; }
    .rdb-icon.blue { background:#dbeafe; color:#1d4ed8; }
    .rdb-icon.green { background:#dcfce7; color:#15803d; }
    .rdb-icon.orange { background:#ffedd5; color:#c2410c; }
    .rdb-icon.red { background:#fee2e2; color:#b91c1c; }
    .rdb-icon.gray { background:#f1f5f9; color:#475569; }
    .rdb-label { color:#64748b; font-size:.78rem; font-weight:800; }
    .rdb-value { color:#0f172a; font-size:1.45rem; font-weight:950; line-height:1.2; }
    .rdb-panels { display:grid; grid-template-columns:1.35fr .95fr; gap:16px; }
    .rdb-money-row { display:grid; grid-template-columns:1fr 1fr; gap:14px; margin-bottom:16px; }
    .rdb-money { background:#fff; border:1.5px solid #dbe4ef; border-radius:14px; padding:16px; box-shadow:0 10px 24px rgba(15,23,42,.06); }
    .rdb-money strong { display:block; font-size:1.35rem; color:#0f766e; }
    .rdb-chart { display:flex; align-items:end; gap:12px; min-height:220px; padding-top:12px; }
    .rdb-bar-item { flex:1; display:flex; flex-direction:column; align-items:center; gap:8px; min-width:52px; }
    .rdb-bar { width:100%; max-width:46px; min-height:8px; background:#10b981; border-radius:8px 8px 2px 2px; }
    .rdb-bar-label { font-size:.72rem; color:#64748b; font-weight:800; }
    .rdb-bar-value { font-size:.7rem; color:#0f172a; white-space:nowrap; }
    .rdb-list { display:flex; flex-direction:column; gap:10px; }
    .rdb-list-item { border:1px solid #e2e8f0; border-radius:12px; padding:12px; display:flex; justify-content:space-between; gap:12px; align-items:flex-start; }
    .rdb-list-title { font-weight:900; color:#0f172a; }
    .rdb-list-sub { font-size:.75rem; color:#64748b; margin-top:3px; }
    @media (max-width: 1100px) { .rdb-grid { grid-template-columns:repeat(2,minmax(0,1fr)); } .rdb-panels,.rdb-money-row { grid-template-columns:1fr; } }
    @media (max-width: 640px) { .rdb-grid { grid-template-columns:1fr; } .rdb-chart { overflow-x:auto; align-items:end; } .rdb-bar-item { min-width:68px; } }
</style>

<div class="rm-head">
    <div>
        <div class="rm-title"><i class="bi bi-speedometer2 text-success"></i> Tổng quan quản lý trọ</div>
        <div class="text-muted mt-1">Theo dõi phòng, hợp đồng, hóa đơn và công nợ của các nhà trọ.</div>
    </div>
    <div class="d-flex gap-2 flex-wrap">
        <a href="{{ route('user.rental-properties.create') }}" class="rm-btn primary"><i class="bi bi-plus-circle"></i> Thêm nhà trọ</a>
        <a href="{{ route('user.invoices.create') }}" class="rm-btn blue"><i class="bi bi-receipt"></i> Tạo hóa đơn</a>
    </div>
</div>

<div class="rdb-grid">
    @foreach($cards as $card)
        <div class="rdb-card">
            <div class="rdb-icon {{ $card['tone'] }}"><i class="bi {{ $card['icon'] }}"></i></div>
            <div>
                <div class="rdb-label">{{ $card['label'] }}</div>
                <div class="rdb-value">{{ number_format($card['value'], 0, ',', '.') }}</div>
            </div>
        </div>
    @endforeach
</div>

<div class="rdb-money-row">
    <div class="rdb-money">
        <div class="rdb-label">Doanh thu tháng này</div>
        <strong>{{ number_format($stats['revenue_this_month'], 0, ',', '.') }}đ</strong>
        <div class="text-muted small mt-1">Tính theo các hóa đơn đã thanh toán.</div>
    </div>
    <div class="rdb-money">
        <div class="rdb-label">Tổng công nợ</div>
        <strong style="color:#dc2626">{{ number_format($stats['debt_amount'], 0, ',', '.') }}đ</strong>
        <div class="text-muted small mt-1">Tính theo hóa đơn chưa thanh toán hoặc quá hạn.</div>
    </div>
</div>

<div class="rdb-panels">
    <div class="rm-card">
        <div class="rm-title mb-2" style="font-size:1.05rem"><i class="bi bi-bar-chart text-success"></i> Doanh thu 6 tháng gần nhất</div>
        <div class="rdb-chart">
            @foreach($revenueChart as $item)
                @php $height = max(8, round(($item['total'] / $maxRevenue) * 180)); @endphp
                <div class="rdb-bar-item">
                    <div class="rdb-bar-value">{{ number_format($item['total'], 0, ',', '.') }}đ</div>
                    <div class="rdb-bar" style="height:{{ $height }}px"></div>
                    <div class="rdb-bar-label">{{ $item['label'] }}</div>
                </div>
            @endforeach
        </div>
    </div>

    <div class="rm-card">
        <div class="rm-title mb-3" style="font-size:1.05rem"><i class="bi bi-exclamation-circle text-danger"></i> Công nợ cần xử lý</div>
        <div class="rdb-list">
            @forelse($debtInvoices as $invoice)
                @php $rep = $invoice->contract?->tenants?->firstWhere('pivot.role', 'representative') ?: $invoice->contract?->tenants?->first(); @endphp
                <div class="rdb-list-item">
                    <div>
                        <div class="rdb-list-title">{{ $invoice->invoice_code }}</div>
                        <div class="rdb-list-sub">{{ $invoice->rentalUnit?->name }} - {{ $rep?->full_name ?? 'Chưa có khách' }}</div>
                    </div>
                    <div class="rm-money">{{ number_format($invoice->debt_amount, 0, ',', '.') }}đ</div>
                </div>
            @empty
                <div class="rm-empty">Chưa có công nợ.</div>
            @endforelse
        </div>
    </div>
</div>

<div class="rdb-panels mt-3">
    <div class="rm-card">
        <div class="rm-title mb-3" style="font-size:1.05rem"><i class="bi bi-building text-success"></i> Nhà trọ gần đây</div>
        <div class="rm-table-wrap">
            <table class="rm-table">
                <thead><tr><th>Nhà trọ</th><th>Địa chỉ</th><th>Phòng</th><th>Trống/Thuê</th></tr></thead>
                <tbody>
                @forelse($propertySummaries as $property)
                    <tr>
                        <td><strong>{{ $property->name }}</strong></td>
                        <td>{{ $property->address }}</td>
                        <td>{{ $property->rental_units_count }}</td>
                        <td>{{ $property->vacant_units_count }} / {{ $property->occupied_units_count }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4"><div class="rm-empty">Chưa có nhà trọ nào.</div></td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="rm-card">
        <div class="rm-title mb-3" style="font-size:1.05rem"><i class="bi bi-file-earmark-text text-success"></i> Hợp đồng mới</div>
        <div class="rdb-list">
            @forelse($latestContracts as $contract)
                @php
                    $rep = $contract->tenants->firstWhere('pivot.role', 'representative') ?: $contract->tenants->first();
                    $isSoon = $contract->status === 'active'
                        && $contract->end_date
                        && $contract->end_date->toDateString() >= now()->toDateString()
                        && $contract->end_date->toDateString() <= now()->addDays(30)->toDateString();
                @endphp
                <div class="rdb-list-item">
                    <div>
                        <div class="rdb-list-title">{{ $contract->contract_code }}</div>
                        <div class="rdb-list-sub">{{ $contract->rentalUnit?->name }} - {{ $rep?->full_name ?? 'Chưa có khách' }}</div>
                    </div>
                    <span class="rm-badge {{ $isSoon ? 'orange' : ($contract->status === 'active' ? 'green' : 'gray') }}">
                        {{ $isSoon ? 'Sắp hết hạn' : $contract->status }}
                    </span>
                </div>
            @empty
                <div class="rm-empty">Chưa có hợp đồng.</div>
            @endforelse
        </div>
    </div>
</div>
@endsection
