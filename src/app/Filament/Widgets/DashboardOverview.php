<?php

namespace App\Filament\Widgets;

use App\Models\ActivityLog;
use App\Models\Order;
use App\Models\Product;
use App\Models\Tenant;
use App\Models\User;
use Filament\Widgets\Widget;

class DashboardOverview extends Widget
{
    protected string $view = 'filament.widgets.dashboard-overview';

    protected int|string|array $columnSpan = 'full';

    protected function getViewData(): array
    {
        $todayOrders = Order::whereDate('created_at', today());

        return [
            'userName' => auth()->user()?->name ?? 'Pengguna',
            'stats' => [
                ['label' => 'Tenant aktif', 'value' => Tenant::where('is_active', true)->count(), 'icon' => 'fa-solid fa-store', 'tone' => 'violet', 'note' => 'Tenant terdaftar aktif'],
                ['label' => 'Menu tersedia', 'value' => Product::where('is_active', true)->count(), 'icon' => 'fa-solid fa-utensils', 'tone' => 'green', 'note' => 'Produk aktif di katalog'],
                ['label' => 'Pesanan hari ini', 'value' => (clone $todayOrders)->count(), 'icon' => 'fa-solid fa-receipt', 'tone' => 'orange', 'note' => 'Dibuat sejak tengah malam'],
                ['label' => 'Pengguna aktif', 'value' => User::where('is_active', true)->count(), 'icon' => 'fa-solid fa-users', 'tone' => 'blue', 'note' => 'Akun yang dapat masuk'],
            ],
            'todayOrderTotal' => (clone $todayOrders)->sum('total'),
            'recentActivities' => ActivityLog::with('user')->latest('created_at')->limit(6)->get(),
            'recentOrders' => Order::latest()->limit(5)->get([
                'id',
                'order_number',
                'customer_name',
                'status',
                'total',
                'created_at',
            ]),
        ];
    }
}
