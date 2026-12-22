<?php

namespace App\Filament\Resources\Showcases\Pages;

use App\Filament\Resources\Showcases\ShowcaseResource;
use App\Models\Showcase;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;
use Filament\Support\Icons\Heroicon;

class ViewShowcase extends ViewRecord
{
    protected static string $resource = ShowcaseResource::class;

    public function getTitle(): string
    {
        return __('Detail etalase');
    }

    public function mount(int|string $record = ''): void
    {
        $selectedShowcaseId = session('showcases.selected_showcase_id');

        if (blank($selectedShowcaseId)) {
            $this->redirect(ShowcaseResource::getUrl('index', ['menu' => 'master'], panel: 'admin'));

            return;
        }

        parent::mount($selectedShowcaseId);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('back')
                ->label(__('Kembali'))
                ->icon(Heroicon::OutlinedArrowLeft)
                ->color('gray')
                ->url(ShowcaseResource::getUrl('index', ['menu' => 'master'], panel: 'admin')),
            EditAction::make()
                ->label(__('Edit'))
                ->icon(Heroicon::OutlinedPencilSquare)
                ->visible(fn (Showcase $record): bool => ! $record->trashed() && $record->is_active),
        ];
    }
}
