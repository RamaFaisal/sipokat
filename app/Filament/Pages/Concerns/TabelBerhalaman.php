<?php

namespace App\Filament\Pages\Concerns;

use App\Support\PaginatorRingkas;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Livewire\WithPagination;

trait TabelBerhalaman
{
    use WithPagination;

    public int|string $perPage = 10;

    public string $pencarian = '';

    abstract public function kolomPencarian(): array;

    public function barisTersaring(): Collection
    {
        $baris = $this->rows instanceof Collection ? $this->rows : collect($this->rows);
        $kata = mb_strtolower(trim($this->pencarian));

        if ($kata === '') {
            return $baris->values();
        }

        $kolom = $this->kolomPencarian();

        return $baris
            ->filter(fn (array $isi): bool => collect($kolom)->contains(
                fn (string $kunci): bool => str_contains(mb_strtolower((string) ($isi[$kunci] ?? '')), $kata),
            ))
            ->values();
    }

    public function updatedPencarian(): void
    {
        $this->resetPage();
    }

    public function pilihanPerHalaman(): array
    {
        return [10, 25, 50, 'all'];
    }

    public function halaman(): LengthAwarePaginator
    {
        $baris = $this->barisTersaring();

        $perHalaman = $this->perPage === 'all'
            ? max(1, $baris->count())
            : max(1, (int) $this->perPage);

        $halamanTerakhir = max(1, (int) ceil($baris->count() / $perHalaman));
        $halaman = min(max(1, (int) $this->getPage()), $halamanTerakhir);

        return new PaginatorRingkas(
            $baris->forPage($halaman, $perHalaman)->values(),
            $baris->count(),
            $perHalaman,
            $halaman,
            ['path' => PaginatorRingkas::resolveCurrentPath()],
        );
    }

    public function updatedPerPage(): void
    {
        $this->resetPage();
    }
}
