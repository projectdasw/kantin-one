<?php

namespace App\Filament\Resources\Outlets;

use App\Filament\Resources\Outlets\Pages\CreateOutlet;
use App\Filament\Resources\Outlets\Pages\ManageOutlets;
use App\Filament\Resources\Outlets\Pages\ViewOutlet;
use App\Models\Canteen;
use App\Models\Outlet;
use App\Models\Tenant;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;

class OutletResource extends Resource
{
    protected static ?string $model = Outlet::class;

    protected static bool $shouldRegisterNavigation = false;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMapPin;

    public static function getModelLabel(): string
    {
        return __('outlet');
    }

    public static function getPluralModelLabel(): string
    {
        return __('outlet');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('code')
                    ->label(__('Kode outlet'))
                    ->default(fn (): string => Outlet::generateCode())
                    ->required(fn (string $operation): bool => $operation === 'create')
                    ->maxLength(30)
                    ->unique(ignoreRecord: true)
                    ->disabled(fn (string $operation): bool => $operation === 'edit')
                    ->dehydrated(fn (string $operation): bool => $operation === 'create'),
                TextInput::make('name')
                    ->label(__('Nama outlet'))
                    ->required()
                    ->maxLength(255),
                Select::make('tenant_id')
                    ->label(__('Tenant (Pemilik Usaha)'))
                    ->options(function (?Outlet $record): array {
                        $tenants = Tenant::query()
                            ->where('is_active', true)
                            ->orderBy('name')
                            ->pluck('name', 'id')
                            ->all();

                        if ($record?->tenant_id && ! array_key_exists($record->tenant_id, $tenants)) {
                            $currentTenant = Tenant::withTrashed()->find($record->tenant_id);

                            if ($currentTenant) {
                                $label = $currentTenant->name;
                                if ($currentTenant->trashed()) {
                                    $label .= ' ('.__('terhapus').')';
                                } elseif (! $currentTenant->is_active) {
                                    $label .= ' ('.__('nonaktif').')';
                                }

                                $tenants = [$currentTenant->id => $label] + $tenants;
                            }
                        }

                        return $tenants;
                    })
                    ->searchable()
                    ->required(),
                Select::make('canteen_id')
                    ->label(__('Kantin'))
                    ->options(function (?Outlet $record): array {
                        $canteens = Canteen::query()
                            ->where('is_active', true)
                            ->orderBy('name')
                            ->pluck('name', 'id')
                            ->all();

                        if ($record?->canteen_id && ! array_key_exists($record->canteen_id, $canteens)) {
                            $currentCanteen = Canteen::withTrashed()->find($record->canteen_id);

                            if ($currentCanteen) {
                                $label = $currentCanteen->name;
                                if ($currentCanteen->trashed()) {
                                    $label .= ' ('.__('terhapus').')';
                                } elseif (! $currentCanteen->is_active) {
                                    $label .= ' ('.__('nonaktif').')';
                                }

                                $canteens = [$currentCanteen->id => $label] + $canteens;
                            }
                        }

                        return $canteens;
                    })
                    ->searchable()
                    ->nullable(),
                TextInput::make('location')
                    ->label(__('Detail Lokasi / Nomor Stand'))
                    ->maxLength(255)
                    ->columnSpanFull(),
                TextInput::make('phone')
                    ->label(__('Telepon'))
                    ->tel()
                    ->maxLength(30),
                TextInput::make('email')
                    ->label(__('Email'))
                    ->email()
                    ->maxLength(255),
                Textarea::make('description')
                    ->label(__('Deskripsi'))
                    ->rows(3)
                    ->columnSpanFull(),
            ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(__('Informasi outlet'))
                    ->schema([
                        TextEntry::make('code')
                            ->label(__('Kode outlet')),
                        TextEntry::make('name')
                            ->label(__('Nama outlet')),
                        TextEntry::make('location')
                            ->label(__('Detail lokasi / nomor stand'))
                            ->placeholder('—')
                            ->columnSpanFull(),
                        TextEntry::make('phone')
                            ->label(__('Telepon'))
                            ->placeholder('—'),
                        TextEntry::make('email')
                            ->label(__('Email'))
                            ->placeholder('—'),
                        TextEntry::make('is_active')
                            ->label(__('Status'))
                            ->badge()
                            ->formatStateUsing(fn (?bool $state): string => $state ? __('Aktif') : __('Nonaktif'))
                            ->color(fn (?bool $state): string => $state ? 'success' : 'gray'),
                        TextEntry::make('description')
                            ->label(__('Deskripsi'))
                            ->placeholder('—')
                            ->columnSpanFull(),
                    ])
                    ->columns(2)
                    ->columnSpanFull(),
                Section::make(__('Relasi operasional'))
                    ->schema([
                        TextEntry::make('tenant_name')
                            ->label(__('Tenant (Pemilik Usaha)'))
                            ->state(function (Outlet $record): string {
                                $tenant = $record->tenant;
                                $label = $tenant?->name ?? '—';

                                if ($tenant?->trashed()) {
                                    $label .= ' ('.__('terhapus').')';
                                } elseif ($tenant && ! $tenant->is_active) {
                                    $label .= ' ('.__('nonaktif').')';
                                }

                                return $label;
                            }),
                        TextEntry::make('canteen_name')
                            ->label(__('Kantin'))
                            ->state(function (Outlet $record): string {
                                $canteen = $record->canteen;
                                $label = $canteen?->name ?? '—';

                                if ($canteen?->trashed()) {
                                    $label .= ' ('.__('terhapus').')';
                                } elseif ($canteen && ! $canteen->is_active) {
                                    $label .= ' ('.__('nonaktif').')';
                                }

                                return $label;
                            }),
                        TextEntry::make('products_count')
                            ->label(__('Jumlah menu'))
                            ->state(fn (Outlet $record): int => $record->products()->count())
                            ->badge()
                            ->color('info'),
                        TextEntry::make('employees_count')
                            ->label(__('Jumlah pegawai'))
                            ->state(fn (Outlet $record): int => $record->employees()->count()),
                        TextEntry::make('users_count')
                            ->label(__('Total pengguna'))
                            ->state(fn (Outlet $record): int => $record->users()->count()),
                        TextEntry::make('tenant_orders_count')
                            ->label(__('Total pesanan'))
                            ->state(fn (Outlet $record): int => $record->tenantOrders()->count()),
                    ])
                    ->columns(2)
                    ->columnSpanFull(),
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
                            ->placeholder('—')
                            ->visible(fn (Outlet $record): bool => $record->trashed()),
                    ])
                    ->columns(3)
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        $livewire = $table->getLivewire();
        $showingDeletedRecords = $livewire instanceof ManageOutlets
            && $livewire->isShowingDeletedRecords();
        $showingInactiveRecords = $livewire instanceof ManageOutlets
            && $livewire->isShowingInactiveRecords();
        $isMasterMenu = ! $showingDeletedRecords && ! $showingInactiveRecords;

        $filters = [
            SelectFilter::make('tenant_id')
                ->label(__('Tenant'))
                ->relationship('tenant', 'name')
                ->searchable(),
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
                TextColumn::make('code')->label(__('Kode'))->searchable()->sortable(),
                TextColumn::make('name')->label(__('Nama outlet'))->searchable()->sortable(),
                TextColumn::make('tenant.name')
                    ->label(__('Tenant'))
                    ->placeholder('—')
                    ->description(function (Outlet $record): ?string {
                        if (! $record->tenant) {
                            return null;
                        }

                        if ($record->tenant->trashed()) {
                            return __('Tidak dapat digunakan (terhapus)');
                        }

                        if (! $record->tenant->is_active) {
                            return __('Nonaktif');
                        }

                        return null;
                    })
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
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('location')->label(__('Detail Lokasi'))->placeholder('—')->toggleable(),
                TextColumn::make('products_count')->label(__('Menu'))->counts('products')->sortable(),
                IconColumn::make('is_active')->label(__('Aktif'))->boolean(),
                TextColumn::make('created_at')->label(__('Dibuat'))->dateTime('d M Y')->sortable(),
                TextColumn::make('deleted_at')->label(__('Dihapus'))->dateTime('d M Y H:i')->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters($filters)
            ->filtersLayout(FiltersLayout::AboveContent)
            ->filtersFormColumns(3)
            ->filtersFormWidth('lg')
            ->deferFilters(false)
            ->recordUrl(null)
            ->recordAction(null)
            ->recordActions([
                Action::make('view')
                    ->label(__('Detail'))
                    ->iconButton()
                    ->icon(Heroicon::OutlinedEye)
                    ->tooltip(__('Lihat detail outlet'))
                    ->extraAttributes(['class' => 'btn btn-sm btn-outline-primary users-action-button', 'title' => __('Lihat detail outlet'), 'data-bs-toggle' => 'tooltip', 'data-bs-title' => __('Lihat detail outlet')], merge: true)
                    ->visible(fn (Outlet $record): bool => ! $showingInactiveRecords && ! $showingDeletedRecords && ! $record->trashed() && $record->is_active)
                    ->action(function (Outlet $record) {
                        session()->put('outlets.selected_outlet_id', $record->id);

                        return redirect()->to(static::getUrl('view', panel: 'admin'));
                    }),
                EditAction::make()
                    ->label(__('Edit'))
                    ->iconButton()
                    ->icon(Heroicon::OutlinedPencilSquare)
                    ->tooltip(__('Edit outlet'))
                    ->extraAttributes(['class' => 'btn btn-sm btn-warning users-action-button', 'title' => __('Edit outlet'), 'data-bs-toggle' => 'tooltip', 'data-bs-title' => __('Edit outlet')], merge: true)
                    ->visible(fn (Outlet $record): bool => ! $record->trashed() && $record->is_active),
                Action::make('toggleStatus')
                    ->label(fn (Outlet $record): string => $record->is_active ? __('Nonaktifkan') : __('Aktifkan'))
                    ->iconButton()
                    ->tooltip(fn (Outlet $record): string => $record->is_active ? __('Nonaktifkan outlet') : __('Aktifkan outlet'))
                    ->extraAttributes(fn (Outlet $record): array => [
                        'class' => 'btn btn-sm '.($record->is_active ? 'btn-danger' : 'btn-success').' users-action-button',
                        'data-bs-toggle' => 'tooltip',
                        'data-bs-title' => $record->is_active ? __('Nonaktifkan outlet') : __('Aktifkan outlet'),
                        'title' => $record->is_active ? __('Nonaktifkan outlet') : __('Aktifkan outlet'),
                    ], merge: true)
                    ->icon(fn (Outlet $record): Heroicon => $record->is_active ? Heroicon::OutlinedNoSymbol : Heroicon::OutlinedCheckCircle)
                    ->color(fn (Outlet $record): string => $record->is_active ? 'danger' : 'success')
                    ->requiresConfirmation()
                    ->successNotificationTitle(fn (Outlet $record): string => $record->is_active
                        ? __('Outlet berhasil diaktifkan kembali.')
                        : __('Outlet berhasil dinonaktifkan.'))
                    ->action(function (Outlet $record): void {
                        $record->update(['is_active' => ! $record->is_active]);
                    })
                    ->visible(fn (Outlet $record): bool => ! $record->trashed() && ($record->is_active || ! $isMasterMenu)),
                DeleteAction::make()
                    ->label(__('Hapus'))
                    ->iconButton()
                    ->icon(Heroicon::OutlinedTrash)
                    ->tooltip(__('Hapus outlet'))
                    ->extraAttributes(['class' => 'btn btn-sm btn-danger users-action-button', 'title' => __('Hapus outlet'), 'data-bs-toggle' => 'tooltip', 'data-bs-title' => __('Hapus outlet')], merge: true)
                    ->visible(fn (Outlet $record): bool => ! $isMasterMenu
                        && ! $record->trashed()
                        && ! $record->is_active
                        && ! $record->hasRelatedRecords())
                    ->action(function (Outlet $record): void {
                        if ($record->hasRelatedRecords()) {
                            Notification::make()
                                ->title(__('Gagal menghapus outlet'))
                                ->body(__('Outlet masih memiliki pegawai, produk, atau riwayat pesanan terkait.'))
                                ->danger()
                                ->send();

                            return;
                        }

                        $record->delete();

                        Notification::make()
                            ->title(__('Outlet berhasil dihapus dan dipindahkan ke pemulihan.'))
                            ->success()
                            ->send();
                    }),
                Action::make('inactiveBadge')
                    ->label(__('Nonaktif'))
                    ->badge()
                    ->color('gray')
                    ->disabled()
                    ->extraAttributes(['style' => 'pointer-events: none; cursor: default; opacity: 1;'])
                    ->visible(fn (Outlet $record): bool => $isMasterMenu && ! $record->trashed() && ! $record->is_active),
                RestoreAction::make()
                    ->label(__('Pulihkan'))
                    ->iconButton()
                    ->icon(Heroicon::OutlinedArrowUturnLeft)
                    ->tooltip(__('Pulihkan outlet'))
                    ->extraAttributes(['class' => 'btn btn-sm btn-success users-action-button', 'title' => __('Pulihkan outlet'), 'data-bs-toggle' => 'tooltip', 'data-bs-title' => __('Pulihkan outlet')], merge: true)
                    ->successNotificationTitle(__('Outlet berhasil dipulihkan dalam status nonaktif.'))
                    ->visible(fn (Outlet $record): bool => $record->trashed() && (auth()->user()?->isSuperAdmin() ?? false))
                    ->action(function (Outlet $record): void {
                        $record->is_active = false;
                        $record->restore();
                    }),
                ForceDeleteAction::make()
                    ->label(__('Hapus permanen'))
                    ->iconButton()
                    ->icon(Heroicon::OutlinedXMark)
                    ->tooltip(__('Hapus permanen'))
                    ->extraAttributes(['class' => 'btn btn-sm btn-danger users-action-button', 'title' => __('Hapus permanen'), 'data-bs-toggle' => 'tooltip', 'data-bs-title' => __('Hapus permanen')], merge: true)
                    ->visible(fn (Outlet $record): bool => $record->trashed()
                        && (auth()->user()?->isSuperAdmin() ?? false)
                        && ! $record->hasRelatedRecords())
                    ->action(function (Outlet $record): void {
                        if ($record->hasRelatedRecords()) {
                            Notification::make()
                                ->title(__('Gagal menghapus permanen'))
                                ->body(__('Outlet masih memiliki pegawai, produk, atau riwayat pesanan terkait.'))
                                ->danger()
                                ->send();

                            return;
                        }

                        $record->forceDelete();

                        Notification::make()
                            ->title(__('Outlet berhasil dihapus permanen.'))
                            ->success()
                            ->send();
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'create' => CreateOutlet::route('/create'),
            'index' => ManageOutlets::route('/'),
            'view' => ViewOutlet::route('/detail'),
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
