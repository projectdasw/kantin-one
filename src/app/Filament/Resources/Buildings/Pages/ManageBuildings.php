<?php

namespace App\Filament\Resources\Buildings\Pages;

use App\Filament\Resources\Buildings\BuildingResource;
use App\Filament\Resources\Buildings\Widgets\DeletedBuildingFloorsTable;
use App\Filament\Resources\Buildings\Widgets\InactiveBuildingFloorsTable;
use App\Filament\Resources\Buildings\Widgets\MasterBuildingFloorsTable;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;
use Livewire\Attributes\Url;

class ManageBuildings extends ManageRecords
{
    protected static string $resource = BuildingResource::class;

    #[Url(as: 'menu')]
    public string $menu = 'master';

    public function isShowingDeletedRecords(): bool
    {
        return $this->menu === 'deleted';
    }

    public function isShowingInactiveRecords(): bool
    {
        return $this->menu === 'inactive';
    }

    public function getTitle(): string
    {
        return match ($this->menu) {
            'deleted' => __('Pemulihan Gedung/Lahan'),
            'inactive' => __('Gedung/Lahan Nonaktif'),
            default => __('Master Gedung/Lahan'),
        };
    }

    protected function getTableQuery(): Builder|Relation|null
    {
        $query = parent::getTableQuery();

        if (! $query instanceof Builder) {
            return $query;
        }

        if ($this->isShowingDeletedRecords()) {
            return $query->onlyTrashed();
        }

        if ($this->isShowingInactiveRecords()) {
            return $query->where('is_active', false);
        }

        return $query;
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }

    protected function getFooterWidgets(): array
    {
        if ($this->isShowingInactiveRecords()) {
            return [
                InactiveBuildingFloorsTable::class,
            ];
        }

        if ($this->isShowingDeletedRecords()) {
            return [
                DeletedBuildingFloorsTable::class,
            ];
        }

        return [
            MasterBuildingFloorsTable::class,
        ];
    }

    public function getFooterWidgetsColumns(): int|array
    {
        return 1;
    }
}
