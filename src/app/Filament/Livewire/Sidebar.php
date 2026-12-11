<?php

namespace App\Filament\Livewire;

use Filament\Livewire\Sidebar as BaseSidebar;
use Illuminate\Contracts\View\View;

class Sidebar extends BaseSidebar
{
    public function render(): View
    {
        return view('filament.livewire.sidebar', [
            'navigation' => filament()->getNavigation(),
        ]);
    }
}
