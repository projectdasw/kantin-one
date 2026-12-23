<?php

namespace App\Filament\Resources\Showcases;

use App\Filament\Resources\Showcases\Pages\CreateShowcase;
use App\Filament\Resources\Showcases\Pages\ManageShowcases;
use App\Filament\Resources\Showcases\Pages\ViewShowcase;
use App\Models\Showcase;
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

class ShowcaseResource extends Resource
{
    protected static ?string $model = Showcase::class;

    protected static bool $shouldRegisterNavigation = false;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSquares2x2;

    public static function getModelLabel(): string
    {
        return __('etalase');
    }

    public static function getPluralModelLabel(): string
    {
        return __('etalase');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('code')
                    ->label(__('Kode etalase'))
                    ->default(fn (): string => Showcase::generateCode())
                    ->required(fn (string $operation): bool => $operation === 'create')
                    ->maxLength(30)
                    ->unique(ignoreRecord: true)
                    ->disabled(fn (string $operation): bool => $operation === 'edit')
                    ->dehydrated(fn (string $operation): bool => $operation === 'create'),
                TextInput::make('name')
                    ->label(__('Nama etalase'))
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
                Section::make(__('Informasi etalase'))
                    ->schema([
                        TextEntry::make('code')
                            ->label(__('Kode etalase')),
                        TextEntry::make('name')
                            ->label(__('Nama etalase')),
                        TextEntry::make('is_active')
                            ->label(__('Status'))
                            ->badge()
                            ->formatStateUsing(fn (?bool $state): string => $state ? __('Aktif') : __('Nonaktif'))
                            ->color(fn (?bool $state): string => $state ? 'success' : 'gray'),
                        TextEntry::make('products_count')
                            ->label(__('Jumlah menu'))
                            ->state(fn (Showcase $record): int => $record->products()->count())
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
                            ->visible(fn (Showcase $record): bool => $record->trashed()),
                    ])
                    ->columns(3)
                    ->columnSpanFull(),
            ]);
    }

    public static function table(Table $table): Table
    {
        $livewire = $table->getLivewire();
        $showingDeletedRecords = $livewire instanceof ManageShowcases
            && $livewire->isShowingDeletedRecords();
        $showingInactiveRecords = $livewire instanceof ManageShowcases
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
                    ->label(__('Nama etalase'))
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
                    ->tooltip(__('Lihat detail etalase'))
                    ->extraAttributes([
                        'class' => 'btn btn-sm btn-outline-primary users-action-button',
                        'title' => __('Lihat detail etalase'),
                        'data-bs-toggle' => 'tooltip',
                        'data-bs-title' => __('Lihat detail etalase'),
                    ], merge: true)
                    ->action(function (Showcase $record) {
                        session()->put('showcases.selected_showcase_id', $record->getKey());

                        return redirect()->to(self::getUrl('view', panel: 'admin'));
                    }),
                EditAction::make()
                    ->label(__('Edit'))
                    ->iconButton()
                    ->icon(Heroicon::OutlinedPencilSquare)
                    ->tooltip(__('Edit etalase'))
                    ->extraAttributes([
                        'class' => 'btn btn-sm btn-warning users-action-button',
                        'title' => __('Edit etalase'),
                        'data-bs-toggle' => 'tooltip',
                        'data-bs-title' => __('Edit etalase'),
                    ], merge: true)
                    ->visible(fn (Showcase $record): bool => ! $record->trashed() && $record->is_active),
                Action::make('toggleStatus')
                    ->label(fn (Showcase $record): string => $record->is_active ? __('Nonaktifkan') : __('Aktifkan'))
                    ->iconButton()
                    ->tooltip(fn (Showcase $record): string => $record->is_active ? __('Nonaktifkan etalase') : __('Aktifkan etalase'))
                    ->extraAttributes(fn (Showcase $record): array => [
                        'class' => 'btn btn-sm '.($record->is_active ? 'btn-danger' : 'btn-success').' users-action-button',
                        'data-bs-toggle' => 'tooltip',
                        'data-bs-title' => $record->is_active ? __('Nonaktifkan etalase') : __('Aktifkan etalase'),
                        'title' => $record->is_active ? __('Nonaktifkan etalase') : __('Aktifkan etalase'),
                    ], merge: true)
                    ->icon(fn (Showcase $record): Heroicon => $record->is_active ? Heroicon::OutlinedNoSymbol : Heroicon::OutlinedCheckCircle)
                    ->color(fn (Showcase $record): string => $record->is_active ? 'danger' : 'success')
                    ->requiresConfirmation()
                    ->visible(fn (Showcase $record): bool => ! $record->trashed())
                    ->action(function (Showcase $record): void {
                        $nextStatus = ! $record->is_active;
                        $record->update(['is_active' => $nextStatus]);

                        Notification::make()
                            ->title($nextStatus
                                ? __('Etalase berhasil diaktifkan kembali.')
                                : __('Etalase berhasil dinonaktifkan.'))
                            ->success()
                            ->send();
                    }),
                DeleteAction::make()
                    ->label(__('Hapus'))
                    ->iconButton()
                    ->icon(Heroicon::OutlinedTrash)
                    ->tooltip(__('Hapus etalase'))
                    ->extraAttributes([
                        'class' => 'btn btn-sm btn-danger users-action-button',
                        'title' => __('Hapus etalase'),
                        'data-bs-toggle' => 'tooltip',
                        'data-bs-title' => __('Hapus etalase'),
                    ], merge: true)
                    ->visible(fn (Showcase $record): bool => ! $record->trashed() && ! $record->is_active),
                RestoreAction::make()
                    ->label(__('Pulihkan'))
                    ->iconButton()
                    ->icon(Heroicon::OutlinedArrowUturnLeft)
                    ->tooltip(__('Pulihkan etalase'))
                    ->extraAttributes([
                        'class' => 'btn btn-sm btn-success users-action-button',
                        'title' => __('Pulihkan etalase'),
                        'data-bs-toggle' => 'tooltip',
                        'data-bs-title' => __('Pulihkan etalase'),
                    ], merge: true)
                    ->visible(fn (Showcase $record): bool => $record->trashed())
                    ->action(function (Showcase $record): void {
                        $record->is_active = false;
                        $record->restore();

                        Notification::make()
                            ->title(__('Etalase berhasil dipulihkan (status nonaktif).'))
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
                    ->visible(fn (Showcase $record): bool => $record->trashed())
                    ->action(function (Showcase $record): void {
                        if ($record->hasRelatedRecords()) {
                            Notification::make()
                                ->title(__('Gagal menghapus permanen'))
                                ->body(__('Etalase masih digunakan oleh menu sehingga tidak dapat dihapus permanen.'))
                                ->danger()
                                ->send();

                            return;
                        }

                        $record->forceDelete();

                        Notification::make()
                            ->title(__('Etalase berhasil dihapus permanen.'))
                            ->success()
                            ->send();
                    }),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'create' => CreateShowcase::route('/create'),
            'index' => ManageShowcases::route('/'),
            'view' => ViewShowcase::route('/detail'),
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
