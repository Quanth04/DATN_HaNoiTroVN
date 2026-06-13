<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Bien ban thanh ly {{ $contract->contract_code }}</title>
    @include('user.rental.contracts.partials.print-style')
</head>
<body>
@php
    $owner = $contract->owner;
    $rep = $contract->tenants->firstWhere('pivot.role', 'representative') ?: $contract->tenants->first();
    $property = $contract->property;
    $unit = $contract->rentalUnit;
    $signedDate = $contract->signed_at ?: $contract->confirmed_at ?: $contract->start_date ?: $contract->created_at;
    $place = $property?->address ?: collect([$property?->street_address, $property?->ward, $property?->district, $property?->province])->filter()->join(', ');
    $liquidatedAt = $contract->liquidated_at ?: now();
    $fmtDate = fn ($date) => $date ? $date->format('d/m/Y') : '...../...../......';
@endphp

<div class="print-toolbar">
    <button type="button" onclick="window.print()">In biên bản</button>
    <a href="{{ url()->previous() }}">Quay lại</a>
</div>

<section class="paper">
    <div class="center national">CỘNG HÒA XÃ HỘI CHỦ NGHĨA VIỆT NAM</div>
    <div class="center subtitle">Độc lập - Tự do - Hạnh phúc</div>
    <div class="center dash">----------o0o----------</div>

    <div class="doc-title">BIÊN BẢN THANH LÝ HỢP ĐỒNG THUÊ TRỌ</div>

    <p class="italic">Căn cứ:</p>
    <p class="italic">- Bộ luật dân sự của nước Cộng hòa xã hội chủ nghĩa Việt Nam năm 2015;</p>
    <p class="italic">
        - Hợp đồng thuê trọ số <span class="line">{{ $contract->contract_code }}</span>
        ký ngày <span class="line">{{ $fmtDate($signedDate) }}</span>
        giữa <span class="line long">{{ $owner?->name }}</span> và <span class="line long">{{ $rep?->full_name }}</span>;
    </p>
    <p class="italic">- Sự thỏa thuận của các bên dựa trên kết quả thực hiện công việc và bàn giao sản phẩm.</p>

    <p>
        Hôm nay, <span class="line">{{ $liquidatedAt->format('d') }}</span> ngày
        <span class="line">{{ $liquidatedAt->format('m') }}</span> tháng
        <span class="line">{{ $liquidatedAt->format('Y') }}</span> năm,
        tại <span class="line long">{{ $place }}</span>,
    </p>

    <p class="bold">Chúng tôi gồm:</p>

    <p class="section-title">I. BÊN A: <span class="line long">{{ $owner?->name }}</span></p>
    <p>Địa chỉ: <span class="line full">{{ $owner?->address ?: $place }}</span></p>
    <p>Điện thoại/Fax: <span class="line full">{{ $owner?->phone }}</span></p>
    <p>Người đại diện: <span class="line full">{{ $owner?->name }}</span></p>
    <p>
        Số CMND/CCCD: <span class="line">{{ $owner?->identity_number }}</span>
        Nơi cấp: <span class="line">{{ $owner?->identity_issued_place }}</span>
        Ngày cấp: <span class="line">{{ optional($owner?->identity_issued_date)->format('d/m/Y') }}</span>
    </p>
    <p>Chức vụ: <span class="line full">Chủ cho thuê</span></p>

    <p class="section-title">II. BÊN B: <span class="line long">{{ $rep?->full_name }}</span></p>
    <p>Địa chỉ: <span class="line full">{{ $rep?->permanent_address ?: $rep?->address }}</span></p>
    <p>Điện thoại/Fax: <span class="line full">{{ $rep?->phone }}</span></p>
    <p>Người đại diện: <span class="line full">{{ $rep?->full_name }}</span></p>
    <p>
        Số CMND/CCCD: <span class="line">{{ $rep?->identity_number }}</span>
        Nơi cấp: <span class="line">{{ $rep?->identity_issued_place }}</span>
        Ngày cấp: <span class="line">{{ optional($rep?->identity_issued_date)->format('d/m/Y') }}</span>
    </p>
    <p>Chức vụ: <span class="line full">Người thuê</span></p>

    <p class="italic">Bên A và Bên B sau đây được gọi là (“Hai Bên”) hoặc (“Các Bên”)</p>
    <p>
        Vào ngày <span class="line">{{ $fmtDate($signedDate) }}</span>
        Hai bên có ký Hợp đồng thuê trọ số <span class="line">{{ $contract->contract_code }}</span>
        (sau đây gọi tắt là “Hợp Đồng”).
    </p>
</section>

<section class="paper">
    <p>Sau khi thỏa thuận, Hai Bên thống nhất thanh lý với các nội dung sau:</p>

    <p class="article-title">ĐIỀU 1. NỘI DUNG THANH LÝ HỢP ĐỒNG</p>
    <p>1.1. Hai bên xác nhận Bên A và Bên B đã hoàn thành toàn bộ nghĩa vụ của mình theo đúng Hợp Đồng và thanh lý Hợp Đồng;</p>
    <p>1.2. Hai bên đồng ý ghi nhận sự hợp tác, tích cực của Bên A và Bên B trong việc thực hiện Hợp Đồng. Hai bên nhất trí thanh lý hợp đồng nêu trên.</p>
    <p>1.3. Phòng thuê: <strong>{{ $unit?->name ?: $unit?->room_code }}</strong>{{ $place ? ', địa chỉ ' . $place : '' }}.</p>
    @if($contract->liquidation_note)
        <p>1.4. Ghi chú thanh lý: {{ $contract->liquidation_note }}</p>
    @endif

    <p class="article-title">ĐIỀU 2. ĐIỀU KHOẢN CHUNG</p>
    <p>2.1. Hai Bên thống nhất ý chí rằng không có bất kỳ tranh chấp nào phát sinh đến Hợp Đồng cho đến ngày ký Biên bản thanh lý Hợp đồng này;</p>
    <p>2.2. Biên bản thanh lý Hợp Đồng này có hiệu lực kể từ ngày ký. Các bên không còn bất kỳ quyền và nghĩa vụ nào liên quan đến Hợp Đồng và cam kết không khiếu nại gì đối với Hợp Đồng sau khi ký Biên bản thanh lý Hợp đồng;</p>
    <p>2.3. Biên bản thanh lý Hợp Đồng này được lập thành 02 bản bằng tiếng Việt, có giá trị pháp lý như nhau, mỗi bên giữ 01 bản để thực hiện.</p>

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
