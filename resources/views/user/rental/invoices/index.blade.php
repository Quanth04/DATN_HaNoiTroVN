@extends('layouts.user.app')

@section('content')
@include('user.rental._style')
@php
    $statusLabels = [
        'unpaid' => ['Chưa thanh toán', 'orange'],
        'paid' => ['Đã thanh toán', 'green'],
        'overdue' => ['Quá hạn', 'red'],
        'cancelled' => ['Đã hủy', 'gray'],
    ];
    $statusFilters = [
        'all' => ['Tất cả', 'blue'],
        'unpaid' => ['Chưa thanh toán', 'orange'],
        'overdue' => ['Quá hạn', 'red'],
        'paid' => ['Đã thanh toán', 'green'],
        'cancelled' => ['Đã hủy', 'gray'],
    ];
@endphp

<div class="rm-head">
    <div class="rm-title"><i class="bi bi-receipt-cutoff text-success"></i> Hóa đơn</div>
    <a href="{{ route('user.invoices.create') }}" class="rm-btn primary">
        <i class="bi bi-plus-circle"></i> Tạo hóa đơn
    </a>
</div>

<div class="rm-stats-grid">
    <div class="rm-stat">
        <span>Tổng phát sinh</span>
        <strong>{{ number_format($invoiceSummary['total'] ?? 0, 0, ',', '.') }}đ</strong>
    </div>
    <div class="rm-stat">
        <span>Đã thu</span>
        <strong class="text-success">{{ number_format($invoiceSummary['paid'] ?? 0, 0, ',', '.') }}đ</strong>
    </div>
    <div class="rm-stat">
        <span>Công nợ</span>
        <strong class="text-danger">{{ number_format($invoiceSummary['debt'] ?? 0, 0, ',', '.') }}đ</strong>
    </div>
</div>

<form class="rm-filter mt-3" method="GET">
    <input class="form-control" name="q" value="{{ $keyword }}" placeholder="Mã hóa đơn, phòng, khách thuê">
    <input type="number" min="1" max="12" class="form-control" name="month" value="{{ $month }}" placeholder="Tháng">
    <input type="number" min="2020" max="2100" class="form-control" name="year" value="{{ $year }}" placeholder="Năm">
    <select class="form-select" name="status">
        <option value="all">Tất cả trạng thái</option>
        @foreach($statusLabels as $value => $item)
            <option value="{{ $value }}" @selected($status === $value)>{{ $item[0] }}</option>
        @endforeach
    </select>
    <button class="rm-btn blue" type="submit"><i class="bi bi-search"></i> Lọc</button>
    <a class="rm-btn gray" href="{{ route('user.invoices.index') }}">Đặt lại</a>
</form>

<div class="rm-filter">
    @foreach($statusFilters as $value => [$label, $color])
        <a class="rm-badge {{ ($status ?: 'all') === $value ? $color : 'gray' }}" href="{{ route('user.invoices.index', array_filter(['status' => $value === 'all' ? null : $value, 'q' => $keyword, 'month' => $month, 'year' => $year])) }}">
            {{ $label }} {{ $invoiceCounts[$value] ?? 0 }}
        </a>
    @endforeach
</div>

<div class="rm-card rm-table-wrap">
    <table class="rm-table">
        <thead>
            <tr>
                <th>Mã</th>
                <th>Phòng</th>
                <th>Đại diện</th>
                <th>Tháng</th>
                <th>Tiền phòng</th>
                <th>Điện</th>
                <th>Nước</th>
                <th>Dịch vụ</th>
                <th>Tổng</th>
                <th>Còn nợ</th>
                <th>Trạng thái</th>
                <th></th>
            </tr>
        </thead>
        <tbody>
        @forelse($invoices as $invoice)
            @php
                $rep = $invoice->contract?->tenants?->firstWhere('pivot.role', 'representative') ?: $invoice->contract?->tenants?->first();
                $badge = $statusLabels[$invoice->status] ?? ['Khác', 'gray'];
                $serviceTotal = $invoice->service_amount + $invoice->internet_amount + $invoice->garbage_amount + $invoice->parking_amount + $invoice->other_amount;
            @endphp
            <tr>
                <td>
                    <strong>{{ $invoice->invoice_code }}</strong>
                    @if($invoice->due_date)
                        <br><small>Hạn: {{ $invoice->due_date->format('d/m/Y') }}</small>
                    @endif
                </td>
                <td>
                    <strong>{{ $invoice->rentalUnit?->name }}</strong><br>
                    <small>{{ $invoice->rentalUnit?->property?->name }}</small>
                </td>
                <td>{{ $rep?->full_name ?? '-' }}</td>
                <td>{{ str_pad($invoice->month, 2, '0', STR_PAD_LEFT) }}/{{ $invoice->year }}</td>
                <td>{{ number_format($invoice->room_amount, 0, ',', '.') }}đ</td>
                <td>{{ number_format($invoice->electricity_amount, 0, ',', '.') }}đ</td>
                <td>{{ number_format($invoice->water_amount, 0, ',', '.') }}đ</td>
                <td>{{ number_format($serviceTotal, 0, ',', '.') }}đ</td>
                <td class="rm-money">{{ number_format($invoice->total_amount, 0, ',', '.') }}đ</td>
                <td class="{{ $invoice->debt_amount > 0 ? 'text-danger fw-bold' : '' }}">
                    {{ number_format($invoice->debt_amount, 0, ',', '.') }}đ
                </td>
                <td><span class="rm-badge {{ $badge[1] }}">{{ $badge[0] }}</span></td>
                <td>
                    <div class="rm-actions">
                        @if($invoice->status !== 'paid')
                            <form method="POST" action="{{ route('user.invoices.mark-paid', $invoice) }}" onsubmit="return confirm('Đánh dấu hóa đơn đã thanh toán?')">
                                @csrf
                                <button class="rm-btn primary" type="submit">Đã thanh toán</button>
                            </form>
                            <a class="rm-btn gray" href="{{ route('user.invoices.edit', $invoice) }}">
                                <i class="bi bi-pencil"></i> Sửa
                            </a>
                            @if($invoice->status !== 'cancelled')
                                <form method="POST" action="{{ route('user.invoices.destroy', $invoice) }}" onsubmit="return confirm('Hủy hóa đơn này?')">
                                    @csrf
                                    @method('DELETE')
                                    <button class="rm-btn red" type="submit"><i class="bi bi-trash"></i></button>
                                </form>
                            @endif
                        @else
                            <span class="text-muted small">{{ optional($invoice->paid_at)->format('d/m/Y H:i') }}</span>
                        @endif
                    </div>
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="12">
                    <div class="rm-empty">
                        <i class="bi bi-receipt" style="font-size:2rem"></i>
                        <div class="mt-2">Chưa có hóa đơn nào.</div>
                    </div>
                </td>
            </tr>
        @endforelse
        </tbody>
    </table>
</div>

{{ $invoices->links() }}
@endsection
