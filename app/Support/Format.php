<?php

namespace App\Support;

class Format
{
    private const DIGITS = ['không', 'một', 'hai', 'ba', 'bốn', 'năm', 'sáu', 'bảy', 'tám', 'chín'];

    public static function money(mixed $value): string
    {
        return number_format((float) $value, 0, ',', '.') . ' đ';
    }

    public static function number(mixed $value): string
    {
        return rtrim(rtrim(number_format((float) $value, 3, ',', '.'), '0'), ',');
    }

    public static function moneyInWords(mixed $value): string
    {
        $number = (int) round((float) $value);

        if ($number <= 0) {
            return 'Không đồng';
        }

        $units = ['', ' nghìn', ' triệu', ' tỷ'];
        $groups = [];

        while ($number > 0) {
            $groups[] = $number % 1000;
            $number = intdiv($number, 1000);
        }

        $parts = [];

        for ($i = count($groups) - 1; $i >= 0; $i--) {
            if ($groups[$i] === 0) {
                continue;
            }

            $parts[] = self::readGroup($groups[$i], $i < count($groups) - 1) . ($units[$i] ?? '');
        }

        $text = trim(implode(' ', $parts));

        return mb_strtoupper(mb_substr($text, 0, 1)) . mb_substr($text, 1) . ' đồng';
    }

    private static function readGroup(int $n, bool $full): string
    {
        $hundreds = intdiv($n, 100);
        $tens = intdiv($n % 100, 10);
        $units = $n % 10;
        $parts = [];

        if ($hundreds > 0 || $full) {
            $parts[] = self::DIGITS[$hundreds] . ' trăm';
        }

        if ($tens > 1) {
            $parts[] = self::DIGITS[$tens] . ' mươi';

            $parts[] = match (true) {
                $units === 1 => 'mốt',
                $units === 4 => 'tư',
                $units === 5 => 'lăm',
                $units > 0 => self::DIGITS[$units],
                default => null,
            };
        } elseif ($tens === 1) {
            $parts[] = 'mười';

            $parts[] = match (true) {
                $units === 5 => 'lăm',
                $units > 0 => self::DIGITS[$units],
                default => null,
            };
        } elseif ($units > 0) {
            if ($hundreds > 0 || $full) {
                $parts[] = 'lẻ';
            }

            $parts[] = self::DIGITS[$units];
        }

        return implode(' ', array_filter($parts));
    }
}
