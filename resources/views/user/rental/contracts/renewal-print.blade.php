<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Phu luc gia han {{ $contract->contract_code }}</title>
    @include('user.rental.contracts.partials.print-style')
</head>
<body>
@php
    $owner = $contract->owner;
    $rep = $contract->tenants->firstWhere('pivot.role', 'representative') ?: $contract->tenants->first();
    $property = $contract->property;
    $unit = $contract->rentalUnit;
    $renewalNo = str_pad($contract->renewals()->whereKey('<=', $renewal->id)->count(), 2, '0', STR_PAD_LEFT);
    $appendixCode = 'PLGH-' . $contract->contract_code . '-' . $renewalNo;
    $signedDate = $contract->signed_at ?: $contract->confirmed_at ?: $contract->start_date ?: $contract->created_at;
    $place = $property?->address ?: collect([$property?->street_address, $property?->ward, $property?->district, $property?->province])->filter()->join(', ');
    $fmtDate = fn ($date) => $date ? $date->format('d/m/Y') : '...../...../......';
    $fmtMoney = fn ($amount) => number_format((int) ($amount ?? 0), 0, ',', '.') . 'đ';
@endphp

<div class="print-toolbar">
    <button type="button" onclick="window.print()">In phụ lục</button>
    <a href="{{ url()->previous() }}">Quay lại</a>
</div>

<section class="paper">
    <div class="center national">CỘNG HÒA XÃ HỘI CHỦ NGHĨA VIỆT NAM</div>
    <div class="center subtitle">Độc lập - Tự do - Hạnh phúc</div>
    <div class="center dash">----------o0o----------</div>

    <div class="doc-title">PHỤ LỤC GIA HẠN HỢP ĐỒNG THUÊ TRỌ</div>

    <p>Số: <span class="line">{{ $appendixCode }}</span></p>

    <ul>
        <li>Căn cứ Hợp đồng thuê trọ số <span class="line">{{ $contract->contract_code }}</span> ký ngày <span class="line">{{ $fmtDate($signedDate) }}</span> giữa Bên A và Bên B;</li>
        <li>Căn cứ nhu cầu tiếp tục thuê phòng trọ và sự thỏa thuận của hai bên.</li>
    </ul>

    <p>
        Hôm nay, ngày <span class="line">{{ now()->format('d') }}</span>
        tháng <span class="line">{{ now()->format('m') }}</span>
        năm <span class="line">{{ now()->format('Y') }}</span>,
        tại <span class="line long">{{ $place }}</span>, chúng tôi gồm:
    </p>

    <p class="section-title">BÊN CHO THUÊ (BÊN A)</p>
    <p>Họ và tên: <span class="line full">{{ $owner?->name }}</span></p>
    <p>Ngày sinh: <span class="line full">{{ optional($owner?->date_of_birth)->format('d/m/Y') }}</span></p>
    <p>CCCD/CMND số: <span class="line full">{{ $owner?->identity_number }}</span></p>
    <p>Địa chỉ thường trú: <span class="line full">{{ $owner?->address }}</span></p>
    <p>Số điện thoại: <span class="line full">{{ $owner?->phone }}</span></p>

    <p class="section-title">BÊN THUÊ (BÊN B)</p>
    <p>Họ và tên: <span class="line full">{{ $rep?->full_name }}</span></p>
    <p>Ngày sinh: <span class="line full">{{ optional($rep?->date_of_birth)->format('d/m/Y') }}</span></p>
    <p>CCCD/CMND số: <span class="line full">{{ $rep?->identity_number }}</span></p>
    <p>Địa chỉ thường trú: <span class="line full">{{ $rep?->permanent_address ?: $rep?->address }}</span></p>
    <p>Số điện thoại: <span class="line full">{{ $rep?->phone }}</span></p>
</section>

<section class="paper">
    <p>Sau khi thỏa thuận, hai bên thống nhất ký phụ lục gia hạn hợp đồng với các nội dung sau:</p>

    <p class="article-title">ĐIỀU 1. NỘI DUNG GIA HẠN</p>
    <p>1.1. Hai bên thống nhất gia hạn thời hạn thuê phòng trọ thuộc Hợp đồng số <strong>{{ $contract->contract_code }}</strong>.</p>
    <p>1.2. Thời hạn cũ kết thúc vào ngày <strong>{{ $fmtDate($renewal->old_end_date) }}</strong>.</p>
    <p>1.3. Thời hạn mới được gia hạn đến ngày <strong>{{ $fmtDate($renewal->new_end_date) }}</strong>.</p>
    <p>1.4. Phòng thuê: <strong>{{ $unit?->name ?: $unit?->room_code }}</strong>{{ $place ? ', địa chỉ ' . $place : '' }}.</p>
    <p>1.5. Giá thuê hiện tại: <strong>{{ $fmtMoney($contract->rent_price) }}/tháng</strong>. Tiền đặt cọc: <strong>{{ $fmtMoney($contract->deposit_amount) }}</strong>.</p>
    @if($renewal->note)
        <p>1.6. Ghi chú gia hạn: {{ $renewal->note }}</p>
    @endif

    <p class="article-title">ĐIỀU 2. ĐIỀU KHOẢN CHUNG</p>
    <p>2.1. Các điều khoản khác của Hợp đồng thuê trọ số <strong>{{ $contract->contract_code }}</strong> không thay đổi và tiếp tục có hiệu lực.</p>
    <p>2.2. Phụ lục này là một bộ phận không tách rời của Hợp đồng thuê trọ nêu trên.</p>
    <p>2.3. Phụ lục được lập thành 02 bản bằng tiếng Việt, có giá trị pháp lý như nhau, mỗi bên giữ 01 bản để thực hiện.</p>

    <div class="signature-row">
        <div>
            ĐẠI DIỆN BÊN A
            <span class="signature-hint">(Ký, ghi rõ họ tên)</span>
            <div class="signature-name">{{ $owner?->name }}</div>
        </div>
        <div>
            ĐẠI DIỆN BÊN B
            <span class="signature-hint">(Ký, ghi rõ họ tên)</span>
            <div class="signature-name">{{ $rep?->full_name }}</div>
        </div>
    </div>
</section>
</body>
</html>
