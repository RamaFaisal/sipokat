<?php

namespace App\Providers;

use Filament\Forms\Components\Field;
use Illuminate\Support\Carbon;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
    }

    public function boot(): void
    {
        Carbon::setLocale('id');

        Field::configureUsing(function (Field $field): void {
            $field->validationAttribute(fn (Field $component): string => (string) $component->getLabel());
        });
    }
}
