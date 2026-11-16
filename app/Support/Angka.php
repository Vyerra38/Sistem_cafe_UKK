<?php
namespace App\Support;

class Angka{
    public static function fmt(int|float|string|null $n):string
    {
        return rtrim(rtrim(number_format((float) $n, 3, ',', '.'),'0'),',');
    }

    public static function rp(int|float|string|null $n): string
    {
        return 'Rp ' .number_format((float) $n, 0, ',', '.');
    }
}