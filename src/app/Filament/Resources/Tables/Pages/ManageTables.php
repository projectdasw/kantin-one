<?php

namespace App\Filament\Resources\Tables\Pages;

use App\Filament\Resources\Tables\TableResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;
use Livewire\Attributes\Url;

class ManageTables extends ManageRecords
{
    protected static string $resource = TableResource::class;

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
            'deleted' => __('Pemulihan Meja'),
            'inactive' => __('Meja Nonaktif'),
            default => __('Master Meja'),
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
        if ($this->isShowingInactiveRecords() || $this->isShowingDeletedRecords()) {
            return [];
        }

        return [
            CreateAction::make()
                ->url(fn (): string => TableResource::getUrl('create', panel: 'admin')),
        ];
    }
}
