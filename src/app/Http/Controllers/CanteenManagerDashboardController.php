<?php

namespace App\Http\Controllers;

use App\Models\Canteen;
use App\Models\Outlet;
use App\Models\SalesClosing;
use App\Models\Table;
use App\Models\TenantOrder;
use App\Services\ActivityLogger;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class CanteenManagerDashboardController extends Controller
{
    private function resolveCanteen(): ?Canteen
    {
        $user = auth()->user();

        if (! $user || ! $user->canteen_id) {
            return null;
        }

        return Canteen::query()
            ->with(['building', 'floor'])
            ->find($user->canteen_id);
    }

    private function unassignedResponse(): Response
    {
        return response()->view('dashboard.unassigned', [
            'roleLabel' => __('Manager Kantin'),
            'message' => __('Akun Manager Kantin belum terhubung dengan kantin mana pun. Silakan hubungi administrator untuk memilih Kantin pada menu Manajemen Pengguna.'),
        ], 403);
    }

    public function index(Request $request): View|Response
    {
        $canteen = $this->resolveCanteen();
        if (! $canteen) {
            return $this->unassignedResponse();
        }

        $today = now()->toDateString();
        $yesterday = now()->subDay()->toDateString();

        $outlets = Outlet::query()
            ->with('tenant')
            ->withCount([
                'users as staff_count' => fn ($q) => $q
                    ->whereIn('role', ['outlet_manager', 'tenant_employee'])
                    ->where('is_active', true),
                'products as total_products_count',
                'products as available_products_count' => fn ($q) => $q->where('is_active', true),
            ])
            ->where('canteen_id', $canteen->id)
            ->orderBy('name')
            ->get();

        $outletIds = $outlets->pluck('id')->all();

        $tablesQuery = Table::query()->where('canteen_id', $canteen->id);
        $tableCount = (clone $tablesQuery)->count();
        $activeTableCount = (clone $tablesQuery)->where('is_active', true)->count();

        $activeOrdersToday = 0;
        $completedOrdersToday = 0;
        $revenueToday = 0.0;
        $revenueYesterday = 0.0;
        $todayStatsByOutlet = collect();
        $closingsByOutlet = collect();
        $recentOrders = collect();

        if (! empty($outletIds)) {
            $basePaidToday = TenantOrder::query()
                ->whereIn('outlet_id', $outletIds)
                ->whereDate('created_at', $today)
                ->whereHas('order.payment', fn ($q) => $q->where('status', 'paid'));

            $activeOrdersToday = (clone $basePaidToday)
                ->whereIn('status', ['pending', 'preparing', 'ready'])
                ->count();

            $completedOrdersToday = (clone $basePaidToday)
                ->where('status', 'completed')
                ->count();

            $revenueToday = (float) (clone $basePaidToday)
                ->where('status', 'completed')
                ->sum('subtotal');

            $revenueYesterday = (float) TenantOrder::query()
                ->whereIn('outlet_id', $outletIds)
                ->whereDate('created_at', $yesterday)
                ->where('status', 'completed')
                ->whereHas('order.payment', fn ($q) => $q->where('status', 'paid'))
                ->sum('subtotal');

            $todayStatsByOutlet = (clone $basePaidToday)
                ->selectRaw("
                    outlet_id,
                    COUNT(*) FILTER (WHERE status IN ('pending', 'preparing', 'ready')) AS active_count,
                    COUNT(*) FILTER (WHERE status = 'completed') AS completed_count,
                    COALESCE(SUM(subtotal) FILTER (WHERE status = 'completed'), 0) AS revenue_today
                ")
                ->groupBy('outlet_id')
                ->get()
                ->keyBy('outlet_id');

            $closingsByOutlet = SalesClosing::query()
                ->whereIn('outlet_id', $outletIds)
                ->whereDate('closing_date', $today)
                ->get()
                ->keyBy('outlet_id');

            $recentOrders = TenantOrder::query()
                ->with(['order.payment', 'order.table', 'outlet.tenant', 'items'])
                ->whereIn('outlet_id', $outletIds)
                ->whereHas('order.payment', fn ($q) => $q->where('status', 'paid'))
                ->latest()
                ->limit(8)
                ->get();
        }

        // Tren 7 hari terakhir
        $trendStart = Carbon::now()->subDays(6)->startOfDay();
        $rawDaily = ! empty($outletIds)
            ? TenantOrder::query()
                ->whereIn('outlet_id', $outletIds)
                ->where('status', 'completed')
                ->where('created_at', '>=', $trendStart)
                ->whereHas('order.payment', fn ($q) => $q->where('status', 'paid'))
                ->selectRaw('DATE(created_at) AS order_date, COALESCE(SUM(subtotal), 0) AS revenue, COUNT(*) AS orders_count')
                ->groupBy(DB::raw('DATE(created_at)'))
                ->get()
                ->keyBy('order_date')
            : collect();

        $trendPoints = collect(range(0, 6))->map(function (int $offset) use ($trendStart, $rawDaily, $today) {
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

        $trendMaxRevenue = max(1, (float) $trendPoints->max('revenue'));
        $trendTotalRevenue = (float) $trendPoints->sum('revenue');
        $trendTotalOrders = (int) $trendPoints->sum('orders');

        $revenueDeltaPercent = null;
        if ($revenueYesterday > 0) {
            $revenueDeltaPercent = round((($revenueToday - $revenueYesterday) / $revenueYesterday) * 100, 1);
        }

        return view('dashboard.canteen_manager.index', [
            'canteen' => $canteen,
            'today' => $today,
            'outletCount' => $outlets->count(),
            'activeOutletCount' => $outlets->where('is_active', true)->count(),
            'tableCount' => $tableCount,
            'activeTableCount' => $activeTableCount,
            'activeOrdersToday' => $activeOrdersToday,
            'completedOrdersToday' => $completedOrdersToday,
            'revenueToday' => $revenueToday,
            'revenueYesterday' => $revenueYesterday,
            'revenueDeltaPercent' => $revenueDeltaPercent,
            'outlets' => $outlets,
            'todayStatsByOutlet' => $todayStatsByOutlet,
            'closingsByOutlet' => $closingsByOutlet,
            'recentOrders' => $recentOrders,
            'trendPoints' => $trendPoints,
            'trendMaxRevenue' => $trendMaxRevenue,
            'trendTotalRevenue' => $trendTotalRevenue,
            'trendTotalOrders' => $trendTotalOrders,
        ]);
    }

    public function outlets(Request $request): View|Response
    {
        $canteen = $this->resolveCanteen();
        if (! $canteen) {
            return $this->unassignedResponse();
        }

        $today = now()->toDateString();
        $search = trim((string) $request->input('search', ''));
        $status = (string) $request->input('status', 'all');

        $query = Outlet::query()
            ->with('tenant')
            ->withCount([
                'users as staff_count' => fn ($q) => $q
                    ->whereIn('role', ['outlet_manager', 'tenant_employee'])
                    ->where('is_active', true),
                'products as total_products_count',
                'products as available_products_count' => fn ($q) => $q->where('is_active', true),
            ])
            ->where('canteen_id', $canteen->id);

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%")
                    ->orWhereHas('tenant', fn ($tq) => $tq->where('name', 'like', "%{$search}%"));
            });
        }

        if ($status === 'active') {
            $query->where('is_active', true);
        } elseif ($status === 'inactive') {
            $query->where('is_active', false);
        }

        $outlets = $query->orderBy('name')->get();
        $outletIds = $outlets->pluck('id')->all();

        $closings = ! empty($outletIds)
            ? SalesClosing::query()
                ->whereIn('outlet_id', $outletIds)
                ->whereDate('closing_date', $today)
                ->get()
                ->keyBy('outlet_id')
            : collect();

        $todayStats = ! empty($outletIds)
            ? TenantOrder::query()
                ->whereIn('outlet_id', $outletIds)
                ->whereDate('created_at', $today)
                ->whereHas('order.payment', fn ($q) => $q->where('status', 'paid'))
                ->selectRaw("
                    outlet_id,
                    COUNT(*) FILTER (WHERE status IN ('pending', 'preparing', 'ready')) AS active_count,
                    COUNT(*) FILTER (WHERE status = 'completed') AS completed_count,
                    COALESCE(SUM(subtotal) FILTER (WHERE status = 'completed'), 0) AS revenue_today
                ")
                ->groupBy('outlet_id')
                ->get()
                ->keyBy('outlet_id')
            : collect();

        return view('dashboard.canteen_manager.outlets', [
            'canteen' => $canteen,
            'outlets' => $outlets,
            'closings' => $closings,
            'todayStats' => $todayStats,
            'search' => $search,
            'status' => $status,
            'today' => $today,
        ]);
    }

    public function orders(Request $request): View|Response
    {
        $canteen = $this->resolveCanteen();
        if (! $canteen) {
            return $this->unassignedResponse();
        }

        $outlets = Outlet::query()
            ->where('canteen_id', $canteen->id)
            ->orderBy('name')
            ->get();

        $outletIds = $outlets->pluck('id')->all();

        $search = trim((string) $request->input('search', ''));
        $status = (string) $request->input('status', 'all');
        $outletFilter = (string) $request->input('outlet_id', '');
        $dateFilter = (string) $request->input('date', now()->toDateString());

        $ordersQuery = TenantOrder::query()
            ->with(['order.payment', 'order.table', 'outlet.tenant', 'items'])
            ->whereIn('outlet_id', $outletIds)
            ->whereHas('order.payment', fn ($q) => $q->where('status', 'paid'));

        if ($dateFilter !== '') {
            $ordersQuery->whereDate('created_at', $dateFilter);
        }

        if ($outletFilter !== '' && in_array($outletFilter, $outletIds, true)) {
            $ordersQuery->where('outlet_id', $outletFilter);
        }

        if (in_array($status, ['pending', 'preparing', 'ready', 'completed', 'cancelled'], true)) {
            $ordersQuery->where('status', $status);
        }

        if ($search !== '') {
            $ordersQuery->where(function ($q) use ($search) {
                $q->where('order_number', 'like', "%{$search}%")
                    ->orWhere('pickup_code', 'like', "%{$search}%")
                    ->orWhereHas('order', function ($oq) use ($search) {
                        $oq->where('customer_name', 'like', "%{$search}%")
                            ->orWhere('order_number', 'like', "%{$search}%");
                    });
            });
        }

        $orders = $ordersQuery->latest()->paginate(20)->withQueryString();

        return view('dashboard.canteen_manager.orders', [
            'canteen' => $canteen,
            'outlets' => $outlets,
            'orders' => $orders,
            'search' => $search,
            'status' => $status,
            'outletFilter' => $outletFilter,
            'dateFilter' => $dateFilter,
        ]);
    }

    public function tables(Request $request): View|Response
    {
        $canteen = $this->resolveCanteen();
        if (! $canteen) {
            return $this->unassignedResponse();
        }

        $today = now()->toDateString();
        $search = trim((string) $request->input('search', ''));
        $status = (string) $request->input('status', 'all');

        $query = Table::query()
            ->with('floor')
            ->where('canteen_id', $canteen->id);

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('table_number', 'like', "%{$search}%");
            });
        }

        if ($status === 'active') {
            $query->where('is_active', true);
        } elseif ($status === 'inactive') {
            $query->where('is_active', false);
        }

        $tables = $query->orderBy('table_number')->get();

        $tableIds = $tables->pluck('id')->all();
        $todayUsage = ! empty($tableIds)
            ? DB::table('orders')
                ->whereIn('table_id', $tableIds)
                ->whereDate('created_at', $today)
                ->selectRaw('table_id, COUNT(*) AS orders_count')
                ->groupBy('table_id')
                ->pluck('orders_count', 'table_id')
            : collect();

        $allTablesQuery = Table::query()->where('canteen_id', $canteen->id);

        return view('dashboard.canteen_manager.tables', [
            'canteen' => $canteen,
            'tables' => $tables,
            'todayUsage' => $todayUsage,
            'totalTablesCount' => (clone $allTablesQuery)->count(),
            'activeTablesCount' => (clone $allTablesQuery)->where('is_active', true)->count(),
            'inactiveTablesCount' => (clone $allTablesQuery)->where('is_active', false)->count(),
            'totalCapacity' => (int) (clone $allTablesQuery)->where('is_active', true)->sum('capacity'),
            'search' => $search,
            'status' => $status,
        ]);
    }

    public function toggleTableStatus(Table $table): RedirectResponse
    {
        $canteen = $this->resolveCanteen();
        if (! $canteen || $table->canteen_id !== $canteen->id) {
            abort(403, __('Anda tidak memiliki akses untuk mengubah status meja ini.'));
        }

        $nextStatus = ! $table->is_active;
        $table->update(['is_active' => $nextStatus]);

        app(ActivityLogger::class)->log(
            activity: $nextStatus ? 'table.activate' : 'table.deactivate',
            description: $nextStatus
                ? "Manager Kantin mengaktifkan meja {$table->name} ({$table->table_number})."
                : "Manager Kantin menonaktifkan meja {$table->name} ({$table->table_number}).",
            subject: $table
        );

        return back()->with(
            'success',
            $nextStatus
                ? __('Meja :name berhasil diaktifkan.', ['name' => $table->name])
                : __('Meja :name berhasil dinonaktifkan.', ['name' => $table->name])
        );
    }
}
