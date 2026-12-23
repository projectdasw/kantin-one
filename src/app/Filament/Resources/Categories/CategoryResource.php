<?php

namespace App\Filament\Resources\Categories;

use App\Filament\Resources\Categories\Pages\CreateCategory;
use App\Filament\Resources\Categories\Pages\ManageCategories;
use App\Filament\Resources\Categories\Pages\ViewCategory;
use App\Models\Category;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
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

class CategoryResource extends Resource
{
    protected static ?string $model = Category::class;

    protected static bool $shouldRegisterNavigation = false;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTag;

    public static function getModelLabel(): string
    {
        return __('kategori');
    }

    public static function getPluralModelLabel(): string
    {
        return __('kategori');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('code')
                    ->label(__('Kode kategori'))
                    ->default(fn (): string => Category::generateCode())
                    ->required(fn (string $operation): bool => $operation === 'create')
                    ->maxLength(30)
                    ->unique(ignoreRecord: true)
                    ->disabled(fn (string $operation): bool => $operation === 'edit')
                    ->dehydrated(fn (string $operation): bool => $operation === 'create'),
                TextInput::make('name')
                    ->label(__('Nama kategori'))
                    ->required()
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
                Section::make(__('Informasi kategori'))
                    ->schema([
                        TextEntry::make('code')
                            ->label(__('Kode kategori')),
                        TextEntry::make('name')
                            ->label(__('Nama kategori')),
                        TextEntry::make('is_active')
                            ->label(__('Status'))
                            ->badge()
                            ->formatStateUsing(fn (?bool $state): string => $state ? __('Aktif') : __('Nonaktif'))
                            ->color(fn (?bool $state): string => $state ? 'success' : 'gray'),
                        TextEntry::make('products_count')
                            ->label(__('Jumlah menu'))
                            ->state(fn (Category $record): int => $record->products()->count())
                            ->badge()
                            ->color('info'),
                        TextEntry::make('description')
                            ->label(__('Deskripsi'))
                            ->placeholder('—')
                            ->columnSpanFull(),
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
                            ->visible(fn (Category $record): bool => $record->trashed()),
                    ])
                    ->columns(3)
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        $livewire = $table->getLivewire();
        $showingDeletedRecords = $livewire instanceof ManageCategories
            && $livewire->isShowingDeletedRecords();
        $showingInactiveRecords = $livewire instanceof ManageCategories
            && $livewire->isShowingInactiveRecords();
        $isMasterMenu = ! $showingDeletedRecords && ! $showingInactiveRecords;

        $filters = [];

        if ($isMasterMenu) {
            $filters[] = SelectFilter::make('is_active')
                ->label(__('Status'))
                ->options([1 => __('Aktif'), 0 => __('Nonaktif')]);
        }

        return $table
            ->recordUrl(null)
            ->recordAction(null)
            ->columns([
                TextColumn::make('code')
                    ->label(__('Kode'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('name')
                    ->label(__('Nama kategori'))
                    ->searchable()
                    ->sortable(),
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
            ])
            ->filters($filters)
            ->filtersLayout(FiltersLayout::AboveContent)
            ->filtersFormColumns(1)
            ->filtersFormWidth('lg')
            ->deferFilters(false)
            ->recordActions([
                Action::make('view')
                    ->label(__('Detail'))
                    ->iconButton()
                    ->icon(Heroicon::OutlinedEye)
                    ->tooltip(__('Lihat detail kategori'))
                    ->extraAttributes([
                        'class' => 'btn btn-sm btn-outline-primary users-action-button',
                        'title' => __('Lihat detail kategori'),
                        'data-bs-toggle' => 'tooltip',
                        'data-bs-title' => __('Lihat detail kategori'),
                    ], merge: true)
                    ->action(function (Category $record) {
                        session()->put('categories.selected_category_id', $record->getKey());

                        return redirect()->to(self::getUrl('view', panel: 'admin'));
                    }),
                EditAction::make()
                    ->label(__('Edit'))
                    ->iconButton()
                    ->icon(Heroicon::OutlinedPencilSquare)
                    ->tooltip(__('Edit kategori'))
                    ->extraAttributes([
                        'class' => 'btn btn-sm btn-warning users-action-button',
                        'title' => __('Edit kategori'),
                        'data-bs-toggle' => 'tooltip',
                        'data-bs-title' => __('Edit kategori'),
                    ], merge: true)
                    ->visible(fn (Category $record): bool => ! $record->trashed() && $record->is_active),
                Action::make('toggleStatus')
                    ->label(fn (Category $record): string => $record->is_active ? __('Nonaktifkan') : __('Aktifkan'))
                    ->iconButton()
                    ->tooltip(fn (Category $record): string => $record->is_active ? __('Nonaktifkan kategori') : __('Aktifkan kategori'))
                    ->extraAttributes(fn (Category $record): array => [
                        'class' => 'btn btn-sm '.($record->is_active ? 'btn-danger' : 'btn-success').' users-action-button',
                        'data-bs-toggle' => 'tooltip',
                        'data-bs-title' => $record->is_active ? __('Nonaktifkan kategori') : __('Aktifkan kategori'),
                        'title' => $record->is_active ? __('Nonaktifkan kategori') : __('Aktifkan kategori'),
                    ], merge: true)
                    ->icon(fn (Category $record): Heroicon => $record->is_active ? Heroicon::OutlinedNoSymbol : Heroicon::OutlinedCheckCircle)
                    ->color(fn (Category $record): string => $record->is_active ? 'danger' : 'success')
                    ->requiresConfirmation()
                    ->visible(fn (Category $record): bool => ! $record->trashed())
                    ->action(function (Category $record): void {
                        $nextStatus = ! $record->is_active;
                        $record->update(['is_active' => $nextStatus]);

                        Notification::make()
                            ->title($nextStatus
                                ? __('Kategori berhasil diaktifkan kembali.')
                                : __('Kategori berhasil dinonaktifkan.'))
                            ->success()
                            ->send();
                    }),
                DeleteAction::make()
                    ->label(__('Hapus'))
                    ->iconButton()
                    ->icon(Heroicon::OutlinedTrash)
                    ->tooltip(__('Hapus kategori'))
                    ->extraAttributes([
                        'class' => 'btn btn-sm btn-danger users-action-button',
                        'title' => __('Hapus kategori'),
                        'data-bs-toggle' => 'tooltip',
                        'data-bs-title' => __('Hapus kategori'),
                    ], merge: true)
                    ->visible(fn (Category $record): bool => ! $record->trashed() && ! $record->is_active),
                RestoreAction::make()
                    ->label(__('Pulihkan'))
                    ->iconButton()
                    ->icon(Heroicon::OutlinedArrowUturnLeft)
                    ->tooltip(__('Pulihkan kategori'))
                    ->extraAttributes([
                        'class' => 'btn btn-sm btn-success users-action-button',
                        'title' => __('Pulihkan kategori'),
                        'data-bs-toggle' => 'tooltip',
                        'data-bs-title' => __('Pulihkan kategori'),
                    ], merge: true)
                    ->visible(fn (Category $record): bool => $record->trashed())
                    ->action(function (Category $record): void {
                        $record->is_active = false;
                        $record->restore();

                        Notification::make()
                            ->title(__('Kategori berhasil dipulihkan (status nonaktif).'))
                            ->success()
                            ->send();
                    }),
                ForceDeleteAction::make()
                    ->label(__('Hapus permanen'))
                    ->iconButton()
                    ->icon(Heroicon::OutlinedXMark)
                    ->tooltip(__('Hapus permanen'))
                    ->extraAttributes([
                        'class' => 'btn btn-sm btn-danger users-action-button',
                        'title' => __('Hapus permanen'),
                        'data-bs-toggle' => 'tooltip',
                        'data-bs-title' => __('Hapus permanen'),
                    ], merge: true)
                    ->visible(fn (Category $record): bool => $record->trashed())
                    ->action(function (Category $record): void {
                        if ($record->hasRelatedRecords()) {
                            Notification::make()
                                ->title(__('Gagal menghapus permanen'))
                                ->body(__('Kategori masih digunakan oleh menu sehingga tidak dapat dihapus permanen.'))
                                ->danger()
                                ->send();

                            return;
                        }

                        $record->forceDelete();

                        Notification::make()
                            ->title(__('Kategori berhasil dihapus permanen.'))
                            ->success()
                            ->send();
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'create' => CreateCategory::route('/create'),
            'index' => ManageCategories::route('/'),
            'view' => ViewCategory::route('/detail'),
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
