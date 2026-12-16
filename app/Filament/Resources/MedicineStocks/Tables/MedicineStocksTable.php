<?php

namespace App\Filament\Resources\MedicineStocks\Tables;

use App\Filament\Pages\MedicineStockDetail;
use App\Models\Medicine;
use App\Models\MedicineStock;
use App\Support\AmbangEd;
use App\Support\Tanggal;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class MedicineStocksTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->deferFilters(false)
            ->query(Medicine::query()->addSelect([
                'ed_terdekat' => MedicineStock::query()
                    ->selectRaw('min(expired_date)')
                    ->whereColumn('medicine_stocks.medicine_id', 'medicines.id')
                    ->layers()
                    ->whereNotNull('expired_date')
                    ->withRemainingStock(),
            ]))
            ->modifyQueryUsing(function (Builder $query, $livewire): Builder {
                [$awalPeriode, $akhirPeriode] = self::periode($livewire);

                return $query->addSelect([
                    'init_stock' => self::saldoSampai($awalPeriode->copy()->subDay()),
                    'current_stock' => self::saldoSampai($akhirPeriode),
                ]);
            })
            ->columns([
                TextColumn::make('name')
                    ->label('Nama Obat')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('code')
                    ->label('Kode Obat')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('init_stock')
                    ->label('Stok Awal')
                    ->sortable()
                    ->numeric()
                    ->default(0)
                    ->alignEnd(),
                TextColumn::make('current_stock')
                    ->label('Stok Akhir Periode')
                    ->sortable()
                    ->numeric()
                    ->default(0)
                    ->alignEnd(),
                TextColumn::make('ed_terdekat')
                    ->label('Expired Date terdekat')
                    ->sortable()
                    ->badge()
                    ->placeholder('-')
                    ->color(fn ($state) => AmbangEd::warna(self::sisaHari($state)))
                    ->formatStateUsing(function ($state): string {
                        $sisa = self::sisaHari($state);
                        $tanggal = Carbon::parse($state)->translatedFormat(Tanggal::BULAN_TAHUN);

                        return $sisa !== null && $sisa < 0
                            ? $tanggal.' (lewat)'
                            : $tanggal.' ('.$sisa.' hari)';
                    }),
            ])
            ->filters([
                Filter::make('period')
                    ->form([
                        Select::make('year')
                            ->label('Tahun')
                            ->options(
                                collect(range(now()->year, now()->year - 10))
                                    ->mapWithKeys(fn ($year) => [$year => $year])
                            )
                            ->default(now()->year)
                            ->required()
                            ->live()
                            ->disablePlaceholderSelection(),

                        Select::make('month')
                            ->label('Bulan')
                            ->options([
                                1 => 'Januari',
                                2 => 'Februari',
                                3 => 'Maret',
                                4 => 'April',
                                5 => 'Mei',
                                6 => 'Juni',
                                7 => 'Juli',
                                8 => 'Agustus',
                                9 => 'September',
                                10 => 'Oktober',
                                11 => 'November',
                                12 => 'Desember',
                            ])
                            ->default(now()->month)
                            ->required()
                            ->live()
                            ->disablePlaceholderSelection(),
                    ])
                    ->columns(3)
                    ->columnSpanFull()
                    ->query(fn (Builder $query): Builder => $query),
            ], FiltersLayout::AboveContent)
            ->recordActions([
                Action::make('detail')
                    ->url(fn ($record): string => MedicineStockDetail::getUrl(['record' => $record]))
                    ->label('Lihat Kartu Stok'),
            ])
            ->toolbarActions([
            ]);
    }

    private static function periode($livewire): array
    {
        $filter = $livewire->tableFilters['period'] ?? [];
        $tahun = is_numeric($filter['year'] ?? null) ? (int) $filter['year'] : now()->year;
        $bulan = is_numeric($filter['month'] ?? null) ? (int) $filter['month'] : now()->month;

        $awal = Carbon::create($tahun, $bulan, 1)->startOfMonth();

        return [$awal, $awal->copy()->endOfMonth()];
    }

    private static function saldoSampai(Carbon $sampai): \Illuminate\Database\Query\Builder
    {
        return MedicineStock::query()
            ->selectRaw("coalesce(sum(case when type_account = 'D' then qty else -qty end), 0)")
            ->whereColumn('medicine_stocks.medicine_id', 'medicines.id')
            ->whereDate('date', '<=', $sampai->toDateString())
            ->toBase();
    }

    private static function sisaHari($state): ?int
    {
        if (blank($state)) {
            return null;
        }

        return (int) Carbon::today()->diffInDays(Carbon::parse($state)->startOfDay(), false);
    }
}
