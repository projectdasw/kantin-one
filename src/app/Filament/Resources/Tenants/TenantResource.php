<?php

namespace App\Filament\Resources\Tenants;

use App\Filament\Resources\Tenants\Pages\CreateTenant;
use App\Filament\Resources\Tenants\Pages\ManageTenants;
use App\Filament\Resources\Tenants\Pages\ViewTenant;
use App\Filament\Resources\Tenants\RelationManagers\OutletsRelationManager;
use App\Models\Canteen;
use App\Models\Tenant;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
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

class TenantResource extends Resource
{
    protected static ?string $model = Tenant::class;

    protected static bool $shouldRegisterNavigation = false;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBuildingStorefront;

    public static function getModelLabel(): string
    {
        return __('tenant');
    }

    public static function getPluralModelLabel(): string
    {
        return __('tenant');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('code')
                    ->label(__('Kode tenant'))
                    ->default(fn (): string => Tenant::generateCode())
                    ->required(fn (string $operation): bool => $operation === 'create')
                    ->maxLength(30)
                    ->unique(ignoreRecord: true)
                    ->disabled(fn (string $operation): bool => $operation === 'edit')
                    ->dehydrated(fn (string $operation): bool => $operation === 'create'),
                TextInput::make('name')
                    ->label(__('Nama tenant'))
                    ->required()
                    ->maxLength(255),
                TextInput::make('phone')
                    ->label(__('Telepon'))
                    ->tel()
                    ->maxLength(30),
                TextInput::make('email')
                    ->label(__('Email'))
                    ->email()
                    ->maxLength(255),
                TextInput::make('location')
                    ->label(__('Alamat pemilik'))
                    ->maxLength(255)
                    ->columnSpanFull(),
                Textarea::make('description')
                    ->label(__('Deskripsi'))
                    ->rows(3)
                    ->columnSpanFull(),
                Repeater::make('outlets')
                    ->label(__('Outlet'))
                    ->relationship()
                    ->schema([
                        TextInput::make('code')
                            ->label(__('Kode outlet'))
                            ->required()
                            ->maxLength(30)
                            ->distinct()
                            ->unique(ignoreRecord: true),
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
                            ->rows(2)
                            ->columnSpanFull(),
                        Toggle::make('is_active')
                            ->label(__('Aktif'))
                            ->default(true)
                            ->hiddenOn('create'),
                    ])
                    ->itemLabel(fn (array $state): ?string => filled($state['name'] ?? null)
                        ? trim(($state['code'] ?? '').' - '.$state['name'], ' -')
                        : ($state['code'] ?? null))
                    ->addActionLabel(__('Tambah outlet'))
                    ->defaultItems(0)
                    ->columns(2)
                    ->columnSpanFull()
                    ->collapsed(),
            ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(__('Informasi pemilik usaha'))
                    ->schema([
                        TextEntry::make('code')
                            ->label(__('Kode tenant')),
                        TextEntry::make('name')
                            ->label(__('Nama tenant')),
                        TextEntry::make('phone')
                            ->label(__('Telepon'))
                            ->placeholder('—'),
                        TextEntry::make('email')
                            ->label(__('Email'))
                            ->placeholder('—'),
                        TextEntry::make('location')
                            ->label(__('Alamat pemilik'))
                            ->placeholder('—')
                            ->columnSpanFull(),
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
                        TextEntry::make('head.name')
                            ->label(__('Kepala tenant'))
                            ->placeholder('—'),
                        TextEntry::make('outlets_count')
                            ->label(__('Jumlah outlet'))
                            ->state(fn (Tenant $record): int => $record->outlets()->count())
                            ->badge()
                            ->color('info'),
                        TextEntry::make('employees_count')
                            ->label(__('Jumlah pegawai'))
                            ->state(fn (Tenant $record): int => $record->employees()->count()),
                        TextEntry::make('users_count')
                            ->label(__('Total pengguna'))
                            ->state(fn (Tenant $record): int => $record->users()->count()),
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
                            ->visible(fn (Tenant $record): bool => $record->trashed()),
                    ])
                    ->columns(3)
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        $livewire = $table->getLivewire();
        $showingDeletedRecords = $livewire instanceof ManageTenants
            && $livewire->isShowingDeletedRecords();
        $showingInactiveRecords = $livewire instanceof ManageTenants
            && $livewire->isShowingInactiveRecords();
        $isMasterMenu = ! $showingDeletedRecords && ! $showingInactiveRecords;

        $filters = [];

        if ($isMasterMenu) {
            $filters[] = SelectFilter::make('is_active')
                ->label(__('Status'))
                ->options([1 => __('Aktif'), 0 => __('Nonaktif')]);
        }

        return $table
            ->columns([
                TextColumn::make('code')->label(__('Kode'))->searchable()->sortable(),
                TextColumn::make('name')->label(__('Nama tenant'))->searchable()->sortable(),
                TextColumn::make('phone')->label(__('Telepon'))->placeholder('—')->toggleable(),
                TextColumn::make('email')->label(__('Email'))->placeholder('—')->toggleable(),
                TextColumn::make('outlets_count')->label(__('Outlet'))->counts('outlets')->sortable(),
                TextColumn::make('users_count')->label(__('Pengguna'))->counts('users')->sortable()->toggleable(isToggledHiddenByDefault: true),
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
                    ->tooltip(__('Lihat detail tenant'))
                    ->extraAttributes(['class' => 'btn btn-sm btn-outline-primary users-action-button', 'title' => __('Lihat detail tenant'), 'data-bs-toggle' => 'tooltip', 'data-bs-title' => __('Lihat detail tenant')], merge: true)
                    ->visible(fn (Tenant $record): bool => ! $showingInactiveRecords && ! $showingDeletedRecords && ! $record->trashed() && $record->is_active)
                    ->action(function (Tenant $record) {
                        session()->put('tenants.selected_tenant_id', $record->id);

                        return redirect()->to(static::getUrl('view', panel: 'admin'));
                    }),
                EditAction::make()
                    ->label(__('Edit'))
                    ->iconButton()
                    ->icon(Heroicon::OutlinedPencilSquare)
                    ->tooltip(__('Edit tenant'))
                    ->extraAttributes(['class' => 'btn btn-sm btn-warning users-action-button', 'title' => __('Edit tenant'), 'data-bs-toggle' => 'tooltip', 'data-bs-title' => __('Edit tenant')], merge: true)
                    ->visible(fn (Tenant $record): bool => ! $record->trashed() && $record->is_active),
                Action::make('toggleStatus')
                    ->label(fn (Tenant $record): string => $record->is_active ? __('Nonaktifkan') : __('Aktifkan'))
                    ->iconButton()
                    ->tooltip(fn (Tenant $record): string => $record->is_active ? __('Nonaktifkan tenant') : __('Aktifkan tenant'))
                    ->extraAttributes(fn (Tenant $record): array => [
                        'class' => 'btn btn-sm '.($record->is_active ? 'btn-danger' : 'btn-success').' users-action-button',
                        'data-bs-toggle' => 'tooltip',
                        'data-bs-title' => $record->is_active ? __('Nonaktifkan tenant') : __('Aktifkan tenant'),
                        'title' => $record->is_active ? __('Nonaktifkan tenant') : __('Aktifkan tenant'),
                    ], merge: true)
                    ->icon(fn (Tenant $record): Heroicon => $record->is_active ? Heroicon::OutlinedNoSymbol : Heroicon::OutlinedCheckCircle)
                    ->color(fn (Tenant $record): string => $record->is_active ? 'danger' : 'success')
                    ->requiresConfirmation()
                    ->successNotificationTitle(fn (Tenant $record): string => $record->is_active
                        ? __('Tenant berhasil diaktifkan kembali.')
                        : __('Tenant berhasil dinonaktifkan.'))
                    ->action(function (Tenant $record): void {
                        $record->update(['is_active' => ! $record->is_active]);
                    })
                    ->visible(fn (Tenant $record): bool => ! $record->trashed() && ($record->is_active || ! $isMasterMenu)),
                DeleteAction::make()
                    ->label(__('Hapus'))
                    ->iconButton()
                    ->icon(Heroicon::OutlinedTrash)
                    ->tooltip(__('Hapus tenant'))
                    ->extraAttributes(['class' => 'btn btn-sm btn-danger users-action-button', 'title' => __('Hapus tenant'), 'data-bs-toggle' => 'tooltip', 'data-bs-title' => __('Hapus tenant')], merge: true)
                    ->visible(fn (Tenant $record): bool => ! $isMasterMenu
                        && ! $record->trashed()
                        && ! $record->is_active
                        && ! $record->hasRelatedRecords())
                    ->action(function (Tenant $record): void {
                        if ($record->hasRelatedRecords()) {
                            Notification::make()
                                ->title(__('Gagal menghapus tenant'))
                                ->body(__('Tenant masih memiliki pengguna atau outlet terkait.'))
                                ->danger()
                                ->send();

                            return;
                        }

                        $record->delete();

                        Notification::make()
                            ->title(__('Tenant berhasil dihapus dan dipindahkan ke pemulihan.'))
                            ->success()
                            ->send();
                    }),
                Action::make('inactiveBadge')
                    ->label(__('Nonaktif'))
                    ->badge()
                    ->color('gray')
                    ->disabled()
                    ->extraAttributes(['style' => 'pointer-events: none; cursor: default; opacity: 1;'])
                    ->visible(fn (Tenant $record): bool => $isMasterMenu && ! $record->trashed() && ! $record->is_active),
                RestoreAction::make()
                    ->label(__('Pulihkan'))
                    ->iconButton()
                    ->icon(Heroicon::OutlinedArrowUturnLeft)
                    ->tooltip(__('Pulihkan tenant'))
                    ->extraAttributes(['class' => 'btn btn-sm btn-success users-action-button', 'title' => __('Pulihkan tenant'), 'data-bs-toggle' => 'tooltip', 'data-bs-title' => __('Pulihkan tenant')], merge: true)
                    ->successNotificationTitle(__('Tenant berhasil dipulihkan dalam status nonaktif.'))
                    ->visible(fn (Tenant $record): bool => $record->trashed() && (auth()->user()?->isSuperAdmin() ?? false))
                    ->action(function (Tenant $record): void {
                        $record->is_active = false;
                        $record->restore();
                    }),
                ForceDeleteAction::make()
                    ->label(__('Hapus permanen'))
                    ->iconButton()
                    ->icon(Heroicon::OutlinedXMark)
                    ->tooltip(__('Hapus permanen'))
                    ->extraAttributes(['class' => 'btn btn-sm btn-danger users-action-button', 'title' => __('Hapus permanen'), 'data-bs-toggle' => 'tooltip', 'data-bs-title' => __('Hapus permanen')], merge: true)
                    ->visible(fn (Tenant $record): bool => $record->trashed()
                        && (auth()->user()?->isSuperAdmin() ?? false)
                        && ! $record->hasRelatedRecords())
                    ->action(function (Tenant $record): void {
                        if ($record->hasRelatedRecords()) {
                            Notification::make()
                                ->title(__('Gagal menghapus permanen'))
                                ->body(__('Tenant masih memiliki pengguna atau outlet terkait.'))
                                ->danger()
                                ->send();

                            return;
                        }

                        $record->forceDelete();

                        Notification::make()
                            ->title(__('Tenant berhasil dihapus permanen.'))
                            ->success()
                            ->send();
                    }),
            ]);
    }

    public static function getRelations(): array
    {
        return [
            OutletsRelationManager::class,
        ];
    }

    public static function getPages(): array
    {
        return [
            'create' => CreateTenant::route('/create'),
            'index' => ManageTenants::route('/'),
            'view' => ViewTenant::route('/detail'),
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
