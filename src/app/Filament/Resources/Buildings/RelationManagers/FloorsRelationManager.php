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

class FloorsRelationManager extends RelationManager
{
    protected static string $relationship = 'floors';

    protected static ?string $title = 'Daftar lantai';

    protected static ?string $modelLabel = 'lantai';

    protected static ?string $pluralModelLabel = 'lantai';

    public function isReadOnly(): bool
    {
        return false;
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('code')
                    ->label('Kode lantai')
                    ->required()
                    ->maxLength(30)
                    ->disabled(fn (string $operation): bool => $operation === 'edit')
                    ->dehydrated(),
                TextInput::make('name')
                    ->label('Nama lantai')
                    ->required()
                    ->maxLength(255),
                Textarea::make('description')
                    ->label('Deskripsi')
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
                    ->label('Kode lantai')
                    ->badge()
                    ->color('gray')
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

                        if (! (bool) $this->getOwnerRecord()->is_active) {
                            return ['Nonaktif', 'Gedung nonaktif'];
                        }

                        if (! $record->is_active) {
                            return ['Nonaktif'];
                        }

                        return $record->tables_count > 0
                            ? ['Aktif', 'Digunakan']
                            : ['Aktif', 'Belum digunakan'];
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'Aktif' => 'success',
                        'Digunakan' => 'info',
                        'Belum digunakan', 'Gedung nonaktif' => 'warning',
                        'Dihapus' => 'danger',
                        default => 'gray',
                    }),
            ])
            ->filters([
                SelectFilter::make('is_active')
                    ->label('Status')
                    ->options([
                        1 => 'Aktif',
                        0 => 'Nonaktif',
                    ]),
            ])
            ->filtersLayout(FiltersLayout::AboveContent)
            ->deferFilters(false)
            ->headerActions([
                CreateAction::make()
                    ->label('Tambah lantai')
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
