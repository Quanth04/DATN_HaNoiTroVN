<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hop dong {{ $contract->contract_code }}</title>
    <style>
        @page {
            size: A4;
            margin: 18mm 20mm;
        }

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            background: #eef2f7;
            color: #333;
            font-family: "Times New Roman", Times, serif;
            font-size: 13.5pt;
            line-height: 1.55;
        }

        .print-toolbar {
            position: sticky;
            top: 0;
            z-index: 10;
            display: flex;
            justify-content: center;
            gap: 10px;
            padding: 12px;
            background: rgba(255,255,255,.94);
            border-bottom: 1px solid #d6dde8;
        }

        .print-toolbar button,
        .print-toolbar a {
            border: 1px solid #cbd5e1;
            background: #fff;
            color: #0f172a;
            border-radius: 6px;
            padding: 8px 14px;
            font: 600 14px Arial, sans-serif;
            text-decoration: none;
            cursor: pointer;
        }

        .print-toolbar button {
            background: #16a34a;
            border-color: #16a34a;
            color: #fff;
        }

        .contract-page {
            width: 210mm;
            margin: 18px auto;
            padding: 20mm;
            background: #fff;
            box-shadow: 0 10px 30px rgba(15, 23, 42, .13);
        }

        .page-break {
            page-break-before: always;
        }

        .national-title,
        .national-subtitle,
        .contract-title {
            text-align: center;
            font-weight: 700;
        }

        .national-title {
            text-transform: uppercase;
            font-size: 13pt;
            margin: 0;
        }

        .national-subtitle {
            font-size: 13pt;
            margin-top: 3px;
            margin-bottom: 18px;
        }

        .contract-title {
            font-size: 18pt;
            font-style: normal;
            text-transform: uppercase;

            margin-top: 18px;
            margin-bottom: 20px;
        }

        .subtitle-line{
            text-align:center;
            font-size:13pt;
            margin-top:2px;
            margin-bottom:18px;
        }

        .line {
            display: inline-block;
            min-width: 130px;
            border-bottom: 1px dotted #555;
            line-height: 1.05;
            padding: 0 4px 1px;
        }

        .line.long {
            min-width: 360px;
        }

        .line.full {
            width: 100%;
            min-width: 0;
        }

        .section {
            margin-top: 22px;
        }

        .section-title {
            margin: 34px 0 14px;
            font-weight: 700;
            text-transform: uppercase;
        }

        .party-title,
        .bold {
            font-weight: 700;
        }

        p {
            margin: 12px 0;
        }

        .terms p {
            margin: 14px 0;
        }

        .signature-row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 60px;
            margin-top: 24px;
            text-align: center;
            font-weight: 700;
        }

        .signature-name {
            margin-top: 90px;
            font-weight: 400;
        }

        @media print {
            body {
                background: #fff;
            }

            .print-toolbar {
                display: none;
            }

            .contract-page {
                width: auto;
                min-height: auto;
                margin: 0;
                padding: 0;
                box-shadow: none;
                page-break-after: always;
            }

            .contract-page:last-child {
                page-break-after: auto;
            }
        }
    </style>
</head>
<body>
@php
    $rep = $contract->tenants->firstWhere('pivot.role', 'representative') ?: $contract->tenants->first();
    $owner = $contract->owner;
    $unit = $contract->rentalUnit;
    $property = $contract->property;

    $contractAddress = $property?->address
        ?: collect([$property?->street_address, $property?->ward, $property?->district, $property?->province])
            ->filter()
            ->join(', ');
    $roomName = $unit?->name ?: $unit?->room_code ?: '................................';
    $roomAddress = trim($roomName . ($contractAddress ? ' - ' . $contractAddress : ''));
    $today = now();
    $start = $contract->start_date;
    $end = $contract->end_date;

    $fmtMoney = fn ($amount) => number_format((int) ($amount ?? 0), 0, ',', '.') . 'đ';
    $fmtDate = fn ($date) => $date ? $date->format('d/m/Y') : '...../...../......';
@endphp

<div class="print-toolbar">
    <button type="button" onclick="window.print()">In hợp đồng</button>
    <a href="{{ url()->previous() }}">Quay lại</a>
</div>

<section class="contract-page">
    <div class="national-title">
        CỘNG HÒA XÃ HỘI CHỦ NGHĨA VIỆT NAM
    </div>

    <div class="national-subtitle">
        Độc lập - Tự do - Hạnh phúc
    </div>

    <div class="subtitle-line">-----o0o-----</div>

    <div class="contract-title">
        HỢP ĐỒNG THUÊ TRỌ
