@php
use App\Enums\InvoiceStatus;
use App\Support\Format;

$stamp = match ($invoice->status) {
InvoiceStatus::Paid => ['ĐÃ THANH TOÁN', '#047857'],
InvoiceStatus::Partial => ['ĐÃ TRẢ MỘT PHẦN', '#b45309'],
InvoiceStatus::Overdue => ['QUÁ HẠN THANH TOÁN', '#b91c1c'],
InvoiceStatus::Cancelled => ['ĐÃ HỦY', '#b91c1c'],
InvoiceStatus::Draft => ['BẢN NHÁP - CHƯA PHÁT HÀNH', '#6b7280'],
default => null,
};
@endphp
<!DOCTYPE html>
<html lang="vi">

<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <title>Hóa đơn {{ $invoice->invoice_number }}</title>
    <style>
        @page {
            margin: 30px 34px;
        }

        body {
            font-family: 'DejaVu Sans', sans-serif;
            font-size: 10.5px;
            color: #1f2937;
            line-height: 1.45;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        .right {
            text-align: right;
        }

        .center {
            text-align: center;
        }

        .bold {
            font-weight: bold;
        }

        .muted {
            color: #6b7280;
            font-size: 9.5px;
        }

        .brand {
            font-size: 17px;
            font-weight: bold;
            color: #111827;
        }

        .doc-title {
            font-size: 15px;
            font-weight: bold;
            color: #0f766e;
        }

        .label {
            font-size: 9.5px;
            font-weight: bold;
            color: #6b7280;
            padding-bottom: 3px;
            border-bottom: 1px solid #e5e7eb;
        }

        table.items th {
            background: #f3f4f6;
            border: 1px solid #d1d5db;
            padding: 6px 7px;
            font-size: 10px;
        }

        table.items td {
            border: 1px solid #e5e7eb;
            padding: 6px 7px;
            vertical-align: top;
        }

        table.totals td {
            padding: 4px 7px;
        }

        table.totals tr.grand td {
            border-top: 2px solid #111827;
            font-size: 12.5px;
            font-weight: bold;
            padding-top: 7px;
        }

        .box {
            border: 1px solid #d1d5db;
            padding: 10px;
        }

        .stamp {
            display: inline-block;
            border: 2px solid;
            padding: 3px 10px;
            font-weight: bold;
            font-size: 11px;
        }

        .kv td {
            padding: 2px 0;
            vertical-align: top;
        }

        .kv td.k {
            color: #6b7280;
            width: 38%;
        }
    </style>
</head>

<body>

    <table>
        <tr>
            <td style="width: 55%; vertical-align: top;">
                <div class="brand">{{ $location?->name ?? 'Nhà trọ' }}</div>
                @if ($location?->address)
                <div class="muted">{{ $location->address }}</div>
                @endif
                @if ($location?->contact_phone)
                <div class="muted">Điện thoại: {{ $location->contact_phone }}</div>
                @endif
            </td>
            <td class="right" style="vertical-align: top;">
                <div class="doc-title">HÓA ĐƠN TIỀN PHÒNG</div>
                <div>Số: <span class="bold">{{ $invoice->invoice_number }}</span></div>
                <div>Kỳ: <span class="bold">Tháng {{ $invoice->billing_period->format('m/Y') }}</span></div>
                @if ($stamp)
                <div style="margin-top: 6px;">
                    <span class="stamp" style="color: {{ $stamp[1] }}; border-color: {{ $stamp[1] }};">{{ $stamp[0] }}</span>
                </div>
                @endif
            </td>
        </tr>
    </table>

    <div style="height: 14px;"></div>

    <table>
        <tr>
            <td style="width: 50%; vertical-align: top; padding-right: 14px;">
                <div class="label">NGƯỜI THUÊ</div>
                <table class="kv" style="margin-top: 4px;">
                    <tr>
                        <td class="k">Họ và tên</td>
                        <td class="bold">{{ $tenant?->full_name }}</td>
                    </tr>
                    <tr>
                        <td class="k">Điện thoại</td>
                        <td>{{ $tenant?->phone }}</td>
                    </tr>
                    <tr>
                        <td class="k">Phòng</td>
                        <td class="bold">{{ $room?->name }}</td>
                    </tr>
                    <tr>
                        <td class="k">Hợp đồng</td>
                        <td>{{ $contract?->contract_number }}</td>
                    </tr>
                </table>
            </td>
            <td style="width: 50%; vertical-align: top; padding-left: 14px;">
                <div class="label">THÔNG TIN HÓA ĐƠN</div>
                <table class="kv" style="margin-top: 4px;">
                    <tr>
                        <td class="k">Ngày lập</td>
                        <td>{{ $invoice->issued_at->format('d/m/Y') }}</td>
                    </tr>
                    <tr>
                        <td class="k">Hạn thanh toán</td>
                        <td class="bold">{{ $invoice->due_date?->format('d/m/Y') ?? 'Không có' }}</td>
                    </tr>
                    <tr>
                        <td class="k">Trạng thái</td>
                        <td>{{ $invoice->status->getLabel() }}</td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    <div style="height: 14px;"></div>

    <table class="items">
        <thead>
            <tr>
                <th style="width: 28px;">STT</th>
                <th>Diễn giải</th>
                <th style="width: 62px;">Số lượng</th>
                <th style="width: 88px;">Đơn giá</th>
                <th style="width: 92px;">Thành tiền</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($items as $index => $item)
            <tr>
                <td class="center">{{ $index + 1 }}</td>
                <td>
                    {{ $item->description }}
                    @if ($item->meterReading)
                    <div class="muted">
                        Chỉ số {{ Format::number($item->meterReading->previous_reading) }}
                        → {{ Format::number($item->meterReading->current_reading) }}
                        {{ $item->meterReading->meter_type->unit() }}
                    </div>
                    @endif
                </td>
                <td class="right">{{ Format::number($item->quantity) }}</td>
                <td class="right">{{ Format::money($item->unit_price) }}</td>
                <td class="right">{{ Format::money($item->amount) }}</td>
            </tr>
            @empty
            <tr>
                <td colspan="5" class="center muted">Hóa đơn chưa có khoản nào.</td>
            </tr>
            @endforelse
        </tbody>
    </table>

    <div style="height: 12px;"></div>

    <table>
        <tr>
            <td style="width: 52%; vertical-align: top; padding-right: 14px;">
                @if ($qr)
                <div class="box">
                    <table>
                        <tr>
                            <td style="width: 128px; vertical-align: top;">
                                <img src="{{ $qr['image'] }}" width="120" height="120" alt="QR">
                            </td>
                            <td style="vertical-align: top;">
                                <div class="bold" style="margin-bottom: 4px;">Quét mã để chuyển khoản</div>
                                <table class="kv">
                                    <tr>
                                        <td class="k">Ngân hàng</td>
                                        <td>{{ config('vietqr.banks.'.$location->bank_bin, $location->bank_bin) }}</td>
                                    </tr>
                                    <tr>
                                        <td class="k">Số TK</td>
                                        <td class="bold">{{ $location->bank_account_number }}</td>
                                    </tr>
                                    <tr>
                                        <td class="k">Chủ TK</td>
                                        <td>{{ $location->bank_account_name }}</td>
                                    </tr>
                                    <tr>
                                        <td class="k">Số tiền</td>
                                        <td class="bold">{{ Format::money($qr['amount']) }}</td>
                                    </tr>
                                    <tr>
                                        <td class="k">Nội dung</td>
                                        <td class="bold">{{ $qr['memo'] }}</td>
                                    </tr>
                                </table>
                            </td>
                        </tr>
                    </table>
                </div>
                @elseif ($invoice->status === InvoiceStatus::Paid)
                <div class="box center" style="color: #047857;">
                    <div class="bold">Hóa đơn đã được thanh toán đủ.</div>
                    <div>Xin cảm ơn quý khách.</div>
                </div>
                @elseif ($invoice->status === InvoiceStatus::Draft)
                <div class="box center muted">Bản nháp, chưa phát hành. Chưa nhận thanh toán.</div>
                @elseif ($invoice->status === InvoiceStatus::Cancelled)
                <div class="box center muted">Hóa đơn này đã bị hủy.</div>
                @else
                <div class="box center muted">
                    Vui lòng liên hệ chủ trọ để thanh toán{{ $location?->contact_phone ? ': '.$location->contact_phone : '' }}.
                </div>
                @endif
            </td>
            <td style="vertical-align: top;">
                <table class="totals">
                    <tr>
                        <td>Tổng các khoản</td>
                        <td class="right">{{ Format::money($invoice->subtotal) }}</td>
                    </tr>
                    <tr>
                        <td>Giảm giá</td>
                        <td class="right">- {{ Format::money($invoice->discount) }}</td>
                    </tr>
                    <tr class="grand">
                        <td>Tổng phải trả</td>
                        <td class="right">{{ Format::money($invoice->total_amount) }}</td>
                    </tr>
                    <tr>
                        <td>Đã thanh toán</td>
                        <td class="right">{{ Format::money($paid) }}</td>
                    </tr>
                    <tr>
                        <td class="bold">Còn nợ</td>
                        <td class="right bold" style="color: {{ $remaining > 0 ? '#b91c1c' : '#047857' }};">{{ Format::money($remaining) }}</td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>

    @if ($payments->isNotEmpty())
    <div style="height: 12px;"></div>
    <div class="label">CÁC LẦN THANH TOÁN</div>
    <table style="margin-top: 4px;">
        @foreach ($payments as $payment)
        <tr>
            <td style="width: 90px;">{{ $payment->paid_at->format('d/m/Y') }}</td>
            <td>{{ $payment->payment_method->getLabel() }}@if ($payment->reference) · {{ $payment->reference }}@endif</td>
            <td class="right">{{ Format::money($payment->amount) }}</td>
        </tr>
        @endforeach
    </table>
    @endif

    @if ($invoice->note || $location?->invoice_note)
    <div style="height: 12px;"></div>
    <div class="label">GHI CHÚ</div>
    @if ($invoice->note)
    <div style="margin-top: 4px;">{!! nl2br(e($invoice->note)) !!}</div>
    @endif
    @if ($location?->invoice_note)
    <div style="margin-top: 4px;">{!! nl2br(e($location->invoice_note)) !!}</div>
    @endif
    @endif

    <div class="muted center" style="margin-top: 18px;">
        Hóa đơn được lập ngày {{ $invoice->issued_at->format('d/m/Y') }} · {{ $location?->name }}
    </div>

</body>

</html>