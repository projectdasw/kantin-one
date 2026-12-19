<?php

namespace App\Filament\Resources\Buildings\RelationManagers;

use App\Models\Floor;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class FloorsRelationManager extends RelationManager
{
    protected static string $relationship = 'floors';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('Daftar lantai');
    }

    public static function getModelLabel(): string
    {
        return __('lantai');
    }

    public static function getPluralModelLabel(): string
    {
        return __('lantai');
    }

    public function isReadOnly(): bool
    {
        return false;
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('code')
                    ->label(__('Kode lantai'))
                    ->required()
                    ->maxLength(30)
                    ->disabled(fn (string $operation): bool => $operation === 'edit')
                    ->dehydrated(),
                TextInput::make('name')
                    ->label(__('Nama lantai'))
                    ->required()
                    ->maxLength(255),
                Textarea::make('description')
                    ->label(__('Deskripsi'))
                    ->rows(3)
                    ->columnSpanFull(),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->recordTitleAttribute('name')
            ->modifyQueryUsing(fn (Builder $query): Builder => $query->withCount('tables'))
            ->columns([
                TextColumn::make('code')
                    ->label(__('Kode lantai'))
                    ->badge()
                    ->color('gray')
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

                        if (! (bool) $this->getOwnerRecord()->is_active) {
                            return [__('Nonaktif'), __('Gedung nonaktif')];
                        }

                        if (! $record->is_active) {
                            return [__('Nonaktif')];
                        }

                        return $record->tables_count > 0
                            ? [__('Aktif'), __('Digunakan')]
                            : [__('Aktif'), __('Belum digunakan')];
                    })
                    ->color(fn (string $state): string => match ($state) {
                        __('Aktif') => 'success',
                        __('Digunakan') => 'info',
                        __('Belum digunakan'), __('Gedung nonaktif') => 'warning',
                        __('Dihapus') => 'danger',
                        default => 'gray',
                    }),
            ])
            ->filters([
                SelectFilter::make('is_active')
                    ->label(__('Status'))
                    ->options([
                        1 => __('Aktif'),
                        0 => __('Nonaktif'),
                    ]),
            ])
            ->filtersLayout(FiltersLayout::AboveContent)
            ->deferFilters(false)
            ->headerActions([
                CreateAction::make()
                    ->label(__('Tambah lantai'))
                    ->icon(Heroicon::OutlinedPlus)
                    ->visible(fn (): bool => ! $this->getOwnerRecord()->trashed() && (bool) $this->getOwnerRecord()->is_active)
                    ->mutateDataUsing(function (array $data): array {
                        $data['is_active'] = true;

                        return $data;
                    }),
            ])
            ->recordActions([]);
    }
}
