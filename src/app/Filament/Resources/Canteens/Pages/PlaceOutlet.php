<?php

namespace App\Filament\Resources\Canteens\Pages;

use App\Filament\Resources\Canteens\CanteenResource;
use App\Models\Canteen;
use App\Models\Outlet;
use Filament\Actions\Action;
use Filament\Actions\Concerns\InteractsWithActions;
use Filament\Actions\Contracts\HasActions;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class PlaceOutlet extends Page implements HasActions, HasTable
{
    use InteractsWithActions;
    use InteractsWithTable;

    protected static string $resource = CanteenResource::class;

    protected string $view = 'filament.resources.canteens.pages.place-outlet';

    public function getTitle(): string
    {
        return __('Penempatan Outlet');
    }

    public function mount(): void
    {
        abort_unless(auth()->user()?->isAdministrator() ?? false, 403);
    }

    public function hydrate(): void
    {
        abort_unless(auth()->user()?->isAdministrator() ?? false, 403);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('placeOutlet')
                ->label(__('Tempatkan outlet'))
                ->icon(Heroicon::OutlinedPlus)
                ->schema([
                    Select::make('canteen_id')
                        ->label(__('Kantin tujuan'))
                        ->options(fn (): array => Canteen::query()
                            ->where('is_active', true)
                            ->orderBy('name')
                            ->get(['id', 'code', 'name'])
                            ->mapWithKeys(fn (Canteen $canteen): array => [
                                $canteen->id => "{$canteen->code} — {$canteen->name}",
                            ])
                            ->all())
                        ->searchable()
                        ->preload()
                        ->required(),
                    Select::make('outlet_ids')
                        ->label(__('Pilih outlet'))
                        ->helperText(__('Pilih satu atau lebih outlet yang sudah terdaftar untuk ditempatkan di kantin ini.'))
                        ->noOptionsMessage(__('Tidak ada outlet yang tersedia.'))
                        ->options(fn (): array => Outlet::query()
                            ->with(['tenant', 'canteen'])
                            ->whereNull('deleted_at')
                            ->orderBy('name')
                            ->get()
                            ->mapWithKeys(function (Outlet $outlet): array {
                                $tenantName = $outlet->tenant?->name ?? '—';
                                $canteenName = $outlet->canteen?->name ?? __('Belum ditempatkan');

                                return [
                                    $outlet->id => "{$outlet->code} — {$outlet->name} ({$tenantName} | {$canteenName})",
                                ];
                            })
                            ->all())
                        ->multiple()
                        ->searchable()
                        ->preload()
                        ->required(),
                    TextInput::make('location')
                        ->label(__('Detail lokasi / nomor stand'))
                        ->helperText(__('Opsional. Jika diisi, akan diterapkan ke outlet yang dipilih.'))
                        ->maxLength(255),
                ])
                ->action(function (array $data): void {
                    abort_unless(auth()->user()?->isAdministrator() ?? false, 403);

                    $canteen = Canteen::query()
                        ->where('is_active', true)
                        ->find($data['canteen_id']);

                    if (! $canteen) {
                        Notification::make()
                            ->title(__('Gagal menempatkan outlet'))
                            ->body(__('Kantin tujuan tidak aktif atau sudah dihapus.'))
                            ->danger()
                            ->send();

                        return;
                    }

                    $outletIds = array_values(array_filter($data['outlet_ids'] ?? []));

                    $payload = ['canteen_id' => $canteen->getKey()];

                    if (filled($data['location'] ?? null)) {
                        $payload['location'] = $data['location'];
                    }

                    $updatedCount = Outlet::query()
                        ->whereKey($outletIds)
                        ->whereNull('deleted_at')
                        ->update($payload);

                    if ($updatedCount === 0) {
                        Notification::make()
                            ->title(__('Gagal menempatkan outlet'))
                            ->body(__('Outlet yang dipilih tidak ditemukan.'))
                            ->danger()
                            ->send();

                        return;
                    }

                    Notification::make()
                        ->title(__(':count outlet berhasil ditempatkan di :canteen.', [
                            'count' => $updatedCount,
                            'canteen' => $canteen->name,
                        ]))
                        ->success()
                        ->send();
                }),
            Action::make('back')
                ->label(__('Kembali ke Master Kantin'))
                ->icon(Heroicon::OutlinedArrowLeft)
                ->color('gray')
                ->url(fn (): string => CanteenResource::getUrl('index', ['menu' => 'master'], panel: 'admin')),
        ];
    }

    public function table(Table $table): Table
    {
        return $table
            ->heading(__('Penempatan outlet di kantin'))
            ->description(__('Atur penempatan setiap outlet pada kantin yang tersedia berdasarkan data Outlet.'))
            ->query(
                fn (): Builder => Outlet::query()
                    ->with(['tenant', 'canteen'])
                    ->whereNull('deleted_at')
                    ->orderBy('name'),
            )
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
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => filled($state) ? $state : __('Belum ditempatkan'))
                    ->default(__('Belum ditempatkan'))
                    ->color(fn (?string $state, Outlet $record): string => match (true) {
                        blank($record->canteen_id) => 'warning',
                        $record->canteen?->trashed() => 'danger',
                        ! $record->canteen?->is_active => 'gray',
                        default => 'success',
                    })
                    ->searchable()
                    ->sortable(),
                TextColumn::make('location')
                    ->label(__('Lokasi / stand'))
                    ->placeholder('—')
                    ->searchable()
                    ->toggleable(),
                IconColumn::make('is_active')
                    ->label(__('Aktif'))
                    ->boolean(),
            ])
            ->filters([
                SelectFilter::make('canteen_id')
                    ->label(__('Kantin'))
                    ->placeholder(__('Semua kantin'))
                    ->relationship('canteen', 'name')
                    ->searchable(),
                SelectFilter::make('placement_status')
                    ->label(__('Status penempatan'))
                    ->placeholder(__('Semua status'))
                    ->options([
                        'placed' => __('Sudah ditempatkan'),
                        'unplaced' => __('Belum ditempatkan'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return match ($data['value'] ?? null) {
                            'placed' => $query->whereNotNull('canteen_id'),
                            'unplaced' => $query->whereNull('canteen_id'),
                            default => $query,
                        };
                    }),
            ])
            ->filtersLayout(FiltersLayout::AboveContent)
            ->filtersFormColumns(2)
            ->filtersFormWidth('lg')
            ->deferFilters(false)
            ->recordActions([
                Action::make('assignCanteen')
                    ->label(__('Atur penempatan'))
                    ->iconButton()
                    ->icon(Heroicon::OutlinedMapPin)
                    ->tooltip(__('Atur penempatan kantin'))
                    ->extraAttributes([
                        'class' => 'btn btn-sm btn-warning users-action-button',
                        'title' => __('Atur penempatan kantin'),
                        'data-bs-toggle' => 'tooltip',
                        'data-bs-title' => __('Atur penempatan kantin'),
                    ], merge: true)
                    ->fillForm(fn (Outlet $record): array => [
                        'canteen_id' => $record->canteen_id,
                        'location' => $record->location,
                    ])
                    ->schema([
                        Select::make('canteen_id')
                            ->label(__('Kantin tujuan'))
                            ->options(fn (): array => Canteen::query()
                                ->where('is_active', true)
                                ->orderBy('name')
                                ->get(['id', 'code', 'name'])
                                ->mapWithKeys(fn (Canteen $canteen): array => [
                                    $canteen->id => "{$canteen->code} — {$canteen->name}",
                                ])
                                ->all())
                            ->searchable()
                            ->preload()
                            ->required(),
                        TextInput::make('location')
                            ->label(__('Detail lokasi / nomor stand'))
                            ->maxLength(255),
                    ])
                    ->action(function (Outlet $record, array $data): void {
                        abort_unless(auth()->user()?->isAdministrator() ?? false, 403);

                        $canteen = Canteen::query()
                            ->where('is_active', true)
                            ->find($data['canteen_id']);

                        if (! $canteen) {
                            Notification::make()
                                ->title(__('Gagal menempatkan outlet'))
                                ->body(__('Kantin tujuan tidak aktif atau sudah dihapus.'))
                                ->danger()
                                ->send();

                            return;
                        }

                        $record->update([
                            'canteen_id' => $canteen->getKey(),
                            'location' => $data['location'] ?? null,
                        ]);

                        Notification::make()
                            ->title(__('Penempatan outlet berhasil diperbarui.'))
                            ->success()
                            ->send();
                    }),
                Action::make('unassignCanteen')
                    ->label(__('Lepas dari kantin'))
                    ->iconButton()
                    ->icon(Heroicon::OutlinedXMark)
                    ->color('danger')
                    ->tooltip(__('Lepas dari kantin'))
                    ->extraAttributes([
                        'class' => 'btn btn-sm btn-danger users-action-button',
                        'title' => __('Lepas dari kantin'),
                        'data-bs-toggle' => 'tooltip',
                        'data-bs-title' => __('Lepas dari kantin'),
                    ], merge: true)
                    ->requiresConfirmation()
                    ->visible(fn (Outlet $record): bool => filled($record->canteen_id))
                    ->action(function (Outlet $record): void {
                        abort_unless(auth()->user()?->isAdministrator() ?? false, 403);

                        $record->update([
                            'canteen_id' => null,
                        ]);

                        Notification::make()
                            ->title(__('Outlet berhasil dilepas dari kantin.'))
                            ->success()
                            ->send();
                    }),
            ])
            ->emptyStateHeading(__('Belum ada data outlet'))
            ->emptyStateDescription(__('Tambahkan data outlet terlebih dahulu di menu Manajemen Outlet.'))
            ->defaultPaginationPageOption(10)
            ->paginationPageOptions([10, 25, 50]);
    }
}
