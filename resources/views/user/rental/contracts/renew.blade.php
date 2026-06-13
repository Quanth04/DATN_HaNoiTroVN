@extends('layouts.user.app')

@section('content')
@include('user.rental._style')
@php
    $rep = $contract->tenants->firstWhere('pivot.role', 'representative') ?: $contract->tenants->first();
    $property = $contract->property;
    $unit = $contract->rentalUnit;
    $place = $property?->address ?: collect([$property?->street_address, $property?->ward, $property?->district, $property?->province])->filter()->join(', ');
    $signedDate = $contract->signed_at ?: $contract->confirmed_at ?: $contract->start_date ?: $contract->created_at;
    $nextNo = str_pad($contract->renewals->count() + 1, 2, '0', STR_PAD_LEFT);
    $appendixCode = 'PLGH-' . $contract->contract_code . '-' . $nextNo;
@endphp

<style>
    .renew-grid { display:grid; grid-template-columns:minmax(320px, 480px) 1fr; gap:18px; align-items:start; }
    .renew-card { background:#fff; border:1px solid #dbe4ef; border-radius:12px; box-shadow:0 10px 26px rgba(15,23,42,.05); padding:20px; }
    .renew-preview { background:#fff; border:1px solid #dbe4ef; border-radius:12px; min-height:720px; padding:28px 36px; font-family:"Times New Roman", Times, serif; color:#111; font-size:14px; line-height:1.55; }
    .renew-preview h2 { text-align:center; font-size:18px; margin:22px 0 28px; text-transform:uppercase; }
    .renew-preview .center { text-align:center; font-weight:700; }
    .renew-preview .dash { text-align:center; margin:6px 0 18px; }
    .renew-preview .line { display:inline-block; min-width:120px; border-bottom:1px dotted #333; padding:0 4px; }
    .renew-preview .line.long { min-width:280px; }
    .renew-preview .line.full { display:block; width:100%; min-height:22px; }
    .renew-preview .article { margin-top:16px; font-weight:700; text-transform:uppercase; }
    .renew-preview .sign { display:grid; grid-template-columns:1fr 1fr; gap:50px; margin-top:42px; text-align:center; font-weight:700; }
    .renew-preview .hint { display:block; margin-top:4px; font-weight:400; font-style:italic; }
    @media (max-width: 1100px) {
        .renew-grid { grid-template-columns:1fr; }
    }
</style>

<div class="rm-head">
    <div class="rm-title"><i class="bi bi-file-earmark-plus text-success"></i> Gia hạn hợp đồng {{ $contract->contract_code }}</div>
    <div class="rm-actions">
        <a href="{{ route('user.contracts.show', $contract) }}" class="rm-btn gray"><i class="bi bi-arrow-left"></i> Quay lại</a>
    </div>
</div>

<div class="renew-grid">
    <form method="POST" action="{{ route('user.contracts.renew', $contract) }}" class="renew-card" id="renewForm">
        @csrf
        <div class="rm-title mb-3" style="font-size:1.05rem">Thông tin gia hạn</div>

        <div class="mb-3">
            <label class="rm-label">Ngày kết thúc hiện tại</label>
            <input class="form-control" value="{{ optional($contract->end_date)->format('d/m/Y') ?: 'Không thời hạn' }}" disabled>
        </div>

        <div class="mb-3">
            <label class="rm-label">Gia hạn đến ngày <span class="text-danger">*</span></label>
            <input type="date" class="form-control @error('end_date') is-invalid @enderror" name="end_date" id="renewEndDate" value="{{ old('end_date') }}" required>
            @error('end_date')<div class="invalid-feedback">{{ $message }}</div>@enderror
        </div>

        <div class="mb-3">
            <label class="rm-label">Giá thuê đề xuất</label>
            <input type="number" min="0" class="form-control" name="proposed_rent_price" id="renewRent" value="{{ old('proposed_rent_price', $contract->rent_price) }}">
        </div>

        <div class="mb-3">
            <label class="rm-label">Tiền cọc đề xuất</label>
            <input type="number" min="0" class="form-control" name="proposed_deposit_amount" id="renewDeposit" value="{{ old('proposed_deposit_amount', $contract->deposit_amount) }}">
        </div>

        <div class="mb-3">
            <label class="rm-label">Ghi chú gia hạn</label>
            <textarea class="form-control" rows="4" name="note" id="renewNote">{{ old('note') }}</textarea>
        </div>

        <div class="alert alert-info small">
            Sau khi lưu, đề xuất gia hạn sẽ chờ người thuê xác nhận. Hợp đồng chỉ cập nhật ngày kết thúc mới khi người thuê đồng ý.
        </div>

        <div class="rm-actions justify-content-start">
            <button type="submit" class="rm-btn primary"><i class="bi bi-send"></i> Gửi đề xuất gia hạn</button>
        </div>
    </form>

    <div class="renew-preview">
        <div class="center">CỘNG HÒA XÃ HỘI CHỦ NGHĨA VIỆT NAM</div>
        <div class="center">Độc lập - Tự do - Hạnh phúc</div>
        <div class="dash">----------o0o----------</div>

        <h2>PHỤ LỤC GIA HẠN HỢP ĐỒNG THUÊ TRỌ</h2>
        <p>Số: <span class="line">{{ $appendixCode }}</span></p>
        <ul>
            <li>Căn cứ Hợp đồng thuê trọ số <span class="line">{{ $contract->contract_code }}</span> ký ngày <span class="line">{{ optional($signedDate)->format('d/m/Y') }}</span> giữa Bên A và Bên B;</li>
            <li>Căn cứ nhu cầu tiếp tục thuê phòng trọ và sự thỏa thuận của hai bên.</li>
        </ul>
        <p>Hôm nay, ngày <span class="line">{{ now()->format('d') }}</span> tháng <span class="line">{{ now()->format('m') }}</span> năm <span class="line">{{ now()->format('Y') }}</span>, tại <span class="line long">{{ $place }}</span>, chúng tôi gồm:</p>

        <p><strong>BÊN CHO THUÊ (BÊN A)</strong></p>
        <p>Họ và tên: <span class="line full">{{ $contract->owner?->name }}</span></p>
        <p>Số điện thoại: <span class="line full">{{ $contract->owner?->phone }}</span></p>

        <p><strong>BÊN THUÊ (BÊN B)</strong></p>
        <p>Họ và tên: <span class="line full">{{ $rep?->full_name }}</span></p>
        <p>Số điện thoại: <span class="line full">{{ $rep?->phone }}</span></p>

        <p class="article">ĐIỀU 1. NỘI DUNG GIA HẠN</p>
        <p>Hai bên thống nhất gia hạn hợp đồng từ ngày kết thúc cũ <strong>{{ optional($contract->end_date)->format('d/m/Y') ?: 'không thời hạn' }}</strong> đến ngày <strong id="previewEndDate">...../...../......</strong>.</p>
        <p>Giá thuê đề xuất: <strong id="previewRent">{{ number_format((int)$contract->rent_price, 0, ',', '.') }}đ/tháng</strong>. Tiền cọc: <strong id="previewDeposit">{{ number_format((int)$contract->deposit_amount, 0, ',', '.') }}đ</strong>.</p>
        <p>Ghi chú: <span id="previewNote">Theo thỏa thuận của hai bên.</span></p>

        <p class="article">ĐIỀU 2. ĐIỀU KHOẢN CHUNG</p>
        <p>Các điều khoản khác của hợp đồng thuê trọ số <strong>{{ $contract->contract_code }}</strong> không thay đổi và tiếp tục có hiệu lực.</p>
        <p>Phụ lục này là một bộ phận không tách rời của hợp đồng thuê trọ nêu trên.</p>

        <div class="sign">
            <div>ĐẠI DIỆN BÊN A<span class="hint">(Ký, ghi rõ họ tên)</span></div>
            <div>ĐẠI DIỆN BÊN B<span class="hint">(Ký, ghi rõ họ tên)</span></div>
        </div>
    </div>
</div>

<script>
    (function () {
        const endDate = document.getElementById('renewEndDate');
        const rent = document.getElementById('renewRent');
        const deposit = document.getElementById('renewDeposit');
        const note = document.getElementById('renewNote');
        const fmtMoney = (value) => new Intl.NumberFormat('vi-VN').format(Number(value || 0)) + 'đ';
        const fmtDate = (value) => {
            if (!value) return '...../...../......';
            const [y, m, d] = value.split('-');
            return `${d}/${m}/${y}`;
        };
        const sync = () => {
            document.getElementById('previewEndDate').textContent = fmtDate(endDate.value);
            document.getElementById('previewRent').textContent = fmtMoney(rent.value) + '/tháng';
            document.getElementById('previewDeposit').textContent = fmtMoney(deposit.value);
            document.getElementById('previewNote').textContent = note.value.trim() || 'Theo thỏa thuận của hai bên.';
        };
        [endDate, rent, deposit, note].forEach((input) => input.addEventListener('input', sync));
        sync();
    })();
</script>
@endsection
