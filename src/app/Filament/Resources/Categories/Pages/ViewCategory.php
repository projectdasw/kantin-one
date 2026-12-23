<?php

namespace App\Filament\Resources\Categories\Pages;

use App\Filament\Resources\Categories\CategoryResource;
use App\Models\Category;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;

class ViewCategory extends ViewRecord
{
    protected static string $resource = CategoryResource::class;

    public function getTitle(): string
    {
        return __('Detail kategori');
    }

    public function mount(int|string $record = ''): void
    {
        $selectedCategoryId = session('categories.selected_category_id');

        if (blank($selectedCategoryId)) {
            $this->redirect(CategoryResource::getUrl('index', ['menu' => 'master'], panel: 'admin'));

            return;
        }

        parent::mount($selectedCategoryId);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('back')
                ->label(__('Kembali'))
                ->icon(Heroicon::OutlinedArrowLeft)
                ->color('gray')
                ->url(CategoryResource::getUrl('index', ['menu' => 'master'], panel: 'admin')),
            EditAction::make()
                ->label(__('Edit'))
                ->icon(Heroicon::OutlinedPencilSquare)
                ->visible(fn (Category $record): bool => ! $record->trashed() && $record->is_active),
        ];
    }
}
