<?php

namespace App\Filament\Pages;

use App\Filament\Widgets\DashboardOverview;
use Filament\Pages\Dashboard as BaseDashboard;
use Illuminate\Contracts\View\View;

class Dashboard extends BaseDashboard
{
    public function getTitle(): string
    {
        return __('Ringkasan operasional');
    }

    public static function getNavigationLabel(): string
    {
        return __('Beranda');
    }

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
