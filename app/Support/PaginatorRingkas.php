<?php

namespace App\Support;

use Illuminate\Pagination\LengthAwarePaginator;

class PaginatorRingkas extends LengthAwarePaginator
{
    private const TETANGGA = 1;

    private const TANPA_PERSINGKAT = 7;

    protected function elements(): array
    {
        $terakhir = $this->lastPage();

        if ($terakhir <= self::TANPA_PERSINGKAT) {
            return [$this->getUrlRange(1, $terakhir)];
        }

        $lebar = (self::TETANGGA * 2) + 1;

        $mulai = max(1, min($this->currentPage() - self::TETANGGA, $terakhir - $lebar + 1));
        $akhir = min($terakhir, max($this->currentPage() + self::TETANGGA, $lebar));

        $elemen = [];

        if ($mulai > 1) {
            $elemen[] = $this->getUrlRange(1, 1);

            if ($mulai > 2) {
                $elemen[] = '...';
            }
        }

        $elemen[] = $this->getUrlRange($mulai, $akhir);

        if ($akhir < $terakhir) {
            if ($akhir < $terakhir - 1) {
                $elemen[] = '...';
            }

            $elemen[] = $this->getUrlRange($terakhir, $terakhir);
        }

        return $elemen;
    }
}
