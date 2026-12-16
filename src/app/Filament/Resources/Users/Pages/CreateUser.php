<?php

namespace App\Filament\Resources\Users\Pages;

use App\Filament\Resources\Users\UserResource;
use App\Models\User;
use App\Services\ActivityLogger;
use Filament\Resources\Pages\CreateRecord;

class CreateUser extends CreateRecord
{
    protected static string $resource = UserResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['is_active'] = true;

        return $data;
    }

    protected function afterCreate(): void
    {
        /** @var User $user */
        $user = $this->record;

        app(ActivityLogger::class)->log(
            activity: 'user.created',
            description: 'Administrator berhasil menambahkan akun pengguna dari Filament.',
            subject: $user,
            properties: [
                'new' => $user->only(['name', 'username', 'email', 'role', 'tenant_id', 'is_active', 'is_protected']),
            ],
        );
    }
}
