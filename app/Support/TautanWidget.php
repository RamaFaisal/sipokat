<?php

namespace App\Support;

use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\HtmlString;

class TautanWidget
{
    public static function judul(string $teks, ?string $url): string|Htmlable
    {
        if ($url === null) {
            return $teks;
        }

        return new HtmlString(sprintf(
            '<a href="%s" class="hover:underline" title="Buka menu terkait">%s</a>',
            e($url),
            e($teks),
        ));
    }
}
