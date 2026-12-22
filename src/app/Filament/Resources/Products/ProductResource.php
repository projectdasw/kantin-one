<?php

namespace App\Filament\Resources\Products;

use App\Filament\Resources\Products\Pages\CreateProduct;
use App\Filament\Resources\Products\Pages\ManageProducts;
use App\Filament\Resources\Products\Pages\ViewProduct;
use App\Models\Category;
use App\Models\Outlet;
use App\Models\Product;
use App\Models\Showcase;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Illuminate\Support\Facades\Storage;

class ProductResource extends Resource
{
    protected static ?string $model = Product::class;

    protected static bool $shouldRegisterNavigation = false;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCube;

    public static function getModelLabel(): string
    {
        return __('menu');
    }

    public static function getPluralModelLabel(): string
    {
        return __('menu');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('code')
                    ->label(__('Kode menu'))
                    ->default(fn (): string => Product::generateCode())
                    ->required(fn (string $operation): bool => $operation === 'create')
                    ->maxLength(30)
                    ->unique(ignoreRecord: true)
                    ->disabled(fn (string $operation): bool => $operation === 'edit')
                    ->dehydrated(fn (string $operation): bool => $operation === 'create'),
                Select::make('outlet_id')
                    ->label(__('Outlet'))
                    ->options(function (?Product $record): array {
                        $outlets = Outlet::query()
                            ->where('is_active', true)
                            ->orderBy('name')
                            ->pluck('name', 'id')
                            ->all();

                        if ($record?->outlet_id && ! array_key_exists($record->outlet_id, $outlets)) {
                            $currentOutlet = Outlet::withTrashed()->find($record->outlet_id);

                            if ($currentOutlet) {
                                $label = $currentOutlet->name;
                                if ($currentOutlet->trashed()) {
                                    $label .= ' ('.__('terhapus').')';
                                } elseif (! $currentOutlet->is_active) {
                                    $label .= ' ('.__('nonaktif').')';
                                }

                                $outlets = [$currentOutlet->id => $label] + $outlets;
                            }
                        }

                        return $outlets;
                    })
                    ->searchable()
                    ->preload()
                    ->required(),
                Select::make('category_id')
                    ->label(__('Kategori'))
                    ->options(function (?Product $record): array {
                        $categories = Category::query()
                            ->where('is_active', true)
                            ->orderBy('name')
                            ->pluck('name', 'id')
                            ->all();

                        if ($record?->category_id && ! array_key_exists($record->category_id, $categories)) {
                            $currentCategory = Category::withTrashed()->find($record->category_id);

                            if ($currentCategory) {
                                $label = $currentCategory->name;
                                if ($currentCategory->trashed()) {
                                    $label .= ' ('.__('terhapus').')';
                                } elseif (! $currentCategory->is_active) {
                                    $label .= ' ('.__('nonaktif').')';
                                }

                                $categories = [$currentCategory->id => $label] + $categories;
                            }
                        }

                        return $categories;
                    })
                    ->searchable()
                    ->preload()
                    ->nullable(),
                Select::make('showcase_id')
                    ->label(__('Etalase'))
                    ->options(function (?Product $record): array {
                        $showcases = Showcase::query()
                            ->where('is_active', true)
                            ->orderBy('name')
                            ->pluck('name', 'id')
                            ->all();

                        if ($record?->showcase_id && ! array_key_exists($record->showcase_id, $showcases)) {
                            $currentShowcase = Showcase::withTrashed()->find($record->showcase_id);

                            if ($currentShowcase) {
                                $label = $currentShowcase->name;
                                if ($currentShowcase->trashed()) {
                                    $label .= ' ('.__('terhapus').')';
                                } elseif (! $currentShowcase->is_active) {
                                    $label .= ' ('.__('nonaktif').')';
                                }

                                $showcases = [$currentShowcase->id => $label] + $showcases;
                            }
                        }

                        return $showcases;
                    })
                    ->searchable()
                    ->preload()
                    ->nullable(),
                TextInput::make('name')
                    ->label(__('Nama menu'))
                    ->required()
                    ->maxLength(255),
                TextInput::make('price')
                    ->label(__('Harga'))
                    ->numeric()
                    ->prefix('Rp')
                    ->minValue(0.01)
                    ->required(),
                Textarea::make('description')
                    ->label(__('Deskripsi'))
                    ->rows(3)
                    ->columnSpanFull(),
                FileUpload::make('image')
                    ->label(__('Foto menu'))
                    ->image()
                    ->disk('public')
                    ->directory('products')
                    ->visibility('public')
                    ->maxSize(2048)
                    ->columnSpanFull(),
            ]);
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(__('Informasi menu'))
                    ->schema([
                        ImageEntry::make('image')
                            ->label(__('Foto menu'))
                            ->disk('public')
                            ->visible(fn (Product $record): bool => filled($record->image))
                            ->columnSpanFull(),
                        TextEntry::make('code')
                            ->label(__('Kode menu')),
                        TextEntry::make('name')
                            ->label(__('Nama menu')),
                        TextEntry::make('price')
                            ->label(__('Harga'))
                            ->money('IDR'),
                        TextEntry::make('is_active')
                            ->label(__('Status'))
                            ->badge()
                            ->formatStateUsing(fn (?bool $state): string => $state ? __('Aktif') : __('Nonaktif'))
                            ->color(fn (?bool $state): string => $state ? 'success' : 'gray'),
                        TextEntry::make('category_name')
                            ->label(__('Kategori'))
                            ->state(function (Product $record): string {
                                $category = $record->category;
                                $label = $category?->name ?? '—';

                                if ($category?->trashed()) {
                                    $label .= ' ('.__('terhapus').')';
                                } elseif ($category && ! $category->is_active) {
                                    $label .= ' ('.__('nonaktif').')';
                                }

                                return $label;
                            }),
                        TextEntry::make('showcase_name')
                            ->label(__('Etalase'))
                            ->state(function (Product $record): string {
                                $showcase = $record->showcase;
                                $label = $showcase?->name ?? '—';

                                if ($showcase?->trashed()) {
                                    $label .= ' ('.__('terhapus').')';
                                } elseif ($showcase && ! $showcase->is_active) {
                                    $label .= ' ('.__('nonaktif').')';
                                }

                                return $label;
                            }),
                        TextEntry::make('description')
                            ->label(__('Deskripsi'))
                            ->placeholder('—')
                            ->columnSpanFull(),
                    ])
                    ->columns(2)
                    ->columnSpanFull(),
                Section::make(__('Relasi operasional'))
                    ->schema([
                        TextEntry::make('outlet_name')
                            ->label(__('Outlet'))
                            ->state(function (Product $record): string {
                                $outlet = $record->outlet;
                                $label = $outlet?->name ?? '—';

                                if ($outlet?->trashed()) {
                                    $label .= ' ('.__('terhapus').')';
                                } elseif ($outlet && ! $outlet->is_active) {
                                    $label .= ' ('.__('nonaktif').')';
                                }

                                return $label;
                            }),
                        TextEntry::make('tenant_name')
                            ->label(__('Tenant (Pemilik Usaha)'))
                            ->state(fn (Product $record): string => $record->outlet?->tenant?->name ?? '—'),
                        TextEntry::make('canteen_name')
                            ->label(__('Kantin'))
                            ->state(fn (Product $record): string => $record->outlet?->canteen?->name ?? '—'),
                        TextEntry::make('order_items_count')
                            ->label(__('Total terjual (item pesanan)'))
                            ->state(fn (Product $record): int => $record->orderItems()->count())
                            ->badge()
                            ->color('info'),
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
                            ->visible(fn (Product $record): bool => $record->trashed()),
                    ])
                    ->columns(3)
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        $livewire = $table->getLivewire();
        $showingDeletedRecords = $livewire instanceof ManageProducts
            && $livewire->isShowingDeletedRecords();
        $showingInactiveRecords = $livewire instanceof ManageProducts
            && $livewire->isShowingInactiveRecords();
        $isMasterMenu = ! $showingDeletedRecords && ! $showingInactiveRecords;

        $filters = [
            SelectFilter::make('outlet_id')
                ->label(__('Outlet'))
                ->relationship('outlet', 'name')
                ->searchable(),
            SelectFilter::make('category_id')
                ->label(__('Kategori'))
                ->relationship('category', 'name')
                ->searchable(),
            SelectFilter::make('showcase_id')
                ->label(__('Etalase'))
                ->relationship('showcase', 'name')
                ->searchable(),
        ];

        if ($isMasterMenu) {
            $filters[] = SelectFilter::make('is_active')
                ->label(__('Status'))
                ->options([1 => __('Aktif'), 0 => __('Nonaktif')]);
        }

        return $table
            ->recordUrl(null)
            ->recordAction(null)
            ->columns([
                ImageColumn::make('image')
                    ->label(__('Foto'))
                    ->disk('public')
                    ->square()
                    ->toggleable(),
                TextColumn::make('code')
                    ->label(__('Kode'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('name')
                    ->label(__('Nama menu'))
                    ->searchable()
                    ->sortable(),
                TextColumn::make('outlet.name')
                    ->label(__('Outlet'))
                    ->placeholder('—')
                    ->description(function (Product $record): ?string {
                        if (! $record->outlet) {
                            return null;
                        }

                        if ($record->outlet->trashed()) {
                            return __('Tidak dapat digunakan (terhapus)');
                        }

                        if (! $record->outlet->is_active) {
                            return __('Nonaktif');
                        }

                        return null;
                    })
                    ->searchable()
                    ->sortable(),
                TextColumn::make('category.name')
                    ->label(__('Kategori'))
                    ->placeholder('—')
                    ->toggleable()
                    ->searchable()
                    ->sortable(),
                TextColumn::make('showcase.name')
                    ->label(__('Etalase'))
                    ->placeholder('—')
                    ->toggleable()
                    ->searchable()
                    ->sortable(),
                TextColumn::make('price')
                    ->label(__('Harga'))
                    ->money('IDR')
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
            ->filtersFormColumns(4)
            ->filtersFormWidth('lg')
            ->deferFilters(false)
            ->recordActions([
                Action::make('view')
                    ->label(__('Detail'))
                    ->iconButton()
                    ->icon(Heroicon::OutlinedEye)
                    ->tooltip(__('Lihat detail menu'))
                    ->extraAttributes([
                        'class' => 'btn btn-sm btn-outline-primary users-action-button',
                        'title' => __('Lihat detail menu'),
                        'data-bs-toggle' => 'tooltip',
                        'data-bs-title' => __('Lihat detail menu'),
                    ], merge: true)
                    ->action(function (Product $record) {
                        session()->put('products.selected_product_id', $record->getKey());

                        return redirect()->to(self::getUrl('view', panel: 'admin'));
                    }),
                EditAction::make()
                    ->label(__('Edit'))
                    ->iconButton()
                    ->icon(Heroicon::OutlinedPencilSquare)
                    ->tooltip(__('Edit menu'))
                    ->extraAttributes([
                        'class' => 'btn btn-sm btn-warning users-action-button',
                        'title' => __('Edit menu'),
                        'data-bs-toggle' => 'tooltip',
                        'data-bs-title' => __('Edit menu'),
                    ], merge: true)
                    ->visible(fn (Product $record): bool => ! $record->trashed() && $record->is_active),
                Action::make('toggleStatus')
                    ->label(fn (Product $record): string => $record->is_active ? __('Nonaktifkan') : __('Aktifkan'))
                    ->iconButton()
                    ->tooltip(fn (Product $record): string => $record->is_active ? __('Nonaktifkan menu') : __('Aktifkan menu'))
                    ->extraAttributes(fn (Product $record): array => [
                        'class' => 'btn btn-sm '.($record->is_active ? 'btn-danger' : 'btn-success').' users-action-button',
                        'data-bs-toggle' => 'tooltip',
                        'data-bs-title' => $record->is_active ? __('Nonaktifkan menu') : __('Aktifkan menu'),
                        'title' => $record->is_active ? __('Nonaktifkan menu') : __('Aktifkan menu'),
                    ], merge: true)
                    ->icon(fn (Product $record): Heroicon => $record->is_active ? Heroicon::OutlinedNoSymbol : Heroicon::OutlinedCheckCircle)
                    ->color(fn (Product $record): string => $record->is_active ? 'danger' : 'success')
                    ->requiresConfirmation()
                    ->visible(fn (Product $record): bool => ! $record->trashed())
                    ->action(function (Product $record): void {
                        $nextStatus = ! $record->is_active;

                        if ($nextStatus && (! $record->outlet || $record->outlet->trashed() || ! $record->outlet->is_active)) {
                            Notification::make()
                                ->title(__('Gagal mengaktifkan menu'))
                                ->body(__('Outlet induk sedang nonaktif atau sudah dihapus.'))
                                ->danger()
                                ->send();

                            return;
                        }

                        $record->update(['is_active' => $nextStatus]);

                        Notification::make()
                            ->title($nextStatus
                                ? __('Menu berhasil diaktifkan kembali.')
                                : __('Menu berhasil dinonaktifkan.'))
                            ->success()
                            ->send();
                    }),
                DeleteAction::make()
                    ->label(__('Hapus'))
                    ->iconButton()
                    ->icon(Heroicon::OutlinedTrash)
                    ->tooltip(__('Hapus menu'))
                    ->extraAttributes([
                        'class' => 'btn btn-sm btn-danger users-action-button',
                        'title' => __('Hapus menu'),
                        'data-bs-toggle' => 'tooltip',
                        'data-bs-title' => __('Hapus menu'),
                    ], merge: true)
                    ->visible(fn (Product $record): bool => ! $record->trashed() && ! $record->is_active),
                RestoreAction::make()
                    ->label(__('Pulihkan'))
                    ->iconButton()
                    ->icon(Heroicon::OutlinedArrowUturnLeft)
                    ->tooltip(__('Pulihkan menu'))
                    ->extraAttributes([
                        'class' => 'btn btn-sm btn-success users-action-button',
                        'title' => __('Pulihkan menu'),
                        'data-bs-toggle' => 'tooltip',
                        'data-bs-title' => __('Pulihkan menu'),
                    ], merge: true)
                    ->visible(fn (Product $record): bool => $record->trashed())
                    ->action(function (Product $record): void {
                        if (! $record->outlet || $record->outlet->trashed() || ! $record->outlet->is_active) {
                            Notification::make()
                                ->title(__('Gagal memulihkan menu'))
                                ->body(__('Outlet induk sedang nonaktif atau sudah dihapus.'))
                                ->danger()
                                ->send();

                            return;
                        }

                        $record->is_active = false;
                        $record->restore();

                        Notification::make()
                            ->title(__('Menu berhasil dipulihkan (status nonaktif).'))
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
                    ->visible(fn (Product $record): bool => $record->trashed())
                    ->action(function (Product $record): void {
                        if ($record->hasRelatedRecords()) {
                            Notification::make()
                                ->title(__('Gagal menghapus permanen'))
                                ->body(__('Menu sudah memiliki riwayat pesanan sehingga tidak dapat dihapus permanen.'))
                                ->danger()
                                ->send();

                            return;
                        }

                        $image = $record->image;
                        $record->forceDelete();

                        if ($image) {
                            Storage::disk('public')->delete($image);
                        }

                        Notification::make()
                            ->title(__('Menu berhasil dihapus permanen.'))
                            ->success()
                            ->send();
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'create' => CreateProduct::route('/create'),
            'index' => ManageProducts::route('/'),
            'view' => ViewProduct::route('/detail'),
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
