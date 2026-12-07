<?php

namespace App\Support;

use Filament\Actions\Imports\Importer;
use Filament\Actions\Imports\Models\Import;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Throwable;

class SpreadsheetImporter
{
    public const TIPE = [
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'application/vnd.ms-excel',
        'text/csv',
        'text/plain',
    ];

    public static function jalankan(string $importerClass, string $path, string $namaBerkas): array
    {
        [$header, $baris] = self::baca($path);

        if ($header === []) {
            return ['berhasil' => 0, 'gagal' => 0, 'pesan' => ['Berkas kosong atau tidak ada baris judul kolom.']];
        }

        [$peta, $hilang] = self::petakanKolom($importerClass, $header);

        if ($hilang !== []) {
            return [
                'berhasil' => 0,
                'gagal' => count($baris),
                'pesan' => ['Kolom wajib tidak ditemukan di berkas: '.implode(', ', $hilang).'. Unduh template untuk melihat susunan kolomnya.'],
            ];
        }

        $import = Import::create([
            'file_name' => $namaBerkas,
            'file_path' => $namaBerkas,
            'importer' => $importerClass,
            'total_rows' => count($baris),
            'user_id' => auth()->id(),
        ]);

        $importer = new $importerClass($import, $peta, []);

        $berhasil = 0;
        $pesan = [];

        foreach ($baris as $nomor => $isi) {
            try {
                $importer($isi);
                $berhasil++;
            } catch (ValidationException $e) {
                $pesan[] = 'Baris '.$nomor.': '.collect($e->errors())->flatten()->implode(' ');
            } catch (Throwable $e) {
                $pesan[] = 'Baris '.$nomor.': '.$e->getMessage();
            }
        }

        $import->update([
            'processed_rows' => count($baris),
            'successful_rows' => $berhasil,
            'completed_at' => now(),
        ]);

        return [
            'berhasil' => $berhasil,
            'gagal' => count($baris) - $berhasil,
            'pesan' => array_slice($pesan, 0, 5),
        ];
    }

    private static function baca(string $path): array
    {
        $sheet = IOFactory::load($path)->getActiveSheet()->toArray(null, true, false, false);

        $header = [];
        $barisHeader = 0;

        foreach ($sheet as $nomor => $isi) {
            if (self::kosong($isi)) {
                continue;
            }

            $header = array_map(fn ($nilai): string => trim((string) $nilai), $isi);
            $barisHeader = $nomor;
            break;
        }

        if ($header === []) {
            return [[], []];
        }

        $baris = [];

        foreach ($sheet as $nomor => $isi) {
            if ($nomor <= $barisHeader || self::kosong($isi)) {
                continue;
            }

            $data = [];

            foreach ($header as $kolom => $judul) {
                if ($judul === '') {
                    continue;
                }

                $nilai = $isi[$kolom] ?? null;
                $data[$judul] = is_string($nilai) ? trim($nilai) : $nilai;
            }

            $baris[$nomor + 1] = $data;
        }

        return [$header, $baris];
    }

    private static function kosong(array $isi): bool
    {
        return collect($isi)->filter(fn ($nilai): bool => filled($nilai))->isEmpty();
    }

    private static function petakanKolom(string $importerClass, array $header): array
    {
        $peta = [];
        $hilang = [];

        foreach ($importerClass::getColumns() as $kolom) {
            $tebakan = $kolom->getGuesses();
            $cocok = null;

            foreach ($header as $judul) {
                if ($judul === '') {
                    continue;
                }

                if (in_array(Str::lower($judul), $tebakan, true)) {
                    $cocok = $judul;
                    break;
                }
            }

            $peta[$kolom->getName()] = $cocok;

            if ($cocok === null && $kolom->isMappingRequired()) {
                $hilang[] = $kolom->getLabel() ?? $kolom->getName();
            }
        }

        return [$peta, $hilang];
    }
}
