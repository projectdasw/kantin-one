<?php

namespace App\Http\Controllers;

use App\Models\Outlet;
use App\Models\SalesClosing;
use App\Models\TenantOrder;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class TenantSalesController extends Controller
{
    /**
     * Mengambil daftar outlet yang boleh diakses oleh pengguna saat ini.
     */
    private function accessibleOutletIds(): array
    {
        $user = auth()->user();

        if (! $user) {
            return [];
        }

        if ($user->isTenant()) {
            if (! $user->tenant_id) {
                return [];
            }

            return Outlet::query()
                ->where('tenant_id', $user->tenant_id)
                ->pluck('id')
                ->all();
        }

        if ($user->isOutletManager() || $user->isOutletEmployee()) {
            return $user->outlet_id ? [$user->outlet_id] : [];
        }

        return [];
    }

    /**
     * Menampilkan laporan dan verifikasi penjualan operasional harian.
     */
    public function index(Request $request): View
    {
        $outletIds = $this->accessibleOutletIds();

        if (empty($outletIds)) {
            abort(403, __('Akun tidak terhubung dengan outlet atau tenant.'));
        }

        $outlets = Outlet::query()
            ->whereIn('id', $outletIds)
            ->orderBy('name')
            ->get(['id', 'name']);

        $selectedOutletId = $request->string('outlet_id')->toString();
        if ($selectedOutletId !== '' && ! in_array($selectedOutletId, $outletIds, true)) {
            $selectedOutletId = '';
        }

        $scopedOutletIds = $selectedOutletId !== '' ? [$selectedOutletId] : $outletIds;

        $selectedDate = $request->input('date');
        if (! $selectedDate || ! preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $selectedDate)) {
            $selectedDate = now()->toDateString();
        }

        $search = trim((string) $request->input('search', ''));
        $filter = (string) $request->input('filter', 'all');

        $baseQuery = TenantOrder::query()
            ->whereIn('outlet_id', $scopedOutletIds)
            ->whereDate('created_at', $selectedDate)
            ->whereHas('order.payment', function ($paymentQuery) {
                $paymentQuery->where('status', 'paid');
            });

        $totalSales = (float) (clone $baseQuery)
            ->where('status', 'completed')
            ->sum('subtotal');

        $completedOrders = (clone $baseQuery)
            ->where('status', 'completed')
            ->count();

        $pendingOrders = (clone $baseQuery)
            ->whereIn('status', ['pending', 'preparing', 'ready'])
            ->count();

        $averageSales = $completedOrders > 0 ? $totalSales / $completedOrders : 0.0;

        $transactionsQuery = (clone $baseQuery)
            ->with(['order.payment', 'outlet', 'items'])
            ->latest();

        if ($filter === 'completed') {
            $transactionsQuery->where('status', 'completed');
        } elseif ($filter === 'pending') {
            $transactionsQuery->whereIn('status', ['pending', 'preparing', 'ready']);
        }

        if ($search !== '') {
            $transactionsQuery->where(function ($query) use ($search) {
                $query->where('order_number', 'like', "%{$search}%")
                    ->orWhere('pickup_code', 'like', "%{$search}%")
                    ->orWhereHas('order', function ($orderQuery) use ($search) {
                        $orderQuery->where('customer_name', 'like', "%{$search}%");
                    });
            });
        }

        $transactions = $transactionsQuery->paginate(20)->withQueryString();

        $closings = SalesClosing::query()
            ->with(['outlet', 'closedBy'])
            ->whereIn('outlet_id', $scopedOutletIds)
            ->whereDate('closing_date', $selectedDate)
            ->get()
            ->keyBy('outlet_id');

        $unclosedOutletIds = array_values(array_diff($scopedOutletIds, $closings->keys()->all()));
        $allOutletsClosed = empty($unclosedOutletIds);

        return view('dashboard.tenant.sales.index', compact(
            'transactions',
            'outlets',
            'selectedOutletId',
            'selectedDate',
            'search',
            'filter',
            'totalSales',
            'completedOrders',
            'pendingOrders',
            'averageSales',
            'closings',
            'unclosedOutletIds',
            'allOutletsClosed'
        ));
    }

    /**
     * Memverifikasi dan menutup penjualan harian untuk outlet yang dipilih.
     */
    public function close(Request $request): RedirectResponse
    {
        $outletIds = $this->accessibleOutletIds();

        if (empty($outletIds)) {
            abort(403, __('Akun tidak terhubung dengan outlet atau tenant.'));
        }

        $validated = $request->validate([
            'closing_date' => ['required', 'date_format:Y-m-d'],
            'outlet_id' => ['nullable', 'uuid'],
            'notes' => ['nullable', 'string', 'max:500'],
            'confirm_verification' => ['accepted'],
        ], [
            'confirm_verification.accepted' => __('Anda harus mencentang konfirmasi verifikasi terlebih dahulu.'),
        ]);

        $targetOutletIds = $outletIds;
        if (! empty($validated['outlet_id'])) {
            if (! in_array($validated['outlet_id'], $outletIds, true)) {
                abort(403, __('Anda tidak memiliki akses ke outlet tersebut.'));
            }
            $targetOutletIds = [$validated['outlet_id']];
        }

        $result = DB::transaction(function () use ($targetOutletIds, $validated) {
            $closedCount = 0;

            foreach ($targetOutletIds as $outletId) {
                $alreadyClosed = SalesClosing::query()
                    ->where('outlet_id', $outletId)
                    ->whereDate('closing_date', $validated['closing_date'])
                    ->lockForUpdate()
                    ->exists();

                if ($alreadyClosed) {
                    continue;
                }

                $baseQuery = TenantOrder::query()
                    ->where('outlet_id', $outletId)
                    ->whereDate('created_at', $validated['closing_date'])
                    ->whereHas('order.payment', function ($paymentQuery) {
                        $paymentQuery->where('status', 'paid');
                    });

                $pendingCount = (clone $baseQuery)
                    ->whereIn('status', ['pending', 'preparing', 'ready'])
                    ->count();

                if ($pendingCount > 0) {
                    return 'has_pending';
                }

                $completedCount = (clone $baseQuery)
                    ->where('status', 'completed')
                    ->count();

                $totalSales = (float) (clone $baseQuery)
                    ->where('status', 'completed')
                    ->sum('subtotal');

                SalesClosing::create([
                    'outlet_id' => $outletId,
                    'closing_date' => $validated['closing_date'],
                    'completed_orders' => $completedCount,
                    'pending_orders' => 0,
                    'total_sales' => $totalSales,
                    'closed_by' => auth()->id(),
                    'closed_at' => now(),
                    'notes' => $validated['notes'] ?? null,
                ]);

                $closedCount++;
            }

            return $closedCount > 0 ? 'success' : 'already_closed';
        });

        if ($result === 'has_pending') {
            return back()->with('error', __('Tidak dapat menutup penjualan karena masih ada pesanan yang belum selesai.'));
        }

        if ($result === 'already_closed') {
            return back()->with('warning', __('Penjualan untuk periode dan outlet tersebut sudah ditutup sebelumnya.'));
        }

        return back()->with('success', __('Penjualan harian berhasil diverifikasi dan ditutup.'));
    }
}
