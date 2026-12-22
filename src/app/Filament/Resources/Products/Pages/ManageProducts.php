<?php

namespace App\Filament\Resources\Products\Pages;

use App\Filament\Resources\Products\ProductResource;
use App\Models\Product;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Url;

class ManageProducts extends ManageRecords
{
    protected static string $resource = ProductResource::class;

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
            'inactive' => __('Menu nonaktif'),
            'deleted' => __('Pemulihan menu'),
            default => __('Master menu'),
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
                ->label(__('Tambah menu'))
                ->icon(Heroicon::OutlinedPlus)
                ->mutateDataUsing(function (array $data): array {
                    $data['code'] = filled($data['code'] ?? null)
                        ? $data['code']
                        : Product::generateCode();
                    $data['is_active'] = true;

                    return $data;
                }),
        ];
    }

    protected function getTableQuery(): Builder
    {
        $query = ProductResource::getEloquentQuery()
            ->with(['outlet.tenant', 'outlet.canteen'])
            ->withCount('orderItems');

        if ($this->isShowingDeletedRecords()) {
            return $query->onlyTrashed();
        }

        if ($this->isShowingInactiveRecords()) {
            return $query->where('is_active', false);
        }

        return $query;
    }
}
