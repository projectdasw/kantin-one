<?php

namespace App\Filament\Resources\Canteens\Pages;

use App\Filament\Resources\CanteenRelocations\CanteenRelocationResource;
use App\Filament\Resources\Canteens\CanteenResource;
use App\Models\Building;
use App\Models\Canteen;
use App\Models\CanteenRelocation;
use App\Models\Floor;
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
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Exists;

class RelocateCanteen extends Page
{
    protected static string $resource = CanteenResource::class;

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public function getTitle(): string
    {
        return __('Relokasi Kantin');
    }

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
                Select::make('canteen_id')
                    ->label(__('Kantin'))
                    ->options(fn (): array => Canteen::query()
                        ->where('is_active', true)
                        ->orderBy('name')
                        ->get(['id', 'code', 'name'])
                        ->mapWithKeys(fn (Canteen $canteen): array => [
                            $canteen->id => "{$canteen->code} — {$canteen->name}",
                        ])
                        ->all())
                    ->searchable()
                    ->required()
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

                        return __('Lokasi saat ini: :building — :floor', [
                            'building' => $building,
                            'floor' => $floor,
                        ]);
                    })
                    ->afterStateUpdated(function (Set $set): void {
                        $set('building_id', null);
                        $set('floor_id', null);
                    }),
                Select::make('building_id')
                    ->label(__('Gedung/lahan tujuan'))
                    ->options(fn (): array => Building::query()
                        ->where('is_active', true)
                        ->orderBy('name')
                        ->pluck('name', 'id')
                        ->all())
                    ->searchable()
                    ->required()
                    ->live()
                    ->disabled(fn (Get $get): bool => blank($get('canteen_id')))
                    ->afterStateUpdated(fn (Set $set): mixed => $set('floor_id', null)),
                Select::make('floor_id')
                    ->label(__('Lantai tujuan'))
                    ->options(fn (Get $get): array => filled($get('building_id'))
                        ? Floor::query()
                            ->where('building_id', $get('building_id'))
                            ->where('is_active', true)
                            ->orderBy('name')
                            ->pluck('name', 'id')
                            ->all()
                        : [])
                    ->searchable()
                    ->required()
                    ->disabled(fn (Get $get): bool => blank($get('building_id')))
                    ->rule(fn (Get $get): Exists => Rule::exists('floors', 'id')
                        ->where('building_id', $get('building_id'))
                        ->where('is_active', true)
                        ->whereNull('deleted_at')),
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
                                ->label(__('Relokasi Kantin'))
                                ->icon(Heroicon::OutlinedMapPin)
                                ->submit('relocate'),
                            Action::make('cancel')
                                ->label(__('Batal'))
                                ->color('gray')
                                ->url(CanteenResource::getUrl('index', ['menu' => 'master'], panel: 'admin')),
                        ])
                            ->alignment('end')
                            ->key('relocate-canteen-actions'),
                    ]),
            ]);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('history')
                ->label(__('Riwayat relokasi'))
                ->icon(Heroicon::OutlinedClock)
                ->color('gray')
                ->url(fn (): string => CanteenRelocationResource::getUrl('index', ['menu' => 'history'], panel: 'admin')),
            Action::make('back')
                ->label(__('Kembali ke Master Kantin'))
                ->icon(Heroicon::OutlinedArrowLeft)
                ->color('gray')
                ->url(fn (): string => CanteenResource::getUrl('index', ['menu' => 'master'], panel: 'admin')),
        ];
    }

    public function relocate(): void
    {
        abort_unless(auth()->user()?->isAdministrator() ?? false, 403);

        $data = $this->form->getState();

        $canteen = Canteen::query()
            ->where('is_active', true)
            ->findOrFail($data['canteen_id']);

        if (
            $canteen->building_id === $data['building_id']
            && $canteen->floor_id === $data['floor_id']
        ) {
            Notification::make()
                ->title(__('Relokasi dibatalkan'))
                ->body(__('Lokasi tujuan sama dengan lokasi kantin saat ini.'))
                ->danger()
                ->send();

            return;
        }

        $oldBuilding = Building::withTrashed()->find($canteen->building_id);
        $oldFloor = Floor::withTrashed()->find($canteen->floor_id);
        $newBuilding = Building::query()->where('is_active', true)->findOrFail($data['building_id']);
        $newFloor = Floor::query()
            ->where('building_id', $newBuilding->id)
            ->where('is_active', true)
            ->findOrFail($data['floor_id']);

        DB::transaction(function () use ($canteen, $oldBuilding, $oldFloor, $newBuilding, $newFloor): void {
            CanteenRelocation::create([
                'canteen_id' => $canteen->id,
                'canteen_code' => $canteen->code,
                'canteen_name' => $canteen->name,
                'old_building_id' => $oldBuilding?->id,
                'old_building_name' => $oldBuilding?->name,
                'old_floor_id' => $oldFloor?->id,
                'old_floor_name' => $oldFloor?->name,
                'new_building_id' => $newBuilding->id,
                'new_building_name' => $newBuilding->name,
                'new_floor_id' => $newFloor->id,
                'new_floor_name' => $newFloor->name,
                'relocated_by' => auth()->id(),
                'relocated_by_name' => auth()->user()?->name ?? __('Sistem'),
            ]);

            $canteen->update([
                'building_id' => $newBuilding->id,
                'floor_id' => $newFloor->id,
            ]);
        });

        $this->form->fill();

        Notification::make()
            ->title(__('Lokasi kantin berhasil direlokasi.'))
            ->success()
            ->send();
    }
}
