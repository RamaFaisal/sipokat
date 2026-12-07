<?php

namespace App\Support;

use App\Filament\Pages\LaporanKedaluwarsa;
use App\Filament\Pages\LaporanMoving;
use App\Filament\Pages\LaporanOpname;
use App\Filament\Pages\LaporanPembelianPbf;
use App\Filament\Pages\LaporanRekap;
use App\Filament\Pages\LaporanStokObat;

class MenuLaporan
{
    public static function tabs(): array
    {
        return [
            LaporanRekap::class => 'Rekap Penjualan & Pembelian',
            LaporanMoving::class => 'Fast / Slow Moving',
            LaporanKedaluwarsa::class => 'Akan Kedaluwarsa',
            LaporanStokObat::class => 'Rekap Stok per Obat',
            LaporanPembelianPbf::class => 'Pembelian per PBF',
            LaporanOpname::class => 'Hasil Stok Opname',
        ];
    }

    public static function untukPengguna(string $halamanAktif): array
    {
        $tabs = [];

        foreach (self::tabs() as $kelas => $label) {
            if (! $kelas::canAccess()) {
                continue;
            }

            $tabs[] = [
                'label' => $label,
                'url' => $kelas::getUrl(),
                'aktif' => $kelas === $halamanAktif,
            ];
        }

        return $tabs;
    }
}
