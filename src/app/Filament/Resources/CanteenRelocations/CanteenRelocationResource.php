<?php

namespace App\Filament\Resources\CanteenRelocations;

use App\Filament\Resources\CanteenRelocations\Pages\ManageCanteenRelocations;
use App\Models\CanteenRelocation;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class CanteenRelocationResource extends Resource
{
    protected static ?string $model = CanteenRelocation::class;

    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $modelLabel = 'riwayat relokasi';

    protected static ?string $pluralModelLabel = 'riwayat relokasi';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMapPin;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([

            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('created_at')->label('Waktu')->dateTime('d M Y H:i')->sortable(),
                TextColumn::make('canteen_code')->label('Kode kantin')->searchable()->sortable(),
                TextColumn::make('canteen_name')->label('Kantin')->searchable()->sortable(),
                TextColumn::make('old_building_name')->label('Gedung asal')->placeholder('—'),
                TextColumn::make('old_floor_name')->label('Lantai asal')->placeholder('—'),
                TextColumn::make('new_building_name')->label('Gedung tujuan')->searchable(),
                TextColumn::make('new_floor_name')->label('Lantai tujuan')->searchable(),
                TextColumn::make('relocated_by_name')->label('Dipindahkan oleh')->searchable(),
            ])
            ->filters([
                SelectFilter::make('canteen_id')
                    ->label('Kantin')
                    ->relationship('canteen', 'name')
                    ->searchable(),
            ])
            ->filtersLayout(FiltersLayout::AboveContent)
            ->filtersFormColumns(2)
            ->filtersFormWidth('lg')
            ->deferFilters(false)
            ->recordActions([])
            ->toolbarActions([]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ManageCanteenRelocations::route('/'),
        ];
    }
}
