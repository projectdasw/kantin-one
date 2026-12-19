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
            'userName' => auth()->user()?->name ?? __('Pengguna'),
            'stats' => [
                ['label' => __('Tenant aktif'), 'value' => Tenant::where('is_active', true)->count(), 'icon' => 'fa-solid fa-store', 'tone' => 'violet', 'note' => __('Tenant terdaftar aktif')],
                ['label' => __('Menu tersedia'), 'value' => Product::where('is_active', true)->count(), 'icon' => 'fa-solid fa-utensils', 'tone' => 'green', 'note' => __('Produk aktif di katalog')],
                ['label' => __('Pesanan hari ini'), 'value' => (clone $todayOrders)->count(), 'icon' => 'fa-solid fa-receipt', 'tone' => 'orange', 'note' => __('Dibuat sejak tengah malam')],
                ['label' => __('Pengguna aktif'), 'value' => User::where('is_active', true)->count(), 'icon' => 'fa-solid fa-users', 'tone' => 'blue', 'note' => __('Akun yang dapat masuk')],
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
