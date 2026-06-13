@extends('layouts.admin.app')

@section('content')
<div class="container-fluid">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4 class="mb-0">Giao dịch nạp tiền</h4>
        <div class="btn-group">
            @foreach(['pending' => 'Chờ xác nhận', 'success' => 'Thành công', 'failed' => 'Từ chối', 'all' => 'Tất cả'] as $key => $label)
                <a href="{{ route('admin.wallet-transactions.index', ['status' => $key]) }}"
                    class="btn btn-sm {{ $status === $key ? 'btn-primary' : 'btn-outline-primary' }}">
                    {{ $label }}
                </a>
            @endforeach
        </div>
    </div>

    @if(session('success')) <div class="alert alert-success">{{ session('success') }}</div> @endif
    @if(session('error')) <div class="alert alert-danger">{{ session('error') }}</div> @endif

    <div class="card shadow-sm border-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Mã GD</th>
                        <th>Người nạp</th>
                        <th>Số tiền</th>
                        <th>Ngân hàng</th>
                        <th>Trạng thái</th>
                        <th>Ngày tạo</th>
                        <th class="text-end">Thao tác</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($transactions as $transaction)
                        <tr>
                            <td>
                                <strong>{{ $transaction->transaction_code }}</strong>
                                <div class="small text-muted">{{ $transaction->bank_transaction_id }}</div>
                            </td>
                            <td>
                                {{ $transaction->user?->name }}
                                <div class="small text-muted">ID: {{ $transaction->user_id }}</div>
                            </td>
                            <td class="fw-bold text-primary">{{ number_format($transaction->amount, 0, ',', '.') }}đ</td>
                            <td>
                                {{ $transaction->bank_name }}
                                <div class="small text-muted">{{ $transaction->bank_account_number }}</div>
                            </td>
                            <td>
                                <span class="badge bg-{{ $transaction->status === 'success' ? 'success' : ($transaction->status === 'pending' ? 'warning text-dark' : 'secondary') }}">
                                    {{ $transaction->status }}
                                </span>
                            </td>
                            <td>{{ $transaction->created_at?->format('d/m/Y H:i') }}</td>
                            <td class="text-end">
                                @if($transaction->status === 'pending')
                                    <form method="POST" action="{{ route('admin.wallet-transactions.confirm', $transaction) }}" class="d-inline"
                                        onsubmit="return confirm('Xác nhận đã nhận tiền và cộng vào ví?')">
                                        @csrf
                                        <button class="btn btn-sm btn-success">Xác nhận đã nhận tiền</button>
                                    </form>
                                    <form method="POST" action="{{ route('admin.wallet-transactions.reject', $transaction) }}" class="d-inline"
                                        onsubmit="return confirm('Từ chối giao dịch này?')">
                                        @csrf
                                        <button class="btn btn-sm btn-outline-danger">Từ chối</button>
                                    </form>
                                @else
                                    <span class="text-muted small">Đã xử lý</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center text-muted py-4">Chưa có giao dịch.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-3">
        {{ $transactions->links() }}
    </div>
</div>
@endsection
