<?php

namespace App\Support;

class AmbangEd
{
    public const MENDESAK = 30;

    public const WASPADA = 60;

    public const PANTAU = 90;

    public static function warna(?int $sisaHari): string
    {
        return match (true) {
            $sisaHari === null => 'gray',
            $sisaHari <= self::MENDESAK => 'danger',
            $sisaHari <= self::WASPADA => 'warning',
            $sisaHari <= self::PANTAU => 'success',
            default => 'gray',
        };
    }

    public static function kelasBaris(?int $sisaHari): ?string
    {
        return match (self::warna($sisaHari)) {
            'danger' => 'bg-danger-50 dark:bg-danger-500/10',
            'warning' => 'bg-warning-50 dark:bg-warning-500/10',
            'success' => 'bg-success-50 dark:bg-success-500/10',
            default => null,
        };
    }

    public static function dipantau(?int $sisaHari): bool
    {
        return $sisaHari !== null && $sisaHari <= self::PANTAU;
    }
}
