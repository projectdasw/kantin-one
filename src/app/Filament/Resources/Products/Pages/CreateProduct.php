<?php

namespace App\Filament\Resources\Products\Pages;

use App\Filament\Resources\Products\ProductResource;
use App\Models\Product;
use Filament\Resources\Pages\CreateRecord;

class CreateProduct extends CreateRecord
{
    protected static string $resource = ProductResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['code'] = filled($data['code'] ?? null)
            ? $data['code']
            : Product::generateCode();
        $data['is_active'] = true;

        return $data;
    }

    protected function getRedirectUrl(): string
    {
        session()->put('products.selected_product_id', $this->record->getKey());

        return ProductResource::getUrl('view', panel: 'admin');
    }
}
