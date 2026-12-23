<?php

namespace App\Http\Controllers;

use App\Models\Outlet;
use App\Models\SalesClosing;
use App\Models\Tenant;
use App\Models\TenantOrder;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class TenantMonitoringController extends Controller
{
    /**
     * Resolve tenant ID milik Kepala Tenant saat ini.
     */
    private function resolveTenantId(): ?string
    {
        $user = auth()->user();

        $tenantId = $user?->tenant_id;

        if (! $tenantId && $user?->outlet_id) {
            $tenantId = Outlet::query()->whereKey($user->outlet_id)->value('tenant_id');
        }

        return $tenantId;
    }

    private function unassignedResponse(): Response
    {
        return response()->view('dashboard.unassigned', [
            'roleLabel' => __('Kepala Tenant'),
            'message' => __('Akun Kepala Tenant belum terhubung dengan tenant. Silakan hubungi administrator untuk memilih Tenant pada menu Manajemen Pengguna.'),
        ], 403);
    }

    /**
     * Monitoring seluruh outlet milik tenant.
     */
    public function outlets(Request $request): View|Response
    {
        $tenantId = $this->resolveTenantId();
        if (! $tenantId) {
            return $this->unassignedResponse();
        }

        $today = now()->toDateString();
        $search = trim((string) $request->input('search', ''));
        $status = (string) $request->input('status', 'all');

        $outletsQuery = Outlet::query()
            ->with('canteen')
            ->withCount([
                'users as staff_count' => fn ($q) => $q
                    ->whereIn('role', ['outlet_manager', 'canteen_manager', 'tenant_employee'])
                    ->where('is_active', true),
                'products as total_products_count',
                'products as available_products_count' => fn ($q) => $q->where('is_active', true),
            ])
            ->where('tenant_id', $tenantId);

        if ($search !== '') {
            $outletsQuery->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%");
            });
        }

        if ($status === 'active') {
            $outletsQuery->where('is_active', true);
        } elseif ($status === 'inactive') {
            $outletsQuery->where('is_active', false);
        }

        $outlets = $outletsQuery->orderBy('name')->get();
        $outletIds = $outlets->pluck('id')->all();

        $closings = SalesClosing::query()
            ->whereIn('outlet_id', $outletIds)
            ->whereDate('closing_date', $today)
            ->get()
            ->keyBy('outlet_id');

        $todayStats = TenantOrder::query()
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
            ->keyBy('outlet_id');

        return view('dashboard.tenant.outlets', [
            'tenant' => auth()->user()?->tenant ?? Tenant::query()->find($tenantId),
            'outlets' => $outlets,
            'closings' => $closings,
            'todayStats' => $todayStats,
            'today' => $today,
            'search' => $search,
            'status' => $status,
        ]);
    }

    /**
     * Monitoring seluruh pegawai & kepala operasional lintas outlet milik tenant.
     */
    public function staff(Request $request): View|Response
    {
        $tenantId = $this->resolveTenantId();
        if (! $tenantId) {
            return $this->unassignedResponse();
        }

        $outlets = Outlet::query()
            ->where('tenant_id', $tenantId)
            ->orderBy('name')
            ->get(['id', 'name']);

        $outletIds = $outlets->pluck('id')->all();

        $search = trim((string) $request->input('search', ''));
        $selectedOutletId = (string) $request->input('outlet_id', '');
        $selectedRole = (string) $request->input('role', 'all');
        $selectedStatus = (string) $request->input('status', 'all');

        $baseQuery = User::query()
            ->with('outlet')
            ->whereIn('role', ['outlet_manager', 'canteen_manager', 'tenant_employee'])
            ->where(function ($q) use ($tenantId, $outletIds) {
                $q->where('tenant_id', $tenantId)
                    ->orWhereIn('outlet_id', $outletIds);
            });

        $totalStaff = (clone $baseQuery)->count();
        $managerCount = (clone $baseQuery)->whereIn('role', ['outlet_manager', 'canteen_manager'])->count();
        $employeeCount = (clone $baseQuery)->where('role', 'tenant_employee')->count();
        $activeStaff = (clone $baseQuery)->where('is_active', true)->count();

        if ($search !== '') {
            $baseQuery->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('username', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if ($selectedOutletId !== '' && in_array($selectedOutletId, $outletIds, true)) {
            $baseQuery->where('outlet_id', $selectedOutletId);
        }

        if ($selectedRole === 'manager') {
            $baseQuery->whereIn('role', ['outlet_manager', 'canteen_manager']);
        } elseif ($selectedRole === 'employee') {
            $baseQuery->where('role', 'tenant_employee');
        }

        if ($selectedStatus === 'active') {
            $baseQuery->where('is_active', true);
        } elseif ($selectedStatus === 'inactive') {
            $baseQuery->where('is_active', false);
        }

        $staff = $baseQuery->orderBy('name')->paginate(20)->withQueryString();

        return view('dashboard.tenant.staff', compact(
            'staff',
            'outlets',
            'totalStaff',
            'managerCount',
            'employeeCount',
            'activeStaff',
            'search',
            'selectedOutletId',
            'selectedRole',
            'selectedStatus'
        ));
    }

    /**
     * Monitoring seluruh pesanan lintas outlet milik tenant.
     */
    public function orders(Request $request): View|Response
    {
        $tenantId = $this->resolveTenantId();
        if (! $tenantId) {
            return $this->unassignedResponse();
        }

        $outlets = Outlet::query()
            ->where('tenant_id', $tenantId)
            ->orderBy('name')
            ->get(['id', 'name']);

        $outletIds = $outlets->pluck('id')->all();

        $search = trim((string) $request->input('search', ''));
        $selectedOutletId = (string) $request->input('outlet_id', '');
        $selectedStatus = (string) $request->input('status', 'all');
        $selectedDate = (string) $request->input('date', '');

        $scopedOutletIds = ($selectedOutletId !== '' && in_array($selectedOutletId, $outletIds, true))
            ? [$selectedOutletId]
            : $outletIds;

        $query = TenantOrder::query()
            ->with(['order.payment', 'outlet', 'items'])
            ->whereIn('outlet_id', $scopedOutletIds)
            ->whereHas('order.payment', fn ($q) => $q->where('status', 'paid'))
            ->latest();

        if ($selectedDate !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $selectedDate)) {
            $query->whereDate('created_at', $selectedDate);
        }

        if (in_array($selectedStatus, ['pending', 'preparing', 'ready', 'completed'], true)) {
            $query->where('status', $selectedStatus);
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('order_number', 'like', "%{$search}%")
                    ->orWhere('pickup_code', 'like', "%{$search}%")
                    ->orWhereHas('order', fn ($oq) => $oq->where('customer_name', 'like', "%{$search}%"));
            });
        }

        $orders = $query->paginate(20)->withQueryString();

        return view('dashboard.tenant.orders', compact(
            'orders',
            'outlets',
            'search',
            'selectedOutletId',
            'selectedStatus',
            'selectedDate'
        ));
    }
}
