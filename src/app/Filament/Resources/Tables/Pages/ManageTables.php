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

    protected function getTableQuery(): Builder|Relation|null
    {
        $query = parent::getTableQuery();

        return $this->isShowingDeletedRecords() && $query instanceof Builder
            ? $query->onlyTrashed()
            : $query;
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
