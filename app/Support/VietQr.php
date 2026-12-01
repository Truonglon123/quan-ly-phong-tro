<?php

namespace App\Support;

use App\Models\Invoice;
use chillerlan\QRCode\Common\EccLevel;
use chillerlan\QRCode\Output\QROutputInterface;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use Illuminate\Support\Str;

class VietQr
{
    public static function payload(string $bankBin, string $accountNumber, int $amount, string $memo = ''): string
    {
        $account = self::tlv('00', $bankBin) . self::tlv('01', $accountNumber);

        $merchant = self::tlv('00', 'A000000727')
            . self::tlv('01', $account)
            . self::tlv('02', 'QRIBFTTA');

        $memo = self::cleanMemo($memo);

        $data = self::tlv('00', '01')
            . self::tlv('01', $amount > 0 ? '12' : '11')
            . self::tlv('38', $merchant)
            . self::tlv('53', '704')
            . ($amount > 0 ? self::tlv('54', (string) $amount) : '')
            . self::tlv('58', 'VN')
            . ($memo !== '' ? self::tlv('62', self::tlv('08', $memo)) : '')
            . '6304';

        return $data . self::crc16($data);
    }

    public static function crc16(string $data): string
    {
        $crc = 0xFFFF;

        foreach (str_split($data) as $char) {
            $crc ^= ord($char) << 8;

            for ($i = 0; $i < 8; $i++) {
                $crc = ($crc & 0x8000) ? (($crc << 1) ^ 0x1021) : ($crc << 1);
                $crc &= 0xFFFF;
            }
        }

        return strtoupper(str_pad(dechex($crc), 4, '0', STR_PAD_LEFT));
    }

    public static function image(string $payload): string
    {
        $options = new QROptions([
            'outputType' => QROutputInterface::GDIMAGE_PNG,
            'eccLevel' => EccLevel::M,
            'scale' => 6,
            'quietzoneSize' => 2,
            'outputBase64' => true,
        ]);

        return (new QRCode($options))->render($payload);
    }

    /**
     * @return array{payload: string, image: string, amount: int, memo: string}|null
     */
    public static function forInvoice(Invoice $invoice): ?array
    {
        $location = $invoice->contract?->room?->location;

        if (! $location || blank($location->bank_bin) || blank($location->bank_account_number)) {
            return null;
        }

        $amount = (int) round($invoice->remainingAmount());

        if ($amount <= 0) {
            return null;
        }

        $memo = self::cleanMemo($invoice->invoice_number);

        $payload = self::payload(
            $location->bank_bin,
            preg_replace('/\D/', '', $location->bank_account_number),
            $amount,
            $memo,
        );

        return [
            'payload' => $payload,
            'image' => self::image($payload),
            'amount' => $amount,
            'memo' => $memo,
        ];
    }

    private static function tlv(string $id, string $value): string
    {
        return $id . str_pad((string) strlen($value), 2, '0', STR_PAD_LEFT) . $value;
    }

    private static function cleanMemo(string $memo): string
    {
        $memo = preg_replace('/[^A-Za-z0-9 \-]/', '', Str::ascii($memo));

        return substr(trim($memo), 0, 25);
    }
}
