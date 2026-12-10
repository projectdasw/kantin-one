<?php

namespace App\Filament\Resources\CanteenRelocations\Pages;

use App\Filament\Resources\CanteenRelocations\CanteenRelocationResource;
use Filament\Resources\Pages\ManageRecords;

class ManageCanteenRelocations extends ManageRecords
{
    protected static string $resource = CanteenRelocationResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}
