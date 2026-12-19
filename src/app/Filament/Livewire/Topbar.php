<?php

namespace App\Filament\Livewire;

use Filament\Livewire\Topbar as BaseTopbar;
use Illuminate\Contracts\Support\Arrayable;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Contracts\View\View;

class Topbar extends BaseTopbar
{
    public function render(): View
    {
        return view('filament.livewire.topbar', [
            'pageTitle' => __($this->getPageTitle()),
            'todayDate' => now()->locale(app()->getLocale())->translatedFormat('l, d F Y'),
            'todayDateTime' => now()->toDateString(),
            'currentLocale' => app()->getLocale(),
        ]);
    }

    private function getPageTitle(): string
    {
        foreach (filament()->getNavigation() as $group) {
            $label = $this->findActiveItemLabel($group->getItems());

            if ($label !== null) {
                return $label;
            }
        }

        return 'Beranda';
    }

    private function findActiveItemLabel(array|Arrayable $items): ?string
    {
        foreach (collect($items) as $item) {
            $childLabel = $this->findActiveItemLabel($item->getChildItems());

            if ($childLabel !== null) {
                return $childLabel;
            }

            if ($item->isActive()) {
                $label = $item->getLabel();

                return $label instanceof Htmlable
                    ? trim(strip_tags($label->toHtml()))
                    : $label;
            }
        }

        return null;
    }
}
