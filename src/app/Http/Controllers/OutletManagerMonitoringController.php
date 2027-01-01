<?php

namespace App\Http\Controllers;

use App\Models\Outlet;
use App\Models\Product;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;

class OutletManagerMonitoringController extends Controller
{
    private function unassignedResponse(): Response
    {
        return response()->view('dashboard.unassigned', [
            'roleLabel' => __('Kepala Operasional Outlet'),
            'message' => __('Akun Kepala Operasional Outlet belum terhubung dengan outlet. Silakan hubungi administrator untuk memilih Outlet pada menu Manajemen Pengguna.'),
        ], 403);
    }

    private function findOutletEmployee(string $staffId, string $outletId): ?User
    {
        return User::query()
            ->where('id', $staffId)
            ->where('outlet_id', $outletId)
            ->where('role', 'tenant_employee')
            ->first();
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

    /**
     * Menambahkan akun Pegawai Outlet baru pada outlet Kepala Operasional.
     */
    public function storeStaff(Request $request): RedirectResponse|Response
    {
        $user = auth()->user();

        if (! $user || ! $user->outlet_id) {
            return $this->unassignedResponse();
        }

        $outlet = Outlet::query()->findOrFail($user->outlet_id);

        if (! $outlet->is_active) {
            return back()->with('error', __('Tidak dapat menambah pegawai karena outlet sedang nonaktif.'));
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => [
                'required',
                'string',
                'max:50',
                'alpha_dash',
                Rule::unique('users', 'username'),
            ],
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email'),
            ],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $employee = User::create([
            'name' => $validated['name'],
            'username' => $validated['username'],
            'email' => $validated['email'],
            'password' => $validated['password'],
            'role' => 'tenant_employee',
            'tenant_id' => $outlet->tenant_id,
            'outlet_id' => $outlet->id,
        ]);

        $employee->is_active = true;
        $employee->is_protected = false;
        $employee->save();

        app(ActivityLogger::class)->log(
            activity: 'user.created',
            description: 'Kepala Operasional Outlet berhasil menambahkan akun pegawai dari dashboard.',
            subject: $employee,
            properties: [
                'new' => $employee->only(['name', 'username', 'email', 'role', 'outlet_id', 'is_active']),
            ],
        );

        return redirect()
            ->route('outlet_manager.staff')
            ->with('success', __('Akun pegawai :name berhasil ditambahkan.', ['name' => $employee->name]));
    }

    /**
     * Memperbarui data akun Pegawai Outlet milik outlet Kepala Operasional.
     */
    public function updateStaff(Request $request, string $staff): RedirectResponse|Response
    {
        $user = auth()->user();

        if (! $user || ! $user->outlet_id) {
            return $this->unassignedResponse();
        }

        $record = $this->findOutletEmployee($staff, $user->outlet_id);

        if (! $record) {
            return redirect()
                ->route('outlet_manager.staff')
                ->with('error', __('Akun pegawai tidak ditemukan atau bukan milik outlet Anda.'));
        }

        if ($record->is_protected) {
            return redirect()
                ->route('outlet_manager.staff')
                ->with('error', __('Akun ini dilindungi dan tidak dapat diperbarui.'));
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'username' => [
                'required',
                'string',
                'max:50',
                'alpha_dash',
                Rule::unique('users', 'username')->ignore($record->id),
            ],
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($record->id),
            ],
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
        ]);

        $payload = [
            'name' => $validated['name'],
            'username' => $validated['username'],
            'email' => $validated['email'],
        ];

        if (filled($validated['password'] ?? null)) {
            $payload['password'] = $validated['password'];
        }

        $record->fill($payload);
        $changedAttributes = array_keys($record->getDirty());
        $record->save();

        if (! empty($changedAttributes)) {
            app(ActivityLogger::class)->log(
                activity: 'user.updated',
                description: 'Kepala Operasional Outlet berhasil memperbarui akun pegawai dari dashboard.',
                subject: $record,
                properties: ['changed' => $changedAttributes],
            );
        }

        return redirect()
            ->route('outlet_manager.staff')
            ->with('success', __('Data akun :name berhasil diperbarui.', ['name' => $record->name]));
    }

    /**
     * Mengaktifkan atau menonaktifkan akun Pegawai Outlet (tanpa fungsi hapus).
     */
    public function toggleStaffStatus(string $staff): RedirectResponse|Response
    {
        $user = auth()->user();

        if (! $user || ! $user->outlet_id) {
            return $this->unassignedResponse();
        }

        $record = $this->findOutletEmployee($staff, $user->outlet_id);

        if (! $record) {
            return redirect()
                ->route('outlet_manager.staff')
                ->with('error', __('Akun pegawai tidak ditemukan atau bukan milik outlet Anda.'));
        }

        if ($record->is_protected || $record->id === auth()->id()) {
            return redirect()
                ->route('outlet_manager.staff')
                ->with('error', __('Status akun ini tidak dapat diubah.'));
        }

        $oldStatus = $record->is_active;
        $record->is_active = ! $oldStatus;
        $record->save();

        app(ActivityLogger::class)->log(
            activity: 'user.status_changed',
            description: 'Kepala Operasional Outlet berhasil mengubah status akun pegawai dari dashboard.',
            subject: $record,
            properties: [
                'old' => ['is_active' => $oldStatus],
                'new' => ['is_active' => $record->is_active],
            ],
        );

        $message = $record->is_active
            ? __('Akun :name berhasil diaktifkan kembali.', ['name' => $record->name])
            : __('Akun :name berhasil dinonaktifkan.', ['name' => $record->name]);

        return redirect()
            ->route('outlet_manager.staff')
            ->with('success', $message);
    }
}
