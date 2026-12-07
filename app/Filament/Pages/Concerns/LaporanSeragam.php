<?php

namespace App\Filament\Pages\Concerns;

use App\Support\LaporanExcel;
use App\Support\Tanggal;
use Barryvdh\DomPDF\Facade\Pdf;
use Filament\Actions\Action;
use Filament\Support\Icons\Heroicon;

trait LaporanSeragam
{
    abstract public function judulLaporan(): string;

    abstract public function labelPeriode(): string;

    abstract public function ringkasan(): array;

    abstract public function kolomEkspor(): array;

    abstract public function barisEkspor(): iterable;

    abstract public function namaBerkas(): string;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('generate')
                ->label('Muat Ulang')
                ->icon(Heroicon::OutlinedArrowPath)
                ->color('primary')
                ->action('generate'),
            Action::make('export')
                ->label('Export Excel')
                ->icon(Heroicon::OutlinedDocumentArrowDown)
                ->color('success')
                ->action('exportExcel')
                ->visible(fn (): bool => $this->rows->isNotEmpty()),
            Action::make('exportPdf')
                ->label('Export PDF')
                ->icon(Heroicon::OutlinedDocumentText)
                ->color('danger')
                ->action('exportPdf')
                ->visible(fn (): bool => $this->rows->isNotEmpty()),
        ];
    }

    public function exportExcel()
    {
        $this->generate();

        if ($this->rows->isEmpty()) {
            return null;
        }

        return LaporanExcel::unduh(
            $this->judulLaporan(),
            $this->labelPeriode(),
            $this->kolomEkspor(),
            $this->barisEkspor(),
            $this->namaBerkas().'-'.now()->format('Ymd_His').'.xlsx',
            $this->ringkasan(),
        );
    }

    public function exportPdf()
    {
        $this->generate();

        if ($this->rows->isEmpty()) {
            return null;
        }

        $pdf = Pdf::loadView('pdf.laporan', [
            'judul' => $this->judulLaporan(),
            'periode' => $this->labelPeriode(),
            'ringkasan' => $this->ringkasan(),
            'kolom' => $this->kolomEkspor(),
            'baris' => $this->barisEkspor(),
            'printedAt' => now()->translatedFormat(Tanggal::TAMPIL_JAM),
        ])->setPaper('a4', 'landscape');

        return response()->streamDownload(
            fn () => print ($pdf->output()),
            $this->namaBerkas().'-'.now()->format('Ymd_His').'.pdf',
        );
    }
}
