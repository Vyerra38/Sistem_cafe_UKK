<?php

namespace App\Support;

class Satuan
{
    // satuan [satuan dasar, pengali]
    private const PETA = [
        'g' => ['g', 1], 'gr' => ['g', 1], 'gram' => ['g', 1],
        'kg' => ['g', 1000], 'kilo' => ['g', 1000], 'kilogram' => ['g', 1000],
        'ml' => ['ml', 1], 'mililiter' => ['ml', 1],
        'l' => ['ml', 1000], 'lt' => ['ml', 1000], 'liter' => ['ml', 1000],
        'pcs' => ['pcs', 1], 'pc' => ['pcs', 1], 'buah' => ['pcs', 1],
    ];

    public static function normal(?string $satuan): ?array
    {
        $kunci = strtolower(trim((string) $satuan));
        if (! isset(self::PETA[$kunci])) {
            return null;
        }
        [$base, $faktor] = self::PETA[$kunci];

        return ['base' => $base, 'faktor' => $faktor];
    }

    //Merapikan nama: hapus spasi di awal/akhir dan spasi ganda
    public static function nama(string $nama): string
    {
        return trim(preg_replace('/\s+/u', ' ', $nama));
    }

    // "1.5", "1,5", "Rp 18.000" -> float
    public static function angka(string|int|float|null $nilai): float
    {
        $s = str_ireplace(["\xC2\xA0", ' ', 'Rp'], '', (string) $nilai);
        if ($s === '') {
            return 0.0;
        }
        if (str_contains($s, ',') && str_contains($s, '.')) {
            $s = strrpos($s, ',') > strrpos($s, '.')
                ? str_replace(',', '.', str_replace('.', '', $s))
                : str_replace(',', '', $s);
        } elseif (str_contains($s, ',')) {
            $s = str_replace(',', '.', $s);
        }

        return (float) $s;
    }
}