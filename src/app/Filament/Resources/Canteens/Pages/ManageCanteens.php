<?php

namespace App\Filament\Resources\Canteens\Pages;

use App\Filament\Resources\Canteens\CanteenResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;
use Livewire\Attributes\Url;

class ManageCanteens extends ManageRecords
{
    protected static string $resource = CanteenResource::class;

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
