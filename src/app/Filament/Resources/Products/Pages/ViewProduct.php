<?php

namespace App\Filament\Resources\Products\Pages;

use App\Filament\Resources\Products\ProductResource;
use App\Models\Product;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;

class ViewProduct extends ViewRecord
{
    protected static string $resource = ProductResource::class;

    public function getTitle(): string
    {
        return __('Detail menu');
    }

    public function mount(int|string $record = ''): void
    {
        $selectedProductId = session('products.selected_product_id');

        if (blank($selectedProductId)) {
            $this->redirect(ProductResource::getUrl('index', ['menu' => 'master'], panel: 'admin'));

            return;
        }

        parent::mount($selectedProductId);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('back')
                ->label(__('Kembali'))
                ->icon(Heroicon::OutlinedArrowLeft)
                ->color('gray')
                ->url(ProductResource::getUrl('index', ['menu' => 'master'], panel: 'admin')),
            EditAction::make()
                ->label(__('Edit'))
                ->icon(Heroicon::OutlinedPencilSquare)
                ->visible(fn (Product $record): bool => ! $record->trashed() && $record->is_active),
        ];
    }
}
