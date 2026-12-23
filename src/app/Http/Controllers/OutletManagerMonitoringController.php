<?php

namespace App\Http\Controllers;

use App\Models\Outlet;
use App\Models\Product;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class OutletManagerMonitoringController extends Controller
{
    private function unassignedResponse(): Response
    {
        return response()->view('dashboard.unassigned', [
            'roleLabel' => __('Kepala Operasional Outlet'),
            'message' => __('Akun Kepala Operasional Outlet belum terhubung dengan outlet. Silakan hubungi administrator untuk memilih Outlet pada menu Manajemen Pengguna.'),
        ], 403);
    }

    /**
     * Halaman antrian pesanan langsung untuk Kepala Operasional Outlet.
     */
    public function orders(): View|Response
    {
        $user = auth()->user();

        if (! $user || ! $user->outlet_id) {
            return $this->unassignedResponse();
        }

        $outlet = Outlet::query()->with(['canteen', 'tenant'])->findOrFail($user->outlet_id);

        $totalProducts = Product::query()->where('outlet_id', $outlet->id)->count();
        $availableProducts = Product::query()->where('outlet_id', $outlet->id)->where('is_active', true)->count();

        return view('dashboard.outlet_manager.orders', compact(
            'outlet',
            'totalProducts',
            'availableProducts'
        ));
    }

    /**
     * Daftar pegawai yang bertugas di outlet Kepala Operasional saat ini.
     */
    public function staff(Request $request): View|Response
    {
        $user = auth()->user();

        if (! $user || ! $user->outlet_id) {
            return $this->unassignedResponse();
        }

        $outlet = Outlet::query()->with(['canteen', 'tenant'])->findOrFail($user->outlet_id);

        $search = trim((string) $request->input('search', ''));
        $status = (string) $request->input('status', 'all');

        $baseQuery = User::query()
            ->where('outlet_id', $outlet->id)
            ->where('role', 'tenant_employee');

        $totalEmployees = (clone $baseQuery)->count();
        $activeEmployees = (clone $baseQuery)->where('is_active', true)->count();
        $inactiveEmployees = $totalEmployees - $activeEmployees;

        if ($search !== '') {
            $baseQuery->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('username', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        if ($status === 'active') {
            $baseQuery->where('is_active', true);
        } elseif ($status === 'inactive') {
            $baseQuery->where('is_active', false);
        }

        $employees = $baseQuery->orderBy('name')->paginate(20)->withQueryString();

        return view('dashboard.outlet_manager.staff', compact(
            'outlet',
            'employees',
            'totalEmployees',
            'activeEmployees',
            'inactiveEmployees',
            'search',
            'status'
        ));
    }
}