</div>

    <p>
        Hôm nay ngày <span class="line">{{ $today->format('d') }}</span>
        tháng <span class="line">{{ $today->format('m') }}</span>
        năm <span class="line">{{ $today->format('Y') }}</span>;
        tại địa chỉ: <span class="line long">{{ $contractAddress ?: '' }}</span>
    </p>

    <p class="bold">Chúng tôi gồm:</p>

    <div class="section">
        <p class="party-title">1. Đại diện bên cho thuê phòng trọ (Bên A):</p>
        <p>
            Ông/bà: <span class="line long">{{ $owner?->name }}</span>
            Sinh ngày: <span class="line">{{ optional($owner?->date_of_birth)->format('d/m/Y') }}</span>
        </p>
        <p>Nơi đăng ký HK: <span class="line long">{{ $owner?->address }}</span></p>
        <p>
            Số CCCD: <span class="line">{{ $owner?->identity_number }}</span>
            cấp ngày <span class="line">{{ optional($owner?->identity_issued_date)->format('d/m/Y') }}</span>
            tại <span class="line">{{ $owner?->identity_issued_place }}</span>
        </p>
        <p>Số điện thoại: <span class="line long">{{ $owner?->phone }}</span></p>
    </div>

    <div class="section">
        <p class="party-title">2. Bên thuê phòng trọ (Bên B):</p>
        <p>
            Ông/bà: <span class="line long">{{ $rep?->full_name }}</span>
            Sinh ngày: <span class="line">{{ optional($rep?->date_of_birth)->format('d/m/Y') }}</span>
        </p>
        <p>Nơi đăng ký HK thường trú: <span class="line long">{{ $rep?->permanent_address ?: $rep?->address }}</span></p>
        <p>
            Số CCCD: <span class="line">{{ $rep?->identity_number }}</span>
            cấp ngày <span class="line">{{ optional($rep?->identity_issued_date)->format('d/m/Y') }}</span>
            tại: <span class="line">{{ $rep?->identity_issued_place }}</span>
        </p>
        <p>Số điện thoại: <span class="line long">{{ $rep?->phone }}</span></p>
    </div>

    <p class="bold">
        Sau khi bàn bạc trên tinh thần dân chủ, hai bên cùng có lợi, cùng thống nhất như sau:
    </p>

    <p>
        Bên A đồng ý cho bên B thuê 01 phòng ở tại địa chỉ:
        <span class="line long">{{ $roomAddress }}</span>
    </p>

    <p>Giá thuê: <span class="line">{{ $fmtMoney($contract->rent_price) }}</span> /tháng</p>
    <p>Hình thức thanh toán: <span class="line long">{{ $contract->payment_cycle === 'monthly' ? 'Thanh toán hàng tháng' : 'Theo thỏa thuận' }}</span></p>
    <p>
        Tiền điện <span class="line">{{ $fmtMoney($contract->electricity_price) }}</span>/kwh
        tính theo chỉ số công tơ, thanh toán vào cuối các tháng.
    </p>
</section>

<section class="contract-page">
    <p>
        Tiền nước: <span class="line">{{ $fmtMoney($contract->water_price) }}</span>/người
        thanh toán vào đầu các tháng.
    </p>
    <p>Tiền đặt cọc: <span class="line long">{{ $fmtMoney($contract->deposit_amount) }}</span></p>
    <p>
        Hợp đồng có giá trị kể từ ngày
        <span class="line">{{ $fmtDate($start) }}</span>
        đến ngày <span class="line">{{ $fmtDate($end) }}</span>
    </p>

    <div class="section-title">TRÁCH NHIỆM CỦA CÁC BÊN</div>

    <div class="terms">
        <p class="bold">* Trách nhiệm của bên A:</p>
        <p>- Tạo mọi điều kiện thuận lợi để bên B thực hiện theo hợp đồng.</p>
        <p>- Cung cấp nguồn điện, nước, wifi cho bên B sử dụng.</p>

        <p class="bold">* Trách nhiệm của bên B:</p>
        <p>- Thanh toán đầy đủ các khoản tiền theo đúng thỏa thuận.</p>
        <p>- Bảo quản các trang thiết bị và cơ sở vật chất của bên A trang bị cho ban đầu, làm hỏng phải sửa, mất phải đền.</p>
        <p>- Không được tự ý sửa chữa, cải tạo cơ sở vật chất khi chưa được sự đồng ý của bên A.</p>
        <p>- Giữ gìn vệ sinh trong và ngoài khuôn viên của phòng trọ.</p>
    </div>

    <div class="terms">
        <p>- Bên B phải chấp hành mọi quy định của pháp luật Nhà nước và quy định của địa phương.</p>
        <p>- Nếu bên B cho khách ở qua đêm thì phải báo và được sự đồng ý của chủ nhà, đồng thời phải chịu trách nhiệm về các hành vi vi phạm pháp luật của khách trong thời gian ở lại.</p>
    </div>

    <div class="section-title">TRÁCH NHIỆM CHUNG</div>

    <div class="terms">
        <p>- Hai bên phải tạo điều kiện cho nhau thực hiện hợp đồng.</p>
        <p>- Trong thời gian hợp đồng còn hiệu lực nếu bên nào vi phạm các điều khoản đã thỏa thuận thì bên còn lại có quyền đơn phương chấm dứt hợp đồng; nếu sự vi phạm hợp đồng đó gây tổn thất cho bên bị vi phạm hợp đồng thì bên vi phạm hợp đồng phải bồi thường thiệt hại.</p>
        <p>- Một trong hai bên muốn chấm dứt hợp đồng trước thời hạn thì phải báo trước cho bên kia ít nhất 30 ngày và hai bên phải có sự thống nhất.</p>
        <p>- Bên A phải trả lại tiền đặt cọc cho bên B.</p>
        <p>- Bên nào vi phạm điều khoản chung thì phải chịu trách nhiệm trước pháp luật.</p>
        <p>- Hợp đồng được lập thành 02 bản có giá trị pháp lý như nhau, mỗi bên giữ một bản.</p>
    </div>

    <div class="signature-row">
        <div>
            ĐẠI DIỆN BÊN A
            <div class="signature-name">{{ $owner?->name }}</div>
        </div>
        <div>
            ĐẠI DIỆN BÊN B
            <div class="signature-name">{{ $rep?->full_name }}</div>
        </div>
    </div>
</section>
</body>
</html>
