<?php

namespace App\Filament\Resources\Categories\Pages;

use App\Filament\Resources\Categories\CategoryResource;
use App\Models\Category;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Url;

class ManageCategories extends ManageRecords
{
    protected static string $resource = CategoryResource::class;

    #[Url(as: 'menu')]
    public string $menu = 'master';

    public function mount(): void
    {
        if ($this->menu === 'deleted' && ! (auth()->user()?->isSuperAdmin() ?? false)) {
            abort(403);
        }

        parent::mount();
    }

    public function getTitle(): string
    {
        return match ($this->menu) {
            'inactive' => __('Kategori nonaktif'),
            'deleted' => __('Pemulihan kategori'),
            default => __('Master kategori'),
        };
    }

    public function isShowingInactiveRecords(): bool
    {
        return $this->menu === 'inactive';
    }

    public function isShowingDeletedRecords(): bool
    {
        return $this->menu === 'deleted';
    }

    protected function getHeaderActions(): array
    {
        if ($this->isShowingInactiveRecords() || $this->isShowingDeletedRecords()) {
            return [];
        }

        return [
            CreateAction::make()
                ->label(__('Tambah kategori'))
                ->icon(Heroicon::OutlinedPlus)
                ->mutateDataUsing(function (array $data): array {
                    $data['code'] = filled($data['code'] ?? null)
                        ? $data['code']
                        : Category::generateCode();
                    $data['is_active'] = true;

                    return $data;
                }),
        ];
    }

    protected function getTableQuery(): Builder
    {
        $query = CategoryResource::getEloquentQuery()
            ->withCount('products');

        if ($this->isShowingDeletedRecords()) {
            return $query->onlyTrashed();
        }

        if ($this->isShowingInactiveRecords()) {
            return $query->where('is_active', false);
        }

        return $query;
    }
}
