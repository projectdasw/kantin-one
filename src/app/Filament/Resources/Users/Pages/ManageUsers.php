<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use App\Services\ActivityLogger;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\Relation;
use Livewire\Attributes\Url;

class ManageUsers extends ManageRecords
{
    protected static string $resource = UserResource::class;

    #[Url(as: 'menu')]
    public string $menu = 'master';

    public function isShowingDeletedAccounts(): bool
    {
        return $this->menu === 'deleted';
    }

    public function getTitle(): string
    {
        return $this->isShowingDeletedAccounts()
            ? __('Akun Kadaluarsa')
            : __('Master Akun');
    }

    protected function getTableQuery(): Builder|Relation|null
    {
        $query = parent::getTableQuery();

        return $this->isShowingDeletedAccounts() && $query instanceof Builder
            ? $query->onlyTrashed()
            : $query;
    }

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->after(function (User $record): void {
                    app(ActivityLogger::class)->log(
                        activity: 'user.created',
                        description: 'Administrator berhasil menambahkan akun pengguna dari Filament.',
                        subject: $record,
                        properties: [
                            'new' => $record->only(['name', 'username', 'email', 'role', 'tenant_id', 'is_active', 'is_protected']),
                        ],
                    );
                }),
        ];
    }
}
