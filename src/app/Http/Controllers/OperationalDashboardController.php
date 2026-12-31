<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Outlet;
use App\Models\Product;
use App\Models\SalesClosing;
use App\Models\TenantOrder;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;

class OperationalDashboardController extends Controller
{
    /**
     * Dashboard khusus Kepala Tenant (ringkasan seluruh outlet milik tenant).
     */
    public function tenant(Request $request): View|Response
    {
        $user = auth()->user();

        $tenantId = $user?->tenant_id;

        // Fallback untuk akun lama yang hanya terhubung ke outlet_id tanpa tenant_id.
        if (! $tenantId && $user?->outlet_id) {
            $tenantId = Outlet::query()->whereKey($user->outlet_id)->value('tenant_id');
        }

        if (! $user || ! $tenantId) {
            return response()->view('dashboard.unassigned', [
                'roleLabel' => __('Kepala Tenant'),
                'message' => __('Akun Kepala Tenant belum terhubung dengan tenant. Silakan hubungi administrator untuk memilih Tenant pada menu Manajemen Pengguna.'),
            ], 403);
        }

        $today = now()->toDateString();
        $yesterday = now()->subDay()->toDateString();

        $outlets = Outlet::query()
            ->with('canteen')
            ->withCount([
                'users as staff_count' => fn ($query) => $query
                    ->whereIn('role', ['outlet_manager', 'canteen_manager', 'tenant_employee'])
                    ->where('is_active', true),
            ])
            ->where('tenant_id', $tenantId)
            ->orderBy('name')
            ->get();

        $outletIds = $outlets->pluck('id')->all();

        $todayOrdersQuery = TenantOrder::query()
            ->whereIn('outlet_id', $outletIds)
            ->whereDate('created_at', $today)
            ->whereHas('order.payment', function ($paymentQuery) {
                $paymentQuery->where('status', 'paid');
            });

        $totalRevenueToday = (float) (clone $todayOrdersQuery)
            ->where('status', 'completed')
            ->sum('subtotal');

        $revenueYesterday = (float) TenantOrder::query()
            ->whereIn('outlet_id', $outletIds)
            ->whereDate('created_at', $yesterday)
            ->where('status', 'completed')
            ->whereHas('order.payment', function ($paymentQuery) {
                $paymentQuery->where('status', 'paid');
            })
            ->sum('subtotal');

        $revenueDeltaPercent = $revenueYesterday > 0
            ? round((($totalRevenueToday - $revenueYesterday) / $revenueYesterday) * 100, 1)
            : null;

        $activeOrdersToday = (clone $todayOrdersQuery)
            ->whereIn('status', ['pending', 'preparing', 'ready'])
            ->count();

        $completedOrdersToday = (clone $todayOrdersQuery)
            ->where('status', 'completed')
            ->count();

        $totalProducts = Product::query()->whereIn('outlet_id', $outletIds)->count();
        $availableProducts = Product::query()->whereIn('outlet_id', $outletIds)->where('is_active', true)->count();

        $unavailableProductsList = Product::query()
            ->with('outlet')
            ->whereIn('outlet_id', $outletIds)
            ->where('is_active', false)
            ->orderBy('name')
            ->limit(5)
            ->get();

        $closingsByOutlet = SalesClosing::query()
            ->whereIn('outlet_id', $outletIds)
            ->whereDate('closing_date', $today)
            ->get()
            ->keyBy('outlet_id');

        $orderStatsByOutlet = TenantOrder::query()
            ->whereIn('outlet_id', $outletIds)
            ->whereDate('created_at', $today)
            ->whereHas('order.payment', function ($paymentQuery) {
                $paymentQuery->where('status', 'paid');
            })
            ->selectRaw("
                outlet_id,
                COUNT(*) FILTER (WHERE status IN ('pending', 'preparing', 'ready')) AS active_count,
                COUNT(*) FILTER (WHERE status = 'completed') AS completed_count,
                COALESCE(SUM(subtotal) FILTER (WHERE status = 'completed'), 0) AS revenue_today
            ")
            ->groupBy('outlet_id')
            ->get()
            ->keyBy('outlet_id');

        $productStatsByOutlet = Product::query()
            ->whereIn('outlet_id', $outletIds)
            ->selectRaw('
                outlet_id,
                COUNT(*) FILTER (WHERE is_active = true) AS available_count,
                COUNT(*) FILTER (WHERE is_active = false) AS unavailable_count
            ')
            ->groupBy('outlet_id')
            ->get()
            ->keyBy('outlet_id');

        $outletSummaries = $outlets->map(function (Outlet $outlet) use ($orderStatsByOutlet, $productStatsByOutlet, $closingsByOutlet) {
            $orderStat = $orderStatsByOutlet->get($outlet->id);
            $productStat = $productStatsByOutlet->get($outlet->id);

            return [
                'outlet' => $outlet,
                'staff_count' => (int) ($outlet->staff_count ?? 0),
                'active_orders' => (int) ($orderStat->active_count ?? 0),
                'completed_today' => (int) ($orderStat->completed_count ?? 0),
                'revenue_today' => (float) ($orderStat->revenue_today ?? 0),
                'available_products' => (int) ($productStat->available_count ?? 0),
                'unavailable_products' => (int) ($productStat->unavailable_count ?? 0),
                'closing' => $closingsByOutlet->get($outlet->id),
            ];
        });

        // Base query untuk saldo penjualan selesai & lunas seluruh outlet tenant.
        $paidCompletedQuery = fn () => TenantOrder::query()
            ->whereIn('outlet_id', $outletIds)
            ->where('status', 'completed')
            ->whereHas('order.payment', function ($paymentQuery) {
                $paymentQuery->where('status', 'paid');
            });

        // Ringkasan saldo penjualan: hari ini, bulan ini, tahun ini.
        $salesBalanceToday = $totalRevenueToday;
        $salesBalanceMonth = (float) $paidCompletedQuery()
            ->whereBetween('created_at', [now()->startOfMonth(), now()->endOfMonth()])
            ->sum('subtotal');
        $salesBalanceYear = (float) $paidCompletedQuery()
            ->whereBetween('created_at', [now()->startOfYear(), now()->endOfYear()])
            ->sum('subtotal');

        // Filter mode & kalender tren pendapatan (daily | monthly | yearly).
        $trendMode = in_array($request->query('trend_mode'), ['daily', 'monthly', 'yearly'], true)
            ? (string) $request->query('trend_mode')
            : 'daily';

        $parseDate = static function (?string $value, Carbon $fallback): Carbon {
            if (! $value) {
                return $fallback->copy();
            }

            try {
                return Carbon::createFromFormat('Y-m-d', $value)->startOfDay();
            } catch (\Throwable) {
                return $fallback->copy();
            }
        };

        $trendStart = $parseDate($request->query('trend_start'), now()->subDays(6)->startOfDay());
        $trendEnd = $parseDate($request->query('trend_end'), now()->startOfDay());

        if ($trendStart->gt($trendEnd)) {
            [$trendStart, $trendEnd] = [$trendEnd, $trendStart];
        }

        $trendRangeClamped = false;
        if ($trendStart->diffInDays($trendEnd) > 30) {
            $trendStart = $trendEnd->copy()->subDays(30);
            $trendRangeClamped = true;
        }

        $currentYear = now()->year;
        $availableYears = range($currentYear, $currentYear - 4);
        $trendYear = (int) $request->query('trend_year', $currentYear);
        if (! in_array($trendYear, $availableYears, true)) {
            $trendYear = $currentYear;
        }

        if ($trendMode === 'monthly') {
            $yearStart = Carbon::create($trendYear, 1, 1)->startOfDay();
            $yearEnd = Carbon::create($trendYear, 12, 31)->endOfDay();

            $rawMonthly = $paidCompletedQuery()
                ->whereBetween('created_at', [$yearStart, $yearEnd])
                ->selectRaw("TO_CHAR(created_at, 'YYYY-MM') AS period, COALESCE(SUM(subtotal), 0) AS revenue, COUNT(*) AS orders_count")
                ->groupByRaw("TO_CHAR(created_at, 'YYYY-MM')")
                ->get()
                ->keyBy('period');

            $trendPoints = collect(range(1, 12))->map(function (int $month) use ($trendYear, $rawMonthly, $currentYear) {
                $date = Carbon::create($trendYear, $month, 1);
                $key = $date->format('Y-m');
                $row = $rawMonthly->get($key);

                return [
                    'label' => $date->translatedFormat('M'),
                    'sublabel' => (string) $trendYear,
                    'full_label' => $date->translatedFormat('F Y'),
                    'revenue' => (float) ($row->revenue ?? 0),
                    'orders' => (int) ($row->orders_count ?? 0),
                    'is_current' => $trendYear === $currentYear && $month === now()->month,
                ];
            });
        } elseif ($trendMode === 'yearly') {
            $startYear = $currentYear - 4;
            $rawYearly = $paidCompletedQuery()
                ->whereBetween('created_at', [
                    Carbon::create($startYear, 1, 1)->startOfDay(),
                    Carbon::create($currentYear, 12, 31)->endOfDay(),
                ])
                ->selectRaw('EXTRACT(YEAR FROM created_at)::int AS period, COALESCE(SUM(subtotal), 0) AS revenue, COUNT(*) AS orders_count')
                ->groupByRaw('EXTRACT(YEAR FROM created_at)::int')
                ->get()
                ->keyBy('period');

            $trendPoints = collect(range($startYear, $currentYear))->map(function (int $year) use ($rawYearly, $currentYear) {
                $row = $rawYearly->get($year);

                return [
                    'label' => (string) $year,
                    'sublabel' => __('Tahun'),
                    'full_label' => __('Tahun :year', ['year' => $year]),
                    'revenue' => (float) ($row->revenue ?? 0),
                    'orders' => (int) ($row->orders_count ?? 0),
                    'is_current' => $year === $currentYear,
                ];
            });
        } else {
            $rawDaily = $paidCompletedQuery()
                ->whereBetween('created_at', [$trendStart->copy()->startOfDay(), $trendEnd->copy()->endOfDay()])
                ->selectRaw('DATE(created_at) AS period, COALESCE(SUM(subtotal), 0) AS revenue, COUNT(*) AS orders_count')
                ->groupByRaw('DATE(created_at)')
                ->get()
                ->keyBy('period');

            $dayCount = (int) $trendStart->diffInDays($trendEnd);
            $trendPoints = collect(range(0, $dayCount))->map(function (int $offset) use ($trendStart, $rawDaily, $today) {
                $date = $trendStart->copy()->addDays($offset);
                $key = $date->toDateString();
                $row = $rawDaily->get($key);

                return [
                    'label' => $key === $today ? __('Hari ini') : $date->translatedFormat('D'),
                    'sublabel' => $date->format('d/m'),
                    'full_label' => $date->translatedFormat('l, d M Y'),
                    'revenue' => (float) ($row->revenue ?? 0),
                    'orders' => (int) ($row->orders_count ?? 0),
                    'is_current' => $key === $today,
                ];
            });
        }

        $trendTotalRevenue = (float) $trendPoints->sum('revenue');
        $trendTotalOrders = (int) $trendPoints->sum('orders');

        // Aktivitas pegawai yang bertugas di outlet milik tenant.
        $staffUserIds = User::query()
            ->whereIn('outlet_id', $outletIds)
            ->whereIn('role', ['outlet_manager', 'canteen_manager', 'tenant_employee'])
            ->pluck('id')
            ->all();

        $staffActivities = ! empty($staffUserIds)
            ? ActivityLog::query()
                ->with(['user.outlet'])
                ->whereIn('user_id', $staffUserIds)
                ->latest('created_at')
                ->limit(6)
                ->get()
            : collect();

        $recentOrders = TenantOrder::query()
            ->with(['order', 'outlet', 'items'])
            ->whereIn('outlet_id', $outletIds)
            ->whereHas('order.payment', function ($paymentQuery) {
                $paymentQuery->where('status', 'paid');
            })
            ->latest()
            ->limit(6)
            ->get();

        return view('dashboard.tenant.owner', [
            'tenant' => $user->tenant ?? \App\Models\Tenant::query()->find($tenantId),
            'today' => $today,
            'outletCount' => $outlets->count(),
            'activeOutletCount' => $outlets->where('is_active', true)->count(),
            'totalRevenueToday' => $totalRevenueToday,
            'revenueYesterday' => $revenueYesterday,
            'revenueDeltaPercent' => $revenueDeltaPercent,
            'activeOrdersToday' => $activeOrdersToday,
            'completedOrdersToday' => $completedOrdersToday,
            'totalProducts' => $totalProducts,
            'availableProducts' => $availableProducts,
            'unavailableProductsList' => $unavailableProductsList,
            'outletSummaries' => $outletSummaries,
            'salesBalanceToday' => $salesBalanceToday,
            'salesBalanceMonth' => $salesBalanceMonth,
            'salesBalanceYear' => $salesBalanceYear,
            'trendMode' => $trendMode,
            'trendStart' => $trendStart->toDateString(),
            'trendEnd' => $trendEnd->toDateString(),
            'trendRangeClamped' => $trendRangeClamped,
            'trendYear' => $trendYear,
            'availableYears' => $availableYears,
            'trendPoints' => $trendPoints,
            'trendTotalRevenue' => $trendTotalRevenue,
            'trendTotalOrders' => $trendTotalOrders,
            'staffActivities' => $staffActivities,
            'recentOrders' => $recentOrders,
        ]);
    }

    /**
     * Dashboard khusus Kepala Operasional Outlet.
     */
    public function outletManager(): View|Response
    {
        $user = auth()->user();

        if (! $user || ! $user->outlet_id) {
            return response()->view('dashboard.unassigned', [
                'roleLabel' => __('Kepala Operasional Outlet'),
                'message' => __('Akun Kepala Operasional Outlet belum terhubung dengan outlet. Silakan hubungi administrator untuk memilih Outlet pada menu Manajemen Pengguna.'),
            ], 403);
        }

        $today = now()->toDateString();
        $outlet = Outlet::query()->with(['canteen', 'tenant'])->findOrFail($user->outlet_id);

        $todayOrdersQuery = TenantOrder::query()
            ->where('outlet_id', $outlet->id)
            ->whereDate('created_at', $today)
            ->whereHas('order.payment', function ($paymentQuery) {
                $paymentQuery->where('status', 'paid');
            });

        $counts = (clone $todayOrdersQuery)
            ->selectRaw("
                COUNT(*) FILTER (WHERE status = 'pending') AS waiting,
                COUNT(*) FILTER (WHERE status = 'preparing') AS processing,
                COUNT(*) FILTER (WHERE status = 'ready') AS ready,
                COUNT(*) FILTER (WHERE status = 'completed') AS completed
            ")
            ->first();

        $totalRevenueToday = (float) (clone $todayOrdersQuery)
            ->where('status', 'completed')
            ->sum('subtotal');

        $completedToday = (int) ($counts->completed ?? 0);
        $pendingToday = (int) (($counts->waiting ?? 0) + ($counts->processing ?? 0) + ($counts->ready ?? 0));
        $averageSales = $completedToday > 0 ? $totalRevenueToday / $completedToday : 0.0;

        $totalProducts = Product::query()->where('outlet_id', $outlet->id)->count();
        $availableProducts = Product::query()->where('outlet_id', $outlet->id)->where('is_active', true)->count();
        $unavailableProducts = $totalProducts - $availableProducts;

        $todayClosing = SalesClosing::query()
            ->with('closedBy')
            ->where('outlet_id', $outlet->id)
            ->whereDate('closing_date', $today)
            ->first();

        $activeOrders = TenantOrder::query()
            ->with(['order', 'items'])
            ->where('outlet_id', $outlet->id)
            ->whereIn('status', ['pending', 'preparing', 'ready'])
            ->whereHas('order.payment', function ($paymentQuery) {
                $paymentQuery->where('status', 'paid');
            })
            ->latest()
            ->limit(6)
            ->get();

        return view('dashboard.outlet_manager.index', compact(
            'outlet',
            'today',
            'counts',
            'totalRevenueToday',
            'completedToday',
            'pendingToday',
            'averageSales',
            'totalProducts',
            'availableProducts',
            'unavailableProducts',
            'todayClosing',
            'activeOrders'
        ));
    }

    /**
     * Dashboard khusus Pegawai Outlet (fokus antrian & pemenuhan pesanan).
     */
    public function employee(): View|Response
    {
        $user = auth()->user();

        if (! $user || ! $user->outlet_id) {
            return response()->view('dashboard.unassigned', [
                'roleLabel' => __('Pegawai Outlet'),
                'message' => __('Akun Pegawai Outlet belum terhubung dengan outlet. Silakan hubungi administrator untuk memilih Outlet pada menu Manajemen Pengguna.'),
            ], 403);
        }

        $outlet = Outlet::query()->with(['canteen', 'tenant'])->findOrFail($user->outlet_id);

        $totalProducts = Product::query()->where('outlet_id', $outlet->id)->count();
        $availableProducts = Product::query()->where('outlet_id', $outlet->id)->where('is_active', true)->count();
        $unavailableProducts = $totalProducts - $availableProducts;

        $unavailableProductsList = Product::query()
            ->where('outlet_id', $outlet->id)
            ->where('is_active', false)
            ->orderBy('name')
            ->limit(5)
            ->get(['id', 'name']);

        return view('dashboard.employee.index', compact(
            'outlet',
            'totalProducts',
            'availableProducts',
            'unavailableProducts',
            'unavailableProductsList'
        ));
    }
}
