@php
use App\Enums\ContractStatus;
use App\Enums\WaterBillingMethod;
use App\Support\Format;

$dots = '..............................';
$stamp = match ($contract->status) {
ContractStatus::Draft => ['BẢN NHÁP', '#6b7280'],
ContractStatus::Expired => ['ĐÃ HẾT HẠN', '#b45309'],
ContractStatus::Terminated => ['ĐÃ CHẤM DỨT', '#b91c1c'],
default => null,
};
$signDate = $contract->start_date;
@endphp
<!DOCTYPE html>
<html lang="vi">

<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <title>Hợp đồng {{ $contract->contract_number }}</title>
    <style>
        @page {
            margin: 36px 44px;
        }

        body {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 11px;
            color: #111827;
            line-height: 1.55;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        p {
            margin: 3px 0;
            text-align: justify;
        }

        .center {
            text-align: center;
        }

        .right {
            text-align: right;
        }

        .bold {
            font-weight: bold;
        }

        .muted {
            color: #6b7280;
        }

        .national {
            font-weight: bold;
            text-transform: uppercase;
        }

        .title {
            font-size: 16px;
            font-weight: bold;
            text-align: center;
            margin-top: 14px;
        }

        .article {
            font-weight: bold;
            margin-top: 10px;
        }

        .party {
            margin-top: 8px;
            font-weight: bold;
        }

        table.grid th {
            background: #f3f4f6;
            border: 1px solid #9ca3af;
            padding: 4px 6px;
            font-size: 10px;
        }

        table.grid td {
            border: 1px solid #d1d5db;
            padding: 4px 6px;
            vertical-align: top;
        }

        .stamp {
            display: inline-block;
            border: 2px solid;
            padding: 2px 10px;
            font-weight: bold;
            font-size: 11px;
        }

        .sign td {
            width: 50%;
            text-align: center;
            vertical-align: top;
            padding-top: 6px;
        }
    </style>
</head>

<body>

    <div class="center national">Cộng hòa xã hội chủ nghĩa Việt Nam</div>
    <div class="center bold">Độc lập - Tự do - Hạnh phúc</div>
    <div class="center">— — — — —</div>

    @if ($stamp)
    <div class="right">
        <span class="stamp" style="color: {{ $stamp[1] }}; border-color: {{ $stamp[1] }};">{{ $stamp[0] }}</span>
    </div>
    @endif

    <div class="title">HỢP ĐỒNG THUÊ PHÒNG TRỌ</div>
    <div class="center">Số: <span class="bold">{{ $contract->contract_number }}</span></div>

    <p style="margin-top: 10px;">
        Hôm nay, ngày {{ $signDate->format('d') }} tháng {{ $signDate->format('m') }} năm {{ $signDate->format('Y') }},
        tại {{ $location?->address ?: $dots }}, chúng tôi gồm:
    </p>

    <div class="party">BÊN CHO THUÊ (gọi tắt là Bên A):</div>
    <p>Ông/Bà: <span class="bold">{{ $owner?->name ?? $dots }}</span> &nbsp;&nbsp; Chủ nhà trọ: {{ $location?->name }}</p>
    <p>Số CCCD/CMND: {{ $dots }} &nbsp;&nbsp; Điện thoại: {{ $location?->contact_phone ?: $dots }}</p>
    <p>Địa chỉ thường trú: {{ $dots }}{{ $dots }}</p>

    <div class="party">BÊN THUÊ (gọi tắt là Bên B):</div>
    <p>Ông/Bà: <span class="bold">{{ $tenant?->full_name }}</span> &nbsp;&nbsp; Sinh ngày: {{ $tenant?->date_of_birth?->format('d/m/Y') }}</p>
    <p>Số CCCD/CMND: <span class="bold">{{ $tenant?->identity_number }}</span> &nbsp;&nbsp; Điện thoại: {{ $tenant?->phone }}</p>
    <p>Địa chỉ thường trú: {{ $tenant?->address }}</p>

    <p style="margin-top: 8px;">Hai bên cùng thỏa thuận và đồng ý ký kết hợp đồng thuê phòng trọ với các điều khoản sau:</p>

    <div class="article">Điều 1. Đối tượng của hợp đồng</div>
    <p>
        Bên A đồng ý cho Bên B thuê phòng trọ số <span class="bold">{{ $room?->name }}</span>
        thuộc {{ $location?->name }}, địa chỉ {{ $location?->address ?: $dots }}.
    </p>
    <p>Tài sản trong phòng bàn giao cho Bên B sử dụng:</p>
    @if ($assets->isNotEmpty())
    <table class="grid" style="margin-top: 3px;">
        <thead>
            <tr>
                <th style="width: 28px;">STT</th>
                <th>Tên tài sản</th>
                <th style="width: 60px;">Số lượng</th>
                <th style="width: 120px;">Tình trạng</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($assets as $index => $asset)
            <tr>
                <td class="center">{{ $index + 1 }}</td>
                <td>{{ $asset->name }}</td>
                <td class="center">{{ $asset->quantity }}</td>
                <td>{{ $asset->condition }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>
    @else
    <p>Phòng được bàn giao trống, không kèm tài sản của Bên A.</p>
    @endif

    <div class="article">Điều 2. Thời hạn thuê</div>
    <p>
        Thời hạn thuê là {{ $months }} tháng, kể từ ngày <span class="bold">{{ $contract->start_date->format('d/m/Y') }}</span>
        đến hết ngày <span class="bold">{{ $contract->end_date->format('d/m/Y') }}</span>.
        Khi hết hạn, nếu hai bên có nhu cầu tiếp tục thì thỏa thuận gia hạn bằng văn bản hoặc ký hợp đồng mới.
    </p>

    <div class="article">Điều 3. Giá thuê, tiền cọc và thanh toán</div>
    <p>
        3.1. Giá thuê phòng: <span class="bold">{{ Format::money($contract->agreed_rent) }}/tháng</span>
        (bằng chữ: {{ Format::moneyInWords($contract->agreed_rent) }}).
    </p>
    <p>
        3.2. Tiền đặt cọc: <span class="bold">{{ Format::money($contract->deposit_amount) }}</span>
        (bằng chữ: {{ Format::moneyInWords($contract->deposit_amount) }}).
        Tiền cọc được Bên A giữ trong suốt thời hạn thuê và hoàn trả cho Bên B khi kết thúc hợp đồng,
        sau khi trừ các khoản Bên B còn nợ (tiền thuê, điện, nước, các phí) và chi phí sửa chữa, bồi thường hư hỏng (nếu có).
    </p>
    <p>3.3. Các khoản chi phí khác do Bên B chi trả:</p>
    <p>
        - Tiền điện:
        @if ($electricity)
        <span class="bold">{{ Format::money($electricity->price_per_unit) }}/kWh</span>, tính theo chỉ số công tơ.
        @else
        theo đơn giá do Bên A thông báo, tính theo chỉ số công tơ.
        @endif
    </p>
    <p>
        - Tiền nước:
        @if ($contract->water_billing_method === WaterBillingMethod::PerPerson)
        tính theo đầu người,
        @if ($water)
        <span class="bold">{{ Format::money($water->price_per_unit) }}/người/tháng</span>.
        @else
        theo đơn giá do Bên A thông báo.
        @endif
        @else
        tính theo đồng hồ,
        @if ($water)
        <span class="bold">{{ Format::money($water->price_per_unit) }}/m³</span>.
        @else
        theo đơn giá do Bên A thông báo.
        @endif
        @endif
    </p>
    @foreach ($fees as $fee)
    <p>- {{ $fee->feeType->name }}: <span class="bold">{{ Format::money($fee->price) }}/tháng</span>.</p>
    @endforeach
    <p>
        3.4. Hằng tháng, Bên A lập hóa đơn và Bên B thanh toán đúng thời hạn ghi trên hóa đơn,
        bằng tiền mặt hoặc chuyển khoản
        @if ($location?->bank_account_number)
        vào tài khoản <span class="bold">{{ $location->bank_account_number }}</span>
        ({{ config('vietqr.banks.'.$location->bank_bin, $location->bank_bin) }}),
        chủ tài khoản {{ $location->bank_account_name }}.
        @else
        theo hướng dẫn của Bên A.
        @endif
    </p>

    <div class="article">Điều 4. Số người ở</div>
    <p>
        Số người ở tối đa trong phòng là <span class="bold">{{ $contract->max_occupants }} người</span>, bao gồm cả Bên B.
        Việc tăng số người ở phải được Bên A đồng ý.
    </p>
    @if ($occupants->isNotEmpty())
    <p>Người ở cùng Bên B:</p>
    <table class="grid" style="margin-top: 3px;">
        <thead>
            <tr>
                <th style="width: 28px;">STT</th>
                <th>Họ và tên</th>
                <th style="width: 110px;">CCCD/CMND</th>
                <th style="width: 120px;">Thời gian ở</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($occupants as $index => $occupant)
            <tr>
                <td class="center">{{ $index + 1 }}</td>
                <td>{{ $occupant->tenant?->full_name }}</td>
                <td>{{ $occupant->tenant?->identity_number }}</td>
                <td>
                    {{ $occupant->start_date->format('d/m/Y') }}
                    - {{ $occupant->end_date?->format('d/m/Y') ?? 'nay' }}
                </td>
            </tr>
            @endforeach
        </tbody>
    </table>
    @else
    <p>Tại thời điểm ký hợp đồng, Bên B ở một mình, không có người ở cùng.</p>
    @endif

    <div class="article">Điều 5. Quyền và nghĩa vụ của Bên A</div>
    <p>5.1. Bàn giao phòng và tài sản cho Bên B đúng tình trạng đã thỏa thuận, đảm bảo Bên B sử dụng ổn định trong thời hạn thuê.</p>
    <p>5.2. Hướng dẫn Bên B về nội quy nhà trọ; cung cấp điện, nước và các tiện ích đã thỏa thuận.</p>
    <p>5.3. Thông báo trước cho Bên B khi cần vào phòng để kiểm tra hoặc sửa chữa, trừ trường hợp khẩn cấp.</p>
    <p>5.4. Thu tiền thuê và các khoản phí theo đúng hợp đồng; hoàn trả tiền cọc theo Điều 3.2 khi hợp đồng kết thúc.</p>

    <div class="article">Điều 6. Quyền và nghĩa vụ của Bên B</div>
    <p>6.1. Thanh toán đầy đủ, đúng hạn tiền thuê, tiền điện, nước và các khoản phí theo hợp đồng.</p>
    <p>6.2. Sử dụng phòng đúng mục đích để ở; giữ gìn tài sản, vệ sinh chung; bồi thường nếu làm hư hỏng, mất mát tài sản.</p>
    <p>6.3. Không tự ý cho người khác thuê lại, không để số người ở vượt mức quy định, không tàng trữ chất cấm, chất cháy nổ hoặc có hành vi vi phạm pháp luật.</p>
    <p>6.4. Chấp hành nội quy nhà trọ, quy định về an ninh trật tự và đăng ký tạm trú theo quy định của pháp luật.</p>

    <div class="article">Điều 7. Chấm dứt hợp đồng</div>
    <p>
        7.1. Hợp đồng chấm dứt khi hết thời hạn hoặc khi hai bên thỏa thuận chấm dứt.
    </p>
    <p>
        7.2. Bên nào muốn chấm dứt hợp đồng trước thời hạn phải báo trước cho bên kia ít nhất 30 ngày.
        Bên vi phạm nghĩa vụ nghiêm trọng làm bên kia không đạt được mục đích của hợp đồng phải bồi thường thiệt hại phát sinh.
    </p>
    <p>7.3. Khi chấm dứt, Bên B bàn giao lại phòng và tài sản; hai bên đối chiếu, thanh toán các khoản còn lại.</p>

    @if ($contract->note)
    <div class="article">Điều khoản bổ sung</div>
    <p>{!! nl2br(e($contract->note)) !!}</p>
    @endif

    <div class="article">Điều 8. Điều khoản chung</div>
    <p>8.1. Hai bên cam kết thực hiện đúng các điều khoản của hợp đồng. Mọi sửa đổi, bổ sung phải được lập thành văn bản và có chữ ký của hai bên.</p>
    <p>8.2. Tranh chấp phát sinh được giải quyết trước hết bằng thương lượng; nếu không thành, hai bên có quyền đề nghị Tòa án có thẩm quyền giải quyết.</p>
    <p>8.3. Hợp đồng được lập thành 02 bản có giá trị pháp lý như nhau, mỗi bên giữ 01 bản, có hiệu lực kể từ ngày ký.</p>

    <table class="sign" style="margin-top: 18px; page-break-inside: avoid;">
        <tr>
            <td>
                <div class="bold">ĐẠI DIỆN BÊN A</div>
                <div class="muted">(Ký và ghi rõ họ tên)</div>
                <div style="height: 70px;"></div>
                <div class="bold">{{ $owner?->name }}</div>
            </td>
            <td>
                <div class="bold">ĐẠI DIỆN BÊN B</div>
                <div class="muted">(Ký và ghi rõ họ tên)</div>
                <div style="height: 70px;"></div>
                <div class="bold">{{ $tenant?->full_name }}</div>
            </td>
        </tr>
    </table>

</body>

</html>