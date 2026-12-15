<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use App\Services\ActivityLogger;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;

class ManageUsers extends ManageRecords
{
    protected static string $resource = UserResource::class;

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
