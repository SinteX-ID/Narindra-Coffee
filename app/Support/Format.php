<?php

namespace App\Support;

use Carbon\CarbonInterface;
use DateTimeInterface;
use Illuminate\Support\Carbon;

class Format
{
    public static function rupiah(int|float $amount): string
    {
        return 'Rp '.number_format((int) round($amount), 0, ',', '.');
    }

    public static function tanggal(DateTimeInterface|CarbonInterface|string|null $date): string
    {
        if ($date === null) {
            return '-';
        }

        $carbon = $date instanceof CarbonInterface
            ? $date
            : Carbon::parse($date);

        return $carbon->translatedFormat('l, d M Y');
    }
}
