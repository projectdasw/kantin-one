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

    public function mount(): void
    {
        if ($this->isShowingDeletedRecords() && ! (auth()->user()?->isSuperAdmin() ?? false)) {
            abort(403, __('Hanya Super Admin yang dapat mengakses halaman pemulihan kantin.'));
        }

        parent::mount();
    }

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
            'deleted' => __('Pemulihan Kantin'),
            'inactive' => __('Kantin Nonaktif'),
            default => __('Master Kantin'),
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
            CreateAction::make(),
        ];
    }
}
