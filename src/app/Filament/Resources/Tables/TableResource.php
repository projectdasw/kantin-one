<?php

namespace App\Filament\Resources\Tables;

use App\Filament\Resources\Tables\Pages\CreateTable;
use App\Filament\Resources\Tables\Pages\ManageTables;
use App\Models\Order;
use App\Models\Table as Table1;
use BackedEnum;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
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

class TableResource extends Resource
{
    protected static ?string $model = Table1::class;

    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $modelLabel = 'meja';

    protected static ?string $pluralModelLabel = 'meja';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTableCells;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('canteen_id')->label('Kantin')->relationship('canteen', 'name')->searchable()->preload()->required(),
                Select::make('floor_id')->label('Lantai')->relationship('floor', 'name')->searchable()->preload()->required(),
                TextInput::make('table_number')->label('Nomor meja')->required()->maxLength(10),
                TextInput::make('name')->label('Nama/label meja')->required()->maxLength(100),
                TextInput::make('capacity')->label('Kapasitas')->numeric()->minValue(1)->maxValue(32767)->default(4)->required(),
                Hidden::make('qr_token')->default(fn (): string => bin2hex(random_bytes(32)))->required(),
                Toggle::make('is_active')->label('Aktif')->default(true),
            ]);
    }

    public static function table(Table $table): Table
    {
        $filters = [
            SelectFilter::make('canteen_id')
                ->label('Kantin')
                ->relationship('canteen', 'name'),
        ];

        $showingDeletedRecords = $table->getLivewire() instanceof ManageTables
            && $table->getLivewire()->isShowingDeletedRecords();

        if (! $showingDeletedRecords) {
            $filters[] = SelectFilter::make('is_active')->label('Status')->options([1 => 'Aktif', 0 => 'Nonaktif']);
        }

        return $table
            ->columns([
                TextColumn::make('table_number')->label('Nomor')->searchable()->sortable(),
                TextColumn::make('name')->label('Nama meja')->searchable()->sortable(),
                TextColumn::make('canteen.name')->label('Kantin')->searchable()->sortable(),
                TextColumn::make('floor.name')->label('Lantai')->searchable(),
                TextColumn::make('capacity')->label('Kapasitas')->badge()->color('info')->sortable(),
                IconColumn::make('is_active')->label('Aktif')->boolean(),
                TextColumn::make('deleted_at')->label('Dihapus')->dateTime('d M Y H:i')->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters($filters)
            ->filtersLayout(FiltersLayout::AboveContent)
            ->filtersFormColumns(3)
            ->filtersFormWidth('lg')
            ->deferFilters(false)
            ->recordActions([
                ViewAction::make()
                    ->label('Detail')
                    ->iconButton()
                    ->icon(Heroicon::OutlinedEye)
                    ->tooltip('Lihat detail meja')
                    ->extraAttributes(['class' => 'btn btn-sm btn-outline-primary users-action-button', 'title' => 'Lihat detail meja', 'data-bs-toggle' => 'tooltip', 'data-bs-title' => 'Lihat detail meja'], merge: true)
                    ->schema([
                        Section::make('Informasi meja')
                            ->schema([
                                TextInput::make('table_number')->label('Nomor meja')->readOnly(),
                                TextInput::make('name')->label('Nama meja')->readOnly(),
                                TextInput::make('canteen_name')->label('Kantin')->readOnly(),
                                TextInput::make('floor_name')->label('Lantai')->readOnly(),
                                TextInput::make('capacity')->label('Kapasitas')->readOnly(),
                                TextInput::make('is_active')
                                    ->label('Status')
                                    ->formatStateUsing(fn (?bool $state): string => $state ? 'Aktif' : 'Nonaktif')
                                    ->readOnly(),
                            ])
                            ->columns(2),
                        Section::make('Riwayat')
                            ->schema([
                                TextInput::make('created_at')->label('Dibuat')->formatStateUsing(fn ($state): string => filled($state) ? Carbon::parse($state)->format('d M Y H:i') : '—')->readOnly(),
                                TextInput::make('updated_at')->label('Terakhir diperbarui')->formatStateUsing(fn ($state): string => filled($state) ? Carbon::parse($state)->format('d M Y H:i') : '—')->readOnly(),
                                TextInput::make('deleted_at')->label('Dihapus')->formatStateUsing(fn ($state): string => filled($state) ? Carbon::parse($state)->format('d M Y H:i') : '—')->readOnly(),
                            ])
                            ->columns(2),
                    ])
                    ->mutateRecordDataUsing(function (array $data, Table1 $record): array {
                        $data['canteen_name'] = $record->canteen?->name ?? '—';
                        $data['floor_name'] = $record->floor?->name ?? '—';

                        return $data;
                    }),
                EditAction::make()
                    ->label('Edit')
                    ->iconButton()
                    ->icon(Heroicon::OutlinedPencilSquare)
                    ->tooltip('Edit meja')
                    ->extraAttributes(['class' => 'btn btn-sm btn-warning users-action-button', 'title' => 'Edit meja', 'data-bs-toggle' => 'tooltip', 'data-bs-title' => 'Edit meja'], merge: true)
                    ->visible(fn (Table1 $record): bool => ! $record->trashed() && $record->is_active),
                Action::make('toggleStatus')
                    ->label(fn (Table1 $record): string => $record->is_active ? 'Nonaktifkan' : 'Aktifkan')
                    ->iconButton()
                    ->tooltip(fn (Table1 $record): string => $record->is_active ? 'Nonaktifkan meja' : 'Aktifkan meja')
                    ->extraAttributes(fn (Table1 $record): array => [
                        'class' => 'btn btn-sm '.($record->is_active ? 'btn-danger' : 'btn-success').' users-action-button',
                        'data-bs-toggle' => 'tooltip',
                        'data-bs-title' => $record->is_active ? 'Nonaktifkan meja' : 'Aktifkan meja',
                        'title' => $record->is_active ? 'Nonaktifkan meja' : 'Aktifkan meja',
                    ], merge: true)
                    ->icon(fn (Table1 $record): Heroicon => $record->is_active ? Heroicon::OutlinedNoSymbol : Heroicon::OutlinedCheckCircle)
                    ->color(fn (Table1 $record): string => $record->is_active ? 'danger' : 'success')
                    ->requiresConfirmation()
                    ->successNotificationTitle(fn (Table1 $record): string => $record->is_active
                        ? 'Meja berhasil diaktifkan kembali.'
                        : 'Meja berhasil dinonaktifkan.')
                    ->action(function (Table1 $record): void {
                        $record->update(['is_active' => ! $record->is_active]);
                    })
                    ->visible(fn (Table1 $record): bool => ! $record->trashed()),
                DeleteAction::make()
                    ->label('Hapus')
                    ->iconButton()
                    ->icon(Heroicon::OutlinedTrash)
                    ->tooltip('Hapus meja')
                    ->extraAttributes(['class' => 'btn btn-sm btn-danger users-action-button', 'title' => 'Hapus meja', 'data-bs-toggle' => 'tooltip', 'data-bs-title' => 'Hapus meja'], merge: true)
                    ->visible(fn (Table1 $record): bool => ! $record->trashed() && ! $record->is_active),
                RestoreAction::make()
                    ->label('Pulihkan')
                    ->iconButton()
                    ->icon(Heroicon::OutlinedArrowUturnLeft)
                    ->tooltip('Pulihkan meja')
                    ->extraAttributes(['class' => 'btn btn-sm btn-success users-action-button', 'title' => 'Pulihkan meja', 'data-bs-toggle' => 'tooltip', 'data-bs-title' => 'Pulihkan meja'], merge: true)
                    ->visible(fn (Table1 $record): bool => $record->trashed()),
                ForceDeleteAction::make()
                    ->label('Hapus permanen')
                    ->iconButton()
                    ->icon(Heroicon::OutlinedXMark)
                    ->tooltip('Hapus permanen')
                    ->extraAttributes(['class' => 'btn btn-sm btn-danger users-action-button', 'title' => 'Hapus permanen', 'data-bs-toggle' => 'tooltip', 'data-bs-title' => 'Hapus permanen'], merge: true)
                    ->visible(fn (Table1 $record): bool => $record->trashed() && ! Order::where('table_id', $record->id)->exists()),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'create' => CreateTable::route('/create'),
            'index' => ManageTables::route('/'),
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
