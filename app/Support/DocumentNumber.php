<?php

namespace App\Support;

use DateTimeInterface;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class DocumentNumber
{
    public const SEQUENCE_LENGTH = 4;

    public static function next(
        string $prefix,
        string $table,
        string $column,
        DateTimeInterface|string|null $date = null,
    ): string {
        $head = self::head($prefix, $date);

        $last = DB::table($table)
            ->where($column, 'like', $head.'%')
            ->orderByDesc($column)
            ->value($column);

        return $head.self::pad(self::sequenceOf($last, $head) + 1);
    }

    public static function head(string $prefix, DateTimeInterface|string|null $date = null): string
    {
        $carbon = match (true) {
            $date instanceof DateTimeInterface => Carbon::instance($date),
            is_string($date) => Carbon::parse($date),
            default => Carbon::now(),
        };

        return $prefix.$carbon->format('Ymd');
    }

    public static function pad(int $sequence): string
    {
        return str_pad((string) $sequence, self::SEQUENCE_LENGTH, '0', STR_PAD_LEFT);
    }

    private static function sequenceOf(?string $number, string $head): int
    {
        if ($number === null || ! str_starts_with($number, $head)) {
            return 0;
        }

        return (int) substr($number, strlen($head));
    }
}
