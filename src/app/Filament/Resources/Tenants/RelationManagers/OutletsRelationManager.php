<?php

namespace App\Filament\Resources\Tenants\RelationManagers;

use App\Models\Canteen;
use App\Models\Outlet;
use Filament\Actions\CreateAction;
use Filament\Forms\Components\Select;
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

class OutletsRelationManager extends RelationManager
{
    protected static string $relationship = 'outlets';

    public static function getTitle(Model $ownerRecord, string $pageClass): string
    {
        return __('Daftar outlet');
    }

    public static function getModelLabel(): string
    {
        return __('outlet');
    }

    public static function getPluralModelLabel(): string
    {
        return __('outlet');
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
                    ->label(__('Kode outlet'))
                    ->required()
                    ->maxLength(30)
                    ->unique(ignoreRecord: true)
                    ->disabled(fn (string $operation): bool => $operation === 'edit')
                    ->dehydrated(),
                TextInput::make('name')
                    ->label(__('Nama outlet'))
                    ->required()
                    ->maxLength(255),
                Select::make('canteen_id')
                    ->label(__('Kantin'))
                    ->options(fn (): array => Canteen::query()
                        ->where('is_active', true)
                        ->orderBy('name')
                        ->pluck('name', 'id')
                        ->all())
                    ->searchable()
                    ->nullable(),
                TextInput::make('location')
                    ->label(__('Lokasi / nomor stand'))
                    ->maxLength(255),
                TextInput::make('phone')
                    ->label(__('Telepon outlet'))
                    ->tel()
                    ->maxLength(30),
                TextInput::make('email')
                    ->label(__('Email outlet'))
                    ->email()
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
            ->modifyQueryUsing(fn (Builder $query): Builder => $query
                ->with(['canteen'])
                ->withCount(['products', 'users']))
            ->columns([
                TextColumn::make('code')
                    ->label(__('Kode outlet'))
                    ->badge()
                    ->color('gray')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('name')
                    ->label(__('Nama outlet'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('canteen.name')
                    ->label(__('Kantin'))
                    ->placeholder('—')
                    ->description(function (Outlet $record): ?string {
                        if (! $record->canteen) {
                            return null;
                        }

                        if ($record->canteen->trashed()) {
                            return __('Tidak dapat digunakan (terhapus)');
                        }

                        if (! $record->canteen->is_active) {
                            return __('Nonaktif');
                        }

                        return null;
                    })
                    ->searchable()
                    ->sortable(),
                TextColumn::make('location')
                    ->label(__('Lokasi / stand'))
                    ->placeholder('—')
                    ->toggleable(),
                TextColumn::make('products_count')
                    ->label(__('Menu'))
                    ->sortable(),
                IconColumn::make('is_active')
                    ->label(__('Aktif'))
                    ->boolean(),
                TextColumn::make('created_at')
                    ->label(__('Dibuat'))
                    ->dateTime('d M Y')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('status_indicator')
                    ->label(__('Keterangan'))
                    ->badge()
                    ->state(function (Outlet $record): array {
                        if ($record->trashed()) {
                            return [__('Dihapus')];
                        }

                        if (! (bool) $this->getOwnerRecord()->is_active) {
                            return [__('Nonaktif'), __('Tenant nonaktif')];
                        }

                        if (! $record->is_active) {
                            return [__('Nonaktif')];
                        }

                        return [__('Aktif')];
                    })
                    ->color(fn (string $state): string => match ($state) {
                        __('Aktif') => 'success',
                        __('Tenant nonaktif') => 'warning',
                        __('Dihapus') => 'danger',
                        default => 'gray',
                    }),
            ])
            ->filters([
                SelectFilter::make('canteen_id')
                    ->label(__('Kantin'))
                    ->relationship('canteen', 'name')
                    ->searchable(),
                SelectFilter::make('is_active')
                    ->label(__('Status'))
                    ->options([
                        1 => __('Aktif'),
                        0 => __('Nonaktif'),
                    ]),
            ])
            ->filtersLayout(FiltersLayout::AboveContent)
            ->filtersFormColumns(2)
            ->filtersFormWidth('lg')
            ->deferFilters(false)
            ->headerActions([
                CreateAction::make()
                    ->label(__('Tambah outlet'))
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
