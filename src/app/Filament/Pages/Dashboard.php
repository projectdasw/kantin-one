<?php

namespace App\Filament\Pages;

use App\Filament\Widgets\DashboardOverview;
use Filament\Pages\Dashboard as BaseDashboard;
use Illuminate\Contracts\View\View;

class Dashboard extends BaseDashboard
{
    protected static ?string $title = 'Ringkasan operasional';

    protected static ?string $navigationLabel = 'Beranda';

    public function getWidgets(): array
    {
        return [
            DashboardOverview::class,
        ];
    }

    public function getColumns(): int|array
    {
        return 1;
    }

    public function render(): View
    {
        return view('filament.pages.dashboard')
            ->extends('layouts.dashboard')
            ->section('dashboard-content');
    }
}
