<?php

namespace App\Filament\Resources\Tables\Pages;

use App\Filament\Resources\Tables\TableResource;
use App\Models\Building;
use App\Models\Canteen;
use App\Models\Floor;
use App\Models\Table;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RelocateTable extends Page
{
    protected static string $resource = TableResource::class;

    protected static ?string $title = 'Relokasi Meja';

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public function mount(): void
    {
        abort_unless(auth()->user()?->isAdministrator() ?? false, 403);

        $this->form->fill();
    }

    public function hydrate(): void
    {
        abort_unless(auth()->user()?->isAdministrator() ?? false, 403);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->components([
                Select::make('table_id')
                    ->label('Meja')
                    ->options(fn (): array => Table::query()
                        ->with('canteen')
                        ->where('is_active', true)
                        ->orderBy('table_number')
                        ->get(['id', 'canteen_id', 'table_number', 'name'])
                        ->mapWithKeys(function (Table $table): array {
                            $canteenName = $table->canteen?->name ?? '—';

                            return [
                                $table->id => "{$table->table_number} — {$table->name} ({$canteenName})",
                            ];
                        })
                        ->all())
                    ->searchable()
                    ->required()
                    ->live()
                    ->helperText(function (Get $get): ?string {
                        $tableId = $get('table_id');

                        if (blank($tableId)) {
                            return null;
                        }

                        $table = Table::query()
                            ->with(['canteen', 'floor.building'])
                            ->find($tableId);

                        if (! $table) {
                            return null;
                        }

                        $canteen = $table->canteen?->name ?? '—';
                        $building = $table->floor?->building?->name ?? '—';
                        $floor = $table->floor?->name ?? '—';

                        return "Lokasi saat ini: {$canteen} ({$building} — {$floor})";
                    })
                    ->afterStateUpdated(fn (Set $set): mixed => $set('canteen_id', null)),
                Select::make('canteen_id')
                    ->label('Kantin tujuan')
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
                    ->required()
                    ->live()
                    ->disabled(fn (Get $get): bool => blank($get('table_id')))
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

                        return "Lokasi tujuan otomatis: {$building} — {$floor}";
                    }),
            ]);
    }

    public function content(Schema $schema): Schema
    {
        return $schema
            ->components([
                Form::make([EmbeddedSchema::make('form')])
                    ->id('form')
                    ->livewireSubmitHandler('relocate')
                    ->footer([
                        Actions::make([
                            Action::make('relocate')
                                ->label('Relokasi Meja')
                                ->icon(Heroicon::OutlinedMapPin)
                                ->submit('relocate'),
                            Action::make('cancel')
                                ->label('Batal')
                                ->color('gray')
                                ->url(TableResource::getUrl('index', ['menu' => 'master'], panel: 'admin')),
                        ])
                            ->alignment('end')
                            ->key('relocate-table-actions'),
                    ]),
            ]);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('back')
                ->label('Kembali ke Master Meja')
                ->icon(Heroicon::OutlinedArrowLeft)
                ->color('gray')
                ->url(fn (): string => TableResource::getUrl('index', ['menu' => 'master'], panel: 'admin')),
        ];
    }

    public function relocate(): void
    {
        abort_unless(auth()->user()?->isAdministrator() ?? false, 403);

        $data = $this->form->getState();

        $table = Table::query()
            ->where('is_active', true)
            ->findOrFail($data['table_id']);

        if ($table->canteen_id === $data['canteen_id']) {
            Notification::make()
                ->title('Relokasi dibatalkan')
                ->body('Kantin tujuan sama dengan kantin meja saat ini.')
                ->danger()
                ->send();

            return;
        }

        $oldNumber = $table->table_number;

        $newNumber = DB::transaction(function () use ($table, $data): string {
            $targetCanteen = Canteen::query()
                ->whereKey($data['canteen_id'])
                ->where('is_active', true)
                ->lockForUpdate()
                ->first();

            if (! $targetCanteen) {
                throw ValidationException::withMessages([
                    'data.canteen_id' => 'Kantin tujuan tidak aktif atau sudah dihapus.',
                ]);
            }

            $building = Building::query()
                ->whereKey($targetCanteen->building_id)
                ->where('is_active', true)
                ->first();

            if (! $building) {
                throw ValidationException::withMessages([
                    'data.canteen_id' => 'Gedung/lahan kantin tujuan tidak aktif atau sudah dihapus.',
                ]);
            }

            $floor = Floor::query()
                ->whereKey($targetCanteen->floor_id)
                ->where('building_id', $building->id)
                ->where('is_active', true)
                ->first();

            if (! $floor) {
                throw ValidationException::withMessages([
                    'data.canteen_id' => 'Lantai kantin tujuan tidak valid, tidak aktif, atau sudah dihapus.',
                ]);
            }

            $numberToUse = $table->table_number;
            $numberExists = Table::withTrashed()
                ->where('canteen_id', $targetCanteen->id)
                ->where('table_number', $numberToUse)
                ->exists();

            if ($numberExists) {
                $existingNumbers = Table::withTrashed()
                    ->where('canteen_id', $targetCanteen->id)
                    ->pluck('table_number');

                $lastNumber = 0;

                foreach ($existingNumbers as $existingNumber) {
                    if (preg_match('/^TB(\d+)$/', (string) $existingNumber, $matches)) {
                        $lastNumber = max($lastNumber, (int) $matches[1]);
                    }
                }

                $numberToUse = 'TB'.str_pad((string) ($lastNumber + 1), 3, '0', STR_PAD_LEFT);
            }

            $table->update([
                'canteen_id' => $targetCanteen->id,
                'floor_id' => $floor->id,
                'table_number' => $numberToUse,
            ]);

            return $numberToUse;
        });

        $this->form->fill();

        $body = $newNumber !== $oldNumber
            ? "Nomor meja disesuaikan dari {$oldNumber} menjadi {$newNumber} agar tetap unik di kantin tujuan."
            : null;

        $notification = Notification::make()
            ->title('Meja berhasil direlokasi.')
            ->success();

        if ($body) {
            $notification->body($body);
        }

        $notification->send();
    }
}
