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
            ->heading(__('Data lantai gedung nonaktif'))
            ->description(__('Daftar seluruh lantai yang dimiliki oleh gedung/lahan berstatus nonaktif.'))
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
                    ->label(__('Kode gedung'))
                    ->badge()
                    ->color('gray')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('building.name')
                    ->label(__('Nama gedung/lahan'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('code')
                    ->label(__('Kode lantai'))
                    ->badge()
                    ->color('info')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('name')
                    ->label(__('Nama lantai'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('description')
                    ->label(__('Deskripsi'))
                    ->placeholder('—')
                    ->limit(50)
                    ->toggleable(),
                IconColumn::make('is_active')
                    ->label(__('Aktif'))
                    ->boolean(),
                TextColumn::make('created_at')
                    ->label(__('Dibuat'))
                    ->dateTime('d M Y')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('status_indicator')
                    ->label(__('Aksi'))
                    ->badge()
                    ->state(function (Floor $record): array {
                        if ($record->trashed()) {
                            return [__('Dihapus')];
                        }

                        return $record->is_active
                            ? [__('Aktif'), __('Gedung nonaktif')]
                            : [__('Nonaktif'), __('Gedung nonaktif')];
                    })
                    ->color(fn (string $state): string => match ($state) {
                        __('Aktif') => 'success',
                        __('Gedung nonaktif') => 'warning',
                        __('Dihapus') => 'danger',
                        default => 'gray',
                    }),
            ])
            ->filters([
                SelectFilter::make('building_id')
                    ->label(__('Gedung'))
                    ->placeholder(__('Semua gedung'))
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
            ->emptyStateHeading(__('Belum ada data lantai'))
            ->emptyStateDescription(__('Tidak ada lantai yang dimiliki oleh gedung/lahan nonaktif.'))
            ->defaultPaginationPageOption(10)
            ->paginationPageOptions([10, 25, 50]);
    }
}
