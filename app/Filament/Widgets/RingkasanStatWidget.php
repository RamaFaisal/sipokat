<?php

namespace App\Filament\Widgets;

use App\Models\Medicine;
use App\Models\MedicineStock;
use App\Models\Order;
use App\Support\AmbangEd;
use BezhanSalleh\FilamentShield\Traits\HasWidgetShield;
use Filament\Widgets\Widget;
use Illuminate\Support\Carbon;

class RingkasanStatWidget extends Widget
{
    use HasWidgetShield;

    protected static ?int $sort = -4;

    protected int|string|array $columnSpan = 'full';

    protected string $view = 'filament.widgets.ringkasan-stat';

    public function kartu(): array
    {
        return [
            $this->totalObat(),
            $this->stokKritis(),
            $this->mendekatiEd(),
            $this->penjualanBulanIni(),
        ];
    }

    private function totalObat(): array
    {
        $jumlah = Medicine::where('status', 'active')->count();

        return [
            'label' => 'Total Obat Aktif',
            'nilai' => number_format($jumlah, 0, ',', '.'),
            'keterangan' => 'Jumlah obat aktif',
            'ikon' => 'heroicon-o-rectangle-stack',
            'warna' => 'primary',
        ];
    }

    private function stokKritis(): array
    {
        $jumlah = Medicine::where('status', 'active')
            ->whereIn('stock_status', ['empty', 'almost_empty'])
            ->count();

        return [
            'label' => 'Obat Stok Kritis',
            'nilai' => number_format($jumlah, 0, ',', '.'),
            'keterangan' => 'Status stok habis atau menipis',
            'ikon' => 'heroicon-o-exclamation-triangle',
            'warna' => $jumlah > 0 ? 'danger' : 'success',
        ];
    }

    private function mendekatiEd(): array
    {
        $hariIni = Carbon::now()->startOfDay();

        $jumlah = MedicineStock::layers()
            ->withRemainingStock()
            ->whereNotNull('expired_date')
            ->whereBetween('expired_date', [
                $hariIni->toDateString(),
                $hariIni->copy()->addDays(AmbangEd::PANTAU)->toDateString(),
            ])
            ->whereHas('medicine', fn ($q) => $q->where('status', 'active'))
            ->distinct('medicine_id')
            ->count('medicine_id');

        return [
            'label' => 'Obat Mendekati ED',
            'nilai' => number_format($jumlah, 0, ',', '.'),
            'keterangan' => 'Batch bersisa dengan ED ≤ '.AmbangEd::PANTAU.' hari',
            'ikon' => 'heroicon-o-clock',
            'warna' => $jumlah > 0 ? 'warning' : 'success',
        ];
    }

    private function penjualanBulanIni(): array
    {
        $total = Order::query()
            ->whereDate('order_date', '>=', Carbon::now()->startOfMonth()->toDateString())
            ->whereDate('order_date', '<=', Carbon::now()->endOfMonth()->toDateString())
            ->sum('grand_total');

        return [
            'label' => 'Penjualan Bulan Ini',
            'nilai' => 'Rp '.number_format((float) $total, 0, ',', '.'),
            'keterangan' => Carbon::now()->translatedFormat('F Y'),
            'ikon' => 'heroicon-o-banknotes',
            'warna' => 'success',
        ];
    }

    public function kelasWarna(string $warna): string
    {
        return match ($warna) {
            'danger' => 'text-danger-600 dark:text-danger-400',
            'warning' => 'text-warning-600 dark:text-warning-400',
            'success' => 'text-success-600 dark:text-success-400',
            default => 'text-primary-600 dark:text-primary-400',
        };
    }
}
