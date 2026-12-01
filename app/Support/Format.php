<?php

namespace App\Support;

class Format
{
    public static function money(mixed $value): string
    {
        return number_format((float) $value, 0, ',', '.') . ' đ';
    }

    public static function number(mixed $value): string
    {
        return rtrim(rtrim(number_format((float) $value, 3, ',', '.'), '0'), ',');
    }
}
