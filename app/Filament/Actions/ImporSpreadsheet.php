<?php

namespace App\Filament\Actions;

use App\Support\ImporterTemplate;
use App\Support\SpreadsheetImporter;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\HtmlString;

class ImporSpreadsheet
{
    public static function aksi(string $importerClass, string $entitas, string $namaBerkas): Action
    {
        return Action::make('impor')
            ->label('Import '.$entitas)
            ->icon(Heroicon::OutlinedArrowUpTray)
            ->modalHeading('Import '.$entitas)
            ->modalSubmitActionLabel('Proses')
            ->registerModalActions([
                Action::make('unduhTemplate')
                    ->label('Unduh Template')
                    ->icon(Heroicon::OutlinedDocumentArrowDown)
                    ->link()
                    ->action(fn () => ImporterTemplate::xlsx($importerClass, $namaBerkas.'.xlsx')),
            ])
            ->modalDescription(fn (Action $action): Htmlable => new HtmlString(
                '<p>Berkas Excel (.xlsx, .xls) atau CSV. Baris pertama berisi judul kolom, seperti pada template.</p></br>'
                .$action->getModalAction('unduhTemplate')?->toHtml()
            ))
            ->schema([
                FileUpload::make('berkas')
                    ->label('Berkas')
                    ->acceptedFileTypes(SpreadsheetImporter::TIPE)
                    ->storeFiles(false)
                    ->required(),
            ])
            ->action(function (array $data) use ($importerClass): void {
                $berkas = $data['berkas'];
                $asli = $berkas->getClientOriginalName();

                $ekstensi = strtolower(pathinfo($asli, PATHINFO_EXTENSION)) ?: 'xlsx';
                $sementara = tempnam(sys_get_temp_dir(), 'impor').'.'.$ekstensi;
                copy($berkas->getRealPath(), $sementara);

                try {
                    $hasil = SpreadsheetImporter::jalankan($importerClass, $sementara, $asli);
                } finally {
                    @unlink($sementara);
                }

                $badan = number_format($hasil['berhasil'], 0, ',', '.').' baris berhasil, '
                    .number_format($hasil['gagal'], 0, ',', '.').' baris gagal.';

                if ($hasil['pesan'] !== []) {
                    $badan .= ' '.implode(' ', $hasil['pesan']);
                }

                Notification::make()
                    ->title($hasil['gagal'] === 0 ? 'Import selesai' : 'Import selesai sebagian')
                    ->body($badan)
                    ->status($hasil['gagal'] === 0 ? 'success' : 'warning')
                    ->send();
            });
    }
}
