<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Outlet;
use App\Models\Product;
use App\Models\SalesClosing;
use App\Models\Tenant;
use App\Models\TenantOrder;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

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

        $allTenantOutletsQuery = Outlet::query()->where('tenant_id', $tenantId);
        $totalOutletsCount = (clone $allTenantOutletsQuery)->count();
        $activeOutletsCount = (clone $allTenantOutletsQuery)->where('is_active', true)->count();
        $allOutletIds = (clone $allTenantOutletsQuery)->pluck('id')->all();

        $totalActiveStaffCount = ! empty($allOutletIds)
            ? User::query()
                ->whereIn('outlet_id', $allOutletIds)
                ->whereIn('role', ['outlet_manager', 'canteen_manager', 'tenant_employee'])
                ->where('is_active', true)
                ->count()
            : 0;

        $totalRevenueToday = ! empty($allOutletIds)
            ? (float) TenantOrder::query()
                ->whereIn('outlet_id', $allOutletIds)
                ->whereDate('created_at', $today)
                ->where('status', 'completed')
                ->whereHas('order.payment', fn ($q) => $q->where('status', 'paid'))
                ->sum('subtotal')
            : 0.0;

        $inactiveOutletsCount = $totalOutletsCount - $activeOutletsCount;

        return view('dashboard.tenant.outlets', [
            'tenant' => auth()->user()?->tenant ?? Tenant::query()->find($tenantId),
            'outlets' => $outlets,
            'closings' => $closings,
            'todayStats' => $todayStats,
            'today' => $today,
            'search' => $search,
            'status' => $status,
            'totalOutletsCount' => $totalOutletsCount,
            'activeOutletsCount' => $activeOutletsCount,
            'inactiveOutletsCount' => $inactiveOutletsCount,
            'totalActiveStaffCount' => $totalActiveStaffCount,
            'totalRevenueToday' => $totalRevenueToday,
        ]);
    }

    /**
     * Menyimpan outlet terpilih ke session agar ID tidak tampil di URL halaman detail.
     */
    public function selectOutletDetail(Request $request): RedirectResponse|Response
    {
        $tenantId = $this->resolveTenantId();
        if (! $tenantId) {
            return $this->unassignedResponse();
        }

        $validated = $request->validate([
            'outlet_id' => ['required', 'uuid', 'exists:outlets,id'],
        ]);

        $outlet = Outlet::query()
            ->where('tenant_id', $tenantId)
            ->find($validated['outlet_id']);

        if (! $outlet) {
            return redirect()
                ->route('tenant.outlets')
                ->with('warning', __('Outlet tidak ditemukan atau bukan milik tenant Anda.'));
        }

        session()->put('tenant_selected_outlet_id', $outlet->id);

        return redirect()->route('tenant.outlets.detail');
    }

    /**
     * Halaman detail outlet milik Kepala Tenant (menggunakan session, tanpa ID di URL).
     */
    public function outletDetail(): View|Response|RedirectResponse
    {
        $tenantId = $this->resolveTenantId();
        if (! $tenantId) {
            return $this->unassignedResponse();
        }

        $outletId = session('tenant_selected_outlet_id');
        if (! $outletId) {
            return redirect()
                ->route('tenant.outlets')
                ->with('warning', __('Silakan pilih outlet terlebih dahulu untuk melihat detailnya.'));
        }

        $outlet = Outlet::query()
            ->with(['canteen', 'tenant'])
            ->where('tenant_id', $tenantId)
            ->find($outletId);

        if (! $outlet) {
            session()->forget('tenant_selected_outlet_id');

            return redirect()
                ->route('tenant.outlets')
                ->with('warning', __('Outlet tidak ditemukan atau sudah tidak tersedia.'));
        }

        $today = now()->toDateString();

        $paidOrdersBase = fn () => TenantOrder::query()
            ->where('outlet_id', $outlet->id)
            ->whereHas('order.payment', fn ($q) => $q->where('status', 'paid'));

        $todayStats = $paidOrdersBase()
            ->whereDate('created_at', $today)
            ->selectRaw("
                COUNT(*) FILTER (WHERE status IN ('pending', 'preparing', 'ready')) AS active_count,
                COUNT(*) FILTER (WHERE status = 'completed') AS completed_count,
                COALESCE(SUM(subtotal) FILTER (WHERE status = 'completed'), 0) AS revenue_today
            ")
            ->first();

        $monthRevenue = (float) $paidOrdersBase()
            ->where('status', 'completed')
            ->whereBetween('created_at', [now()->startOfMonth(), now()->endOfMonth()])
            ->sum('subtotal');

        $yearRevenue = (float) $paidOrdersBase()
            ->where('status', 'completed')
            ->whereBetween('created_at', [now()->startOfYear(), now()->endOfYear()])
            ->sum('subtotal');

        $todayClosing = SalesClosing::query()
            ->with('closedBy')
            ->where('outlet_id', $outlet->id)
            ->whereDate('closing_date', $today)
            ->first();

        $staff = User::query()
            ->where('outlet_id', $outlet->id)
            ->whereIn('role', ['outlet_manager', 'canteen_manager', 'tenant_employee'])
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->get();

        $totalProducts = Product::query()->where('outlet_id', $outlet->id)->count();
        $availableProducts = Product::query()->where('outlet_id', $outlet->id)->where('is_active', true)->count();
        $unavailableProducts = $totalProducts - $availableProducts;

        $unavailableProductsList = Product::query()
            ->where('outlet_id', $outlet->id)
            ->where('is_active', false)
            ->orderBy('name')
            ->limit(5)
            ->get(['id', 'name', 'price']);

        $recentOrders = $paidOrdersBase()
            ->with(['order', 'items'])
            ->latest()
            ->limit(8)
            ->get();

        $staffUserIds = $staff->pluck('id')->all();
        $staffActivities = ! empty($staffUserIds)
            ? ActivityLog::query()
                ->with('user')
                ->whereIn('user_id', $staffUserIds)
                ->latest('created_at')
                ->limit(6)
                ->get()
            : collect();

        return view('dashboard.tenant.outlet-detail', compact(
            'outlet',
            'today',
            'todayStats',
            'monthRevenue',
            'yearRevenue',
            'todayClosing',
            'staff',
            'totalProducts',
            'availableProducts',
            'unavailableProducts',
            'unavailableProductsList',
            'recentOrders',
            'staffActivities'
        ));
    }

    /**
     * Cari akun staf milik tenant (strict scoping).
     *
     * @param  array<int, string>  $outletIds
     */
    private function findTenantStaff(string $staffId, string $tenantId, array $outletIds, bool $onlyTrashed = false): ?User
    {
        $query = $onlyTrashed ? User::onlyTrashed() : User::query();

        return $query
            ->whereKey($staffId)
            ->whereIn('role', ['outlet_manager', 'canteen_manager', 'tenant_employee'])
            ->where(function ($q) use ($tenantId, $outletIds) {
                $q->where('tenant_id', $tenantId)
                    ->orWhereIn('outlet_id', $outletIds);
            })
            ->first();
    }

    /**
     * Monitoring & manajemen CRUD seluruh pegawai dan kepala operasional lintas outlet milik tenant.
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
            ->get(['id', 'name', 'is_active']);

        $activeOutlets = $outlets->where('is_active', true)->values();
        $outletIds = $outlets->pluck('id')->all();

        $search = trim((string) $request->input('search', ''));
        $selectedOutletId = (string) $request->input('outlet_id', '');
        $selectedRole = (string) $request->input('role', 'all');
        $selectedStatus = (string) $request->input('status', 'all');
        $showingDeleted = $request->boolean('trashed');

        $scopeClosure = function ($q) use ($tenantId, $outletIds) {
            $q->where('tenant_id', $tenantId)
                ->orWhereIn('outlet_id', $outletIds);
        };

        $statsBase = User::query()
            ->whereIn('role', ['outlet_manager', 'canteen_manager', 'tenant_employee'])
            ->where($scopeClosure);

        $totalStaff = (clone $statsBase)->count();
        $managerCount = (clone $statsBase)->whereIn('role', ['outlet_manager', 'canteen_manager'])->count();
        $employeeCount = (clone $statsBase)->where('role', 'tenant_employee')->count();
        $activeStaff = (clone $statsBase)->where('is_active', true)->count();

        $deletedCount = User::onlyTrashed()
            ->whereIn('role', ['outlet_manager', 'canteen_manager', 'tenant_employee'])
            ->where($scopeClosure)
            ->count();

        $baseQuery = ($showingDeleted ? User::onlyTrashed() : User::query())
            ->with('outlet')
            ->whereIn('role', ['outlet_manager', 'canteen_manager', 'tenant_employee'])
            ->where($scopeClosure);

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

        if (! $showingDeleted) {
            if ($selectedStatus === 'active') {
                $baseQuery->where('is_active', true);
            } elseif ($selectedStatus === 'inactive') {
                $baseQuery->where('is_active', false);
            }
        }

        $staff = $baseQuery->orderBy('name')->paginate(20)->withQueryString();

        return view('dashboard.tenant.staff', compact(
            'staff',
            'outlets',
            'activeOutlets',
            'totalStaff',
            'managerCount',
            'employeeCount',
            'activeStaff',
            'deletedCount',
            'showingDeleted',
            'search',
            'selectedOutletId',
            'selectedRole',
            'selectedStatus'
        ));
    }

    /**
     * Tambah akun Kepala Operasional Outlet atau Pegawai Outlet baru milik tenant.
     */
    public function storeStaff(Request $request): RedirectResponse|Response
    {
        $tenantId = $this->resolveTenantId();
        if (! $tenantId) {
            return $this->unassignedResponse();
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'regex:/^[a-z0-9_-]+$/', 'max:50', Rule::unique('users', 'username')],
            'email' => ['nullable', 'email', 'max:255', Rule::unique('users', 'email')],
            'role' => ['required', Rule::in(['outlet_manager', 'tenant_employee'])],
            'outlet_id' => [
                'required',
                'uuid',
                Rule::exists('outlets', 'id')
                    ->where('tenant_id', $tenantId)
                    ->where('is_active', true)
                    ->whereNull('deleted_at'),
            ],
        ], [
            'name.required' => __('Nama wajib diisi.'),
            'username.required' => __('Username wajib diisi.'),
            'username.regex' => __('Username hanya boleh berisi huruf kecil, angka, garis bawah, dan tanda hubung.'),
            'username.unique' => __('Username sudah digunakan.'),
            'email.email' => __('Masukkan alamat email yang valid.'),
            'email.unique' => __('Email sudah digunakan.'),
            'role.required' => __('Peran wajib dipilih.'),
            'role.in' => __('Peran yang dipilih tidak valid.'),
            'outlet_id.required' => __('Outlet wajib dipilih untuk peran ini.'),
            'outlet_id.exists' => __('Outlet tidak ditemukan, tidak aktif, atau bukan milik tenant Anda.'),
        ]);

        $defaultPassword = config('kantin.default_staff_password');
        if (! is_string($defaultPassword) || trim($defaultPassword) === '') {
            return redirect()
                ->route('tenant.staff')
                ->withInput()
                ->with('error', __('Password default pegawai belum diatur di pengaturan aplikasi (DEFAULT_STAFF_PASSWORD).'));
        }

        $user = User::query()->create([
            'name' => $validated['name'],
            'username' => $validated['username'],
            'email' => $validated['email'] ?: null,
            'role' => $validated['role'],
            'tenant_id' => $tenantId,
            'outlet_id' => $validated['outlet_id'],
            'password' => $defaultPassword,
            'is_active' => true,
        ]);

        app(ActivityLogger::class)->log(
            activity: 'user.created',
            description: 'Kepala Tenant berhasil menambahkan akun staf dari dashboard.',
            subject: $user,
            properties: ['new' => $user->only(['name', 'username', 'email', 'role', 'tenant_id', 'outlet_id', 'is_active'])],
        );

        return redirect()
            ->route('tenant.staff')
            ->with('success', __('Akun :name berhasil ditambahkan.', ['name' => $user->name]));
    }

    /**
     * Perbarui data akun staf milik tenant.
     */
    public function updateStaff(Request $request, string $staff): RedirectResponse|Response
    {
        $tenantId = $this->resolveTenantId();
        if (! $tenantId) {
            return $this->unassignedResponse();
        }

        $outletIds = Outlet::query()->where('tenant_id', $tenantId)->pluck('id')->all();
        $record = $this->findTenantStaff($staff, $tenantId, $outletIds);

        if (! $record) {
            return redirect()->route('tenant.staff')->with('warning', __('Akun staf tidak ditemukan atau bukan milik tenant Anda.'));
        }

        if ($record->is_protected) {
            return redirect()->route('tenant.staff')->with('warning', __('Akun yang dilindungi tidak dapat diubah.'));
        }

        if (! $record->is_active) {
            return redirect()->route('tenant.staff')->with('warning', __('Aktifkan akun terlebih dahulu sebelum mengubah data.'));
        }

        $allowedRoles = ['outlet_manager', 'tenant_employee'];
        if ($record->role === 'canteen_manager') {
            $allowedRoles[] = 'canteen_manager';
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => ['required', 'string', 'regex:/^[a-z0-9_-]+$/', 'max:50', Rule::unique('users', 'username')->ignore($record->id)],
            'email' => ['nullable', 'email', 'max:255', Rule::unique('users', 'email')->ignore($record->id)],
            'role' => ['required', Rule::in($allowedRoles)],
            'outlet_id' => [
                'required',
                'uuid',
                Rule::exists('outlets', 'id')
                    ->where('tenant_id', $tenantId)
                    ->where('is_active', true)
                    ->whereNull('deleted_at'),
            ],
        ], [
            'name.required' => __('Nama wajib diisi.'),
            'username.required' => __('Username wajib diisi.'),
            'username.regex' => __('Username hanya boleh berisi huruf kecil, angka, garis bawah, dan tanda hubung.'),
            'username.unique' => __('Username sudah digunakan.'),
            'email.email' => __('Masukkan alamat email yang valid.'),
            'email.unique' => __('Email sudah digunakan.'),
            'role.required' => __('Peran wajib dipilih.'),
            'role.in' => __('Peran yang dipilih tidak valid.'),
            'outlet_id.required' => __('Outlet wajib dipilih untuk peran ini.'),
            'outlet_id.exists' => __('Outlet tidak ditemukan, tidak aktif, atau bukan milik tenant Anda.'),
        ]);

        $record->fill([
            'name' => $validated['name'],
            'username' => $validated['username'],
            'email' => $validated['email'] ?: null,
            'role' => $validated['role'],
            'tenant_id' => $tenantId,
            'outlet_id' => $validated['outlet_id'],
        ]);
        $record->save();

        $changedAttributes = array_intersect_key(
            $record->getChanges(),
            array_flip(['name', 'username', 'email', 'role', 'tenant_id', 'outlet_id']),
        );

        if ($changedAttributes !== []) {
            app(ActivityLogger::class)->log(
                activity: 'user.updated',
                description: 'Kepala Tenant berhasil memperbarui akun staf dari dashboard.',
                subject: $record,
                properties: ['new' => $changedAttributes],
            );
        }

        return redirect()
            ->route('tenant.staff')
            ->with('success', __('Data akun :name berhasil diperbarui.', ['name' => $record->name]));
    }

    /**
     * Aktifkan / nonaktifkan akun staf milik tenant.
     */
    public function toggleStaffStatus(string $staff): RedirectResponse|Response
    {
        $tenantId = $this->resolveTenantId();
        if (! $tenantId) {
            return $this->unassignedResponse();
        }

        $outletIds = Outlet::query()->where('tenant_id', $tenantId)->pluck('id')->all();
        $record = $this->findTenantStaff($staff, $tenantId, $outletIds);

        if (! $record) {
            return redirect()->route('tenant.staff')->with('warning', __('Akun staf tidak ditemukan atau bukan milik tenant Anda.'));
        }

        if ($record->is_protected || $record->id === auth()->id()) {
            return redirect()->route('tenant.staff')->with('warning', __('Status akun ini tidak dapat diubah.'));
        }

        $oldStatus = $record->is_active;
        $record->is_active = ! $oldStatus;
        $record->save();

        app(ActivityLogger::class)->log(
            activity: 'user.status_changed',
            description: 'Kepala Tenant berhasil mengubah status akun staf dari dashboard.',
            subject: $record,
            properties: [
                'old' => ['is_active' => $oldStatus],
                'new' => ['is_active' => $record->is_active],
            ],
        );

        $message = $record->is_active
            ? __('Akun :name berhasil diaktifkan kembali.', ['name' => $record->name])
            : __('Akun :name berhasil dinonaktifkan.', ['name' => $record->name]);

        return redirect()->route('tenant.staff')->with('success', $message);
    }

    /**
     * Hapus sementara (soft delete) akun staf yang sudah dinonaktifkan.
     */
    public function destroyStaff(string $staff): RedirectResponse|Response
    {
        $tenantId = $this->resolveTenantId();
        if (! $tenantId) {
            return $this->unassignedResponse();
        }

        $outletIds = Outlet::query()->where('tenant_id', $tenantId)->pluck('id')->all();
        $record = $this->findTenantStaff($staff, $tenantId, $outletIds);

        if (! $record) {
            return redirect()->route('tenant.staff')->with('warning', __('Akun staf tidak ditemukan atau bukan milik tenant Anda.'));
        }

        if ($record->is_protected || $record->id === auth()->id()) {
            return redirect()->route('tenant.staff')->with('warning', __('Akun ini tidak dapat dihapus.'));
        }

        if ($record->is_active) {
            return redirect()->route('tenant.staff')->with('warning', __('Nonaktifkan akun terlebih dahulu sebelum menghapus.'));
        }

        $deletedSnapshot = $record->only(['name', 'username', 'email', 'role', 'tenant_id', 'outlet_id', 'is_active']);
        $record->delete();

        app(ActivityLogger::class)->log(
            activity: 'user.deleted',
            description: 'Kepala Tenant berhasil menghapus akun staf dari dashboard.',
            subject: $record,
            properties: ['deleted' => $deletedSnapshot],
        );

        return redirect()
            ->route('tenant.staff')
            ->with('success', __('Akun :name berhasil dihapus.', ['name' => $record->name]));
    }

    /**
     * Pulihkan akun staf yang telah dihapus sementara.
     */
    public function restoreStaff(string $staff): RedirectResponse|Response
    {
        $tenantId = $this->resolveTenantId();
        if (! $tenantId) {
            return $this->unassignedResponse();
        }

        $outletIds = Outlet::query()->where('tenant_id', $tenantId)->pluck('id')->all();
        $record = $this->findTenantStaff($staff, $tenantId, $outletIds, onlyTrashed: true);

        if (! $record) {
            return redirect()->route('tenant.staff', ['trashed' => 1])->with('warning', __('Akun staf terhapus tidak ditemukan.'));
        }

        $record->restore();

        app(ActivityLogger::class)->log(
            activity: 'user.restored',
            description: 'Kepala Tenant berhasil memulihkan akun staf dari dashboard.',
            subject: $record,
        );

        return redirect()
            ->route('tenant.staff', ['trashed' => 1])
            ->with('success', __('Akun :name berhasil dipulihkan.', ['name' => $record->name]));
    }

    /**
     * Hapus permanen akun staf yang sudah berada di daftar terhapus.
     */
    public function forceDeleteStaff(string $staff): RedirectResponse|Response
    {
        $tenantId = $this->resolveTenantId();
        if (! $tenantId) {
            return $this->unassignedResponse();
        }

        $outletIds = Outlet::query()->where('tenant_id', $tenantId)->pluck('id')->all();
        $record = $this->findTenantStaff($staff, $tenantId, $outletIds, onlyTrashed: true);

        if (! $record) {
            return redirect()->route('tenant.staff', ['trashed' => 1])->with('warning', __('Akun staf terhapus tidak ditemukan.'));
        }

        if ($record->is_protected || $record->id === auth()->id()) {
            return redirect()->route('tenant.staff', ['trashed' => 1])->with('warning', __('Akun ini tidak dapat dihapus permanen.'));
        }

        $deletedSnapshot = $record->only(['name', 'username', 'email', 'role', 'tenant_id', 'outlet_id']);
        $name = $record->name;
        $record->forceDelete();

        app(ActivityLogger::class)->log(
            activity: 'user.force_deleted',
            description: 'Kepala Tenant berhasil menghapus permanen akun staf dari dashboard.',
            subject: $record,
            properties: ['deleted' => $deletedSnapshot],
        );

        return redirect()
            ->route('tenant.staff', ['trashed' => 1])
            ->with('success', __('Akun :name berhasil dihapus permanen.', ['name' => $name]));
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
