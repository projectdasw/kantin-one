<?php

namespace App\Filament\Resources\Tables;

use App\Filament\Resources\Tables\Pages\CreateTable;
use App\Filament\Resources\Tables\Pages\ManageTables;
use App\Filament\Resources\Tables\Pages\RelocateTable;
use App\Filament\Resources\Tables\Pages\ViewTable;
use App\Models\Canteen;
use App\Models\Floor;
use App\Models\Order;
use App\Models\Table as Table1;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Components\ViewEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Group;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class TableResource extends Resource
{
    protected static ?string $model = Table1::class;

    protected static bool $shouldRegisterNavigation = false;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTableCells;

    public static function getModelLabel(): string
    {
        return __('meja');
    }

    public static function getPluralModelLabel(): string
    {
        return __('meja');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('canteen_id')
                    ->label(__('Kantin'))
                    ->options(fn (): array => Canteen::query()
                        ->where('is_active', true)
                        ->whereHas('building', fn (Builder $query): Builder => $query->where('is_active', true))
                        ->whereHas('floor', fn (Builder $query): Builder => $query->where('is_active', true))
                        ->orderBy('name')
                        ->get(['id', 'code', 'name'])
                        ->mapWithKeys(fn (Canteen $canteen): array => [
                            $canteen->id => "{$canteen->code} — {$canteen->name}",
                        ])
                        ->all())
                    ->searchable()
                    ->required(fn (string $operation): bool => $operation === 'create')
                    ->live()
                    ->helperText(function (Get $get): ?string {
                        $canteenId = $get('canteen_id');

                        if (blank($canteenId)) {
                            return null;
                        }

                        $canteen = Canteen::query()
                            ->with(['building', 'floor'])
                            ->find($canteenId);

                        if (! $canteen) {
                            return null;
                        }

                        $building = $canteen->building?->name ?? '—';
                        $floor = $canteen->floor?->name ?? '—';

                        return __('Lokasi otomatis: :building — :floor', [
                            'building' => $building,
                            'floor' => $floor,
                        ]);
                    })
                    ->hiddenOn('edit')
                    ->dehydrated(fn (string $operation): bool => $operation === 'create'),
                TextInput::make('table_number')
                    ->label(__('Nomor meja'))
                    ->disabled()
                    ->dehydrated(false)
                    ->hiddenOn('create'),
                TextInput::make('name')
                    ->label(__('Nama/label meja'))
                    ->required()
                    ->maxLength(100),
                TextInput::make('capacity')
                    ->label(__('Kapasitas'))
                    ->numeric()
                    ->minValue(1)
                    ->maxValue(32767)
                    ->default(4)
                    ->required(),
            ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema
            ->columns(['default' => 1, 'lg' => 3])
            ->components([
                Group::make([
                    Section::make(__('Informasi meja'))
                        ->schema([
                            TextEntry::make('table_number')
                                ->label(__('Nomor meja'))
                                ->badge()
                                ->color('info'),
                            TextEntry::make('is_active')
                                ->label(__('Status'))
                                ->badge()
                                ->formatStateUsing(fn (?bool $state): string => $state ? __('Aktif') : __('Nonaktif'))
                                ->color(fn (?bool $state): string => $state ? 'success' : 'gray'),
                            TextEntry::make('name')
                                ->label(__('Nama meja')),
                            TextEntry::make('capacity')
                                ->label(__('Kapasitas'))
                                ->badge()
                                ->color('info')
                                ->suffix(' '.__('orang')),
                        ])
                        ->columns(2),
                    Section::make(__('Lokasi'))
                        ->schema([
                            TextEntry::make('canteen_name')
                                ->label(__('Kantin'))
                                ->state(function (Table1 $record): string {
                                    $canteen = $record->canteen;
                                    $label = $canteen?->name ?? '—';

                                    if ($canteen?->trashed()) {
                                        $label .= ' ('.__('terhapus').')';
                                    } elseif ($canteen && ! $canteen->is_active) {
                                        $label .= ' ('.__('nonaktif').')';
                                    }

                                    return $label;
                                }),
                            TextEntry::make('building_name')
                                ->label(__('Gedung/lahan'))
                                ->state(function (Table1 $record): string {
                                    $building = $record->floor?->building;
                                    $label = $building?->name ?? '—';

                                    if ($building?->trashed()) {
                                        $label .= ' ('.__('terhapus').')';
                                    } elseif ($building && ! $building->is_active) {
                                        $label .= ' ('.__('nonaktif').')';
                                    }

                                    return $label;
                                }),
                            TextEntry::make('floor_name')
                                ->label(__('Lantai'))
                                ->state(function (Table1 $record): string {
                                    $floor = $record->floor;
                                    $label = $floor?->name ?? '—';

                                    if ($floor?->trashed()) {
                                        $label .= ' ('.__('terhapus').')';
                                    } elseif ($floor && ! $floor->is_active) {
                                        $label .= ' ('.__('nonaktif').')';
                                    }

                                    return $label;
                                }),
                        ])
                        ->columns(['default' => 1, 'sm' => 3]),
                ])
                    ->columnSpan(['default' => 1, 'lg' => 2]),
                Section::make('QR Code')
                    ->schema([
                        ViewEntry::make('qr_code')
                            ->hiddenLabel()
                            ->view('filament.tables.qr-code')
                            ->columnSpanFull(),
                    ])
                    ->columnSpan(['default' => 1, 'lg' => 1]),
                Section::make(__('Riwayat'))
                    ->schema([
                        TextEntry::make('created_at')
                            ->label(__('Dibuat'))
                            ->dateTime('d M Y H:i')
                            ->placeholder('—'),
                        TextEntry::make('updated_at')
                            ->label(__('Terakhir diperbarui'))
                            ->dateTime('d M Y H:i')
                            ->placeholder('—'),
                        TextEntry::make('deleted_at')
                            ->label(__('Dihapus'))
                            ->dateTime('d M Y H:i')
                            ->visible(fn (Table1 $record): bool => $record->trashed()),
                    ])
                    ->columns(['default' => 1, 'sm' => 3])
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        $livewire = $table->getLivewire();
        $showingDeletedRecords = $livewire instanceof ManageTables
            && $livewire->isShowingDeletedRecords();
        $showingInactiveRecords = $livewire instanceof ManageTables
            && $livewire->isShowingInactiveRecords();
        $isMasterMenu = ! $showingDeletedRecords && ! $showingInactiveRecords;

        $filters = [
            SelectFilter::make('canteen_id')
                ->label(__('Kantin'))
                ->relationship('canteen', 'name')
                ->searchable(),
        ];

        if ($isMasterMenu) {
            $filters[] = SelectFilter::make('is_active')
                ->label(__('Status'))
                ->options([1 => __('Aktif'), 0 => __('Nonaktif')]);
        }

        return $table
            ->columns([
                TextColumn::make('table_number')->label(__('Nomor'))->searchable()->sortable(),
                TextColumn::make('name')->label(__('Nama meja'))->searchable()->sortable(),
                TextColumn::make('canteen.name')
                    ->label(__('Kantin'))
                    ->placeholder('—')
                    ->description(function (Table1 $record): ?string {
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
                TextColumn::make('floor.name')
                    ->label(__('Lantai'))
                    ->placeholder('—')
                    ->description(function (Table1 $record): ?string {
                        if (! $record->floor) {
                            return null;
                        }

                        if ($record->floor->trashed()) {
                            return __('Tidak dapat digunakan (terhapus)');
                        }

                        if (! $record->floor->is_active) {
                            return __('Nonaktif');
                        }

                        return null;
                    })
                    ->searchable(),
                TextColumn::make('capacity')->label(__('Kapasitas'))->badge()->color('info')->sortable(),
                IconColumn::make('is_active')->label(__('Aktif'))->boolean(),
                TextColumn::make('deleted_at')->label(__('Dihapus'))->dateTime('d M Y H:i')->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters($filters)
            ->filtersLayout(FiltersLayout::AboveContent)
            ->filtersFormColumns(3)
            ->filtersFormWidth('lg')
            ->deferFilters(false)
            ->recordActions([
                ViewAction::make()
                    ->label(__('Detail'))
                    ->iconButton()
                    ->icon(Heroicon::OutlinedEye)
                    ->tooltip(__('Lihat detail meja'))
                    ->extraAttributes(['class' => 'btn btn-sm btn-outline-primary users-action-button', 'title' => __('Lihat detail meja'), 'data-bs-toggle' => 'tooltip', 'data-bs-title' => __('Lihat detail meja')], merge: true)
                    ->visible(fn (Table1 $record): bool => ! $showingInactiveRecords && ! $showingDeletedRecords && ! $record->trashed() && $record->is_active),
                EditAction::make()
                    ->label(__('Edit'))
                    ->iconButton()
                    ->icon(Heroicon::OutlinedPencilSquare)
                    ->tooltip(__('Edit meja'))
                    ->extraAttributes(['class' => 'btn btn-sm btn-warning users-action-button', 'title' => __('Edit meja'), 'data-bs-toggle' => 'tooltip', 'data-bs-title' => __('Edit meja')], merge: true)
                    ->visible(fn (Table1 $record): bool => ! $record->trashed() && $record->is_active),
                Action::make('toggleStatus')
                    ->label(fn (Table1 $record): string => $record->is_active ? __('Nonaktifkan') : __('Aktifkan'))
                    ->iconButton()
                    ->tooltip(fn (Table1 $record): string => $record->is_active ? __('Nonaktifkan meja') : __('Aktifkan meja'))
                    ->extraAttributes(fn (Table1 $record): array => [
                        'class' => 'btn btn-sm '.($record->is_active ? 'btn-danger' : 'btn-success').' users-action-button',
                        'data-bs-toggle' => 'tooltip',
                        'data-bs-title' => $record->is_active ? __('Nonaktifkan meja') : __('Aktifkan meja'),
                        'title' => $record->is_active ? __('Nonaktifkan meja') : __('Aktifkan meja'),
                    ], merge: true)
                    ->icon(fn (Table1 $record): Heroicon => $record->is_active ? Heroicon::OutlinedNoSymbol : Heroicon::OutlinedCheckCircle)
                    ->color(fn (Table1 $record): string => $record->is_active ? 'danger' : 'success')
                    ->requiresConfirmation()
                    ->action(function (Table1 $record): void {
                        if (! $record->is_active) {
                            $canteenIsAvailable = Canteen::query()
                                ->whereKey($record->canteen_id)
                                ->where('is_active', true)
                                ->exists();

                            $floorIsAvailable = Floor::query()
                                ->whereKey($record->floor_id)
                                ->where('is_active', true)
                                ->whereHas('building', fn (Builder $query): Builder => $query->where('is_active', true))
                                ->exists();

                            if (! $canteenIsAvailable || ! $floorIsAvailable) {
                                Notification::make()
                                    ->title(__('Gagal mengaktifkan meja'))
                                    ->body(__('Meja tidak dapat diaktifkan karena Kantin, Gedung, atau Lantai tidak aktif atau sudah dihapus.'))
                                    ->danger()
                                    ->send();

                                return;
                            }
                        }

                        $nextStatus = ! $record->is_active;
                        $record->update(['is_active' => $nextStatus]);

                        Notification::make()
                            ->title($nextStatus
                                ? __('Meja berhasil diaktifkan kembali.')
                                : __('Meja berhasil dinonaktifkan.'))
                            ->success()
                            ->send();
                    })
                    ->visible(fn (Table1 $record): bool => ! $record->trashed() && ($record->is_active || ! $isMasterMenu)),
                DeleteAction::make()
                    ->label(__('Hapus'))
                    ->iconButton()
                    ->icon(Heroicon::OutlinedTrash)
                    ->tooltip(__('Hapus meja'))
                    ->extraAttributes(['class' => 'btn btn-sm btn-danger users-action-button', 'title' => __('Hapus meja'), 'data-bs-toggle' => 'tooltip', 'data-bs-title' => __('Hapus meja')], merge: true)
                    ->successNotificationTitle(__('Meja berhasil dihapus dan dipindahkan ke pemulihan.'))
                    ->visible(fn (Table1 $record): bool => ! $isMasterMenu && ! $record->trashed() && ! $record->is_active),
                Action::make('inactiveBadge')
                    ->label(__('Nonaktif'))
                    ->badge()
                    ->color('gray')
                    ->disabled()
                    ->extraAttributes(['style' => 'pointer-events: none; cursor: default; opacity: 1;'])
                    ->visible(fn (Table1 $record): bool => $isMasterMenu && ! $record->trashed() && ! $record->is_active),
                RestoreAction::make()
                    ->label(__('Pulihkan'))
                    ->iconButton()
                    ->icon(Heroicon::OutlinedArrowUturnLeft)
                    ->tooltip(__('Pulihkan meja'))
                    ->extraAttributes(['class' => 'btn btn-sm btn-success users-action-button', 'title' => __('Pulihkan meja'), 'data-bs-toggle' => 'tooltip', 'data-bs-title' => __('Pulihkan meja')], merge: true)
                    ->successNotificationTitle(__('Meja berhasil dipulihkan dalam status nonaktif.'))
                    ->visible(fn (Table1 $record): bool => $record->trashed())
                    ->action(function (Table1 $record): void {
                        $record->is_active = false;
                        $record->restore();
                    }),
                ForceDeleteAction::make()
                    ->label(__('Hapus permanen'))
                    ->iconButton()
                    ->icon(Heroicon::OutlinedXMark)
                    ->tooltip(__('Hapus permanen'))
                    ->extraAttributes(['class' => 'btn btn-sm btn-danger users-action-button', 'title' => __('Hapus permanen'), 'data-bs-toggle' => 'tooltip', 'data-bs-title' => __('Hapus permanen')], merge: true)
                    ->visible(fn (Table1 $record): bool => $record->trashed() && ! Order::where('table_id', $record->id)->exists())
                    ->action(function (Table1 $record): void {
                        if (Order::where('table_id', $record->id)->exists()) {
                            Notification::make()
                                ->title(__('Gagal menghapus permanen'))
                                ->body(__('Meja tidak dapat dihapus permanen karena sudah memiliki riwayat pesanan.'))
                                ->danger()
                                ->send();

                            return;
                        }

                        $record->forceDelete();

                        Notification::make()
                            ->title(__('Meja berhasil dihapus permanen.'))
                            ->success()
                            ->send();
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'create' => CreateTable::route('/create'),
            'index' => ManageTables::route('/'),
            'relocation' => RelocateTable::route('/relocation'),
            'view' => ViewTable::route('/{record}'),
        ];
    }

    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()
            ->withoutGlobalScopes([
                SoftDeletingScope::class,
            ]);
    }
}
