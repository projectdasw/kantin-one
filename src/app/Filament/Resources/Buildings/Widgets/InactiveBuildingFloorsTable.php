<?php

namespace App\Filament\Resources\Buildings\Widgets;

use App\Models\Building;
use App\Models\Floor;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\On;

class InactiveBuildingFloorsTable extends TableWidget
{
    protected static bool $isDiscovered = false;

    protected int|string|array $columnSpan = 'full';

    #[On('inactive-buildings-updated')]
    public function refreshTable(): void
    {
        $this->resetTable();
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading('Data lantai gedung nonaktif')
            ->description('Daftar seluruh lantai yang dimiliki oleh gedung/lahan berstatus nonaktif.')
            ->query(
                fn (): Builder => Floor::query()
                    ->with('building')
                    ->whereHas(
                        'building',
                        fn (Builder $query): Builder => $query
                            ->where('is_active', false)
                            ->whereNull('deleted_at'),
                    )
                    ->latest('created_at'),
            )
            ->columns([
                TextColumn::make('building.code')
                    ->label('Kode gedung')
                    ->badge()
                    ->color('gray')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('building.name')
                    ->label('Nama gedung/lahan')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('code')
                    ->label('Kode lantai')
                    ->badge()
                    ->color('info')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('name')
                    ->label('Nama lantai')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('description')
                    ->label('Deskripsi')
                    ->placeholder('—')
                    ->limit(50)
                    ->toggleable(),
                IconColumn::make('is_active')
                    ->label('Aktif')
                    ->boolean(),
                TextColumn::make('created_at')
                    ->label('Dibuat')
                    ->dateTime('d M Y')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('status_indicator')
                    ->label('Aksi')
                    ->badge()
                    ->state(function (Floor $record): array {
                        if ($record->trashed()) {
                            return ['Dihapus'];
                        }

                        return $record->is_active
                            ? ['Aktif', 'Gedung nonaktif']
                            : ['Nonaktif', 'Gedung nonaktif'];
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'Aktif' => 'success',
                        'Gedung nonaktif' => 'warning',
                        'Dihapus' => 'danger',
                        default => 'gray',
                    }),
            ])
            ->filters([
                SelectFilter::make('building_id')
                    ->label('Gedung')
                    ->placeholder('Semua gedung')
                    ->options(
                        fn (): array => Building::query()
                            ->where('is_active', false)
                            ->orderBy('name')
                            ->pluck('name', 'id')
                            ->all(),
                    )
                    ->searchable(),
            ])
            ->filtersLayout(FiltersLayout::AboveContent)
            ->filtersFormColumns(1)
            ->filtersFormWidth('lg')
            ->deferFilters(false)
            ->recordActions([])
            ->emptyStateHeading('Belum ada data lantai')
            ->emptyStateDescription('Tidak ada lantai yang dimiliki oleh gedung/lahan nonaktif.')
            ->defaultPaginationPageOption(10)
            ->paginationPageOptions([10, 25, 50]);
    }
}
