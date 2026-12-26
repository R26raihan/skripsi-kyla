<?php

namespace App\Support;

use Carbon\Carbon;
use DateTimeInterface;

class IndonesianFormatter
{
    private const MONTHS_SHORT = [
        1 => 'Jan',
        2 => 'Feb',
        3 => 'Mar',
        4 => 'Apr',
        5 => 'Mei',
        6 => 'Jun',
        7 => 'Jul',
        8 => 'Agu',
        9 => 'Sep',
        10 => 'Okt',
        11 => 'Nov',
        12 => 'Des',
    ];

    private const MONTHS_LONG = [
        1 => 'Januari',
        2 => 'Februari',
        3 => 'Maret',
        4 => 'April',
        5 => 'Mei',
        6 => 'Juni',
        7 => 'Juli',
        8 => 'Agustus',
        9 => 'September',
        10 => 'Oktober',
        11 => 'November',
        12 => 'Desember',
    ];

    private const DAYS = [
        1 => 'Senin',
        2 => 'Selasa',
        3 => 'Rabu',
        4 => 'Kamis',
        5 => 'Jumat',
        6 => 'Sabtu',
        7 => 'Minggu',
    ];

    public static function compactNumber(int|float $value): string
    {
        $abs = abs($value);
        $sign = $value < 0 ? '-' : '';

        if ($abs >= 1_000_000) {
            return $sign.self::trimTrailingZeros(number_format($abs / 1_000_000, 1, ',', '.')).' jt';
        }

        if ($abs >= 1_000) {
            $decimals = $abs >= 100_000 ? 0 : 1;

            return $sign.self::trimTrailingZeros(number_format($abs / 1_000, $decimals, ',', '.')).' rb';
        }

        return $sign.number_format($abs, 0, ',', '.');
    }

    public static function number(int|float $value): string
    {
        return number_format($value, 0, ',', '.');
    }

    public static function percent(float $value, int $decimals = 1): string
    {
        return number_format($value, $decimals, ',', '.').'%';
    }

    public static function decimal(float $value, int $decimals = 2): string
    {
        return number_format($value, $decimals, ',', '.');
    }

    public static function dateShort(string|DateTimeInterface|null $date): string
    {
        if (! $date) {
            return '—';
        }

        $carbon = $date instanceof DateTimeInterface ? Carbon::instance($date) : Carbon::parse($date);
        $month = self::MONTHS_SHORT[$carbon->month] ?? $carbon->format('M');

        return $carbon->day.' '.$month.' '.$carbon->year;
    }

    public static function dateTimeShort(string|DateTimeInterface|null $date): string
    {
        if (! $date) {
            return '—';
        }

        $carbon = $date instanceof DateTimeInterface ? Carbon::instance($date) : Carbon::parse($date);

        return self::dateShort($carbon).', '.$carbon->format('H.i');
    }

    public static function monthYear(string|DateTimeInterface|null $date): string
    {
        if (! $date) {
            return '—';
        }

        $carbon = $date instanceof DateTimeInterface ? Carbon::instance($date) : Carbon::parse($date);

        return (self::MONTHS_LONG[$carbon->month] ?? $carbon->format('F')).' '.$carbon->year;
    }

    public static function dayName(int $isoDay): string
    {
        return self::DAYS[$isoDay] ?? '—';
    }

    public static function hourWindow(int $hour): string
    {
        $end = ($hour + 2) % 24;

        return sprintf('%02d.00–%02d.00', $hour, $end);
    }

    private static function trimTrailingZeros(string $formatted): string
    {
        if (! str_contains($formatted, ',')) {
            return $formatted;
        }

        return rtrim(rtrim($formatted, '0'), ',');
    }
}
