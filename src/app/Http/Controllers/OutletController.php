<?php

namespace App\Http\Controllers;

use App\DataTables\OutletDataTable;
use App\DataTables\OutletsInactiveDataTable;
use App\DataTables\OutletsRestoreDataTable;
use App\Models\Canteen;
use App\Models\Outlet;
use App\Models\Product;
use App\Models\Tenant;
use App\Models\TenantOrder;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OutletController extends Controller
{
    private function ensureAdministrator(): void
    {
        abort_unless(
            auth()->user()?->isAdministrator(),
            403,
            'Anda tidak memiliki akses ke halaman ini.'
        );
    }

    private function generateOutletCode(): string
    {
        do {
            $code = 'OT-'.str_pad(
                (string) random_int(0, 999999),
                6,
                '0',
                STR_PAD_LEFT
            );
        } while (Outlet::withTrashed()->where('code', $code)->exists());

        return $code;
    }

    private function selectOutlet(Request $request): Outlet
    {
        $validated = $request->validate([
            'outlet_id' => ['required', 'uuid', 'exists:outlets,id'],
        ]);

        return Outlet::findOrFail($validated['outlet_id']);
    }

    private function selectedOutlet(): Outlet
    {
        $outletId = session('outlets.selected_outlet_id');
        abort_unless($outletId, 404, 'Outlet belum dipilih.');

        return Outlet::findOrFail($outletId);
    }

    private function activeTenants(?Outlet $outlet = null): Collection
    {
        $tenants = Tenant::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        if ($outlet) {
            $currentTenant = Tenant::withTrashed()->find($outlet->tenant_id);

            if ($currentTenant && ! $tenants->contains('id', $currentTenant->id)) {
                $tenants->prepend($currentTenant);
            }
        }

        return $tenants;
    }

    private function activeCanteens(?Outlet $outlet = null): Collection
    {
        $canteens = Canteen::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        if ($outlet && $outlet->canteen_id) {
            $currentCanteen = Canteen::withTrashed()->find($outlet->canteen_id);

            if ($currentCanteen && ! $canteens->contains('id', $currentCanteen->id)) {
                $canteens->prepend($currentCanteen);
            }
        }

        return $canteens;
    }

    private function canUseTenant(string $tenantId, ?Outlet $outlet = null): bool
    {
        $tenant = Tenant::withTrashed()->find($tenantId);

        if (! $tenant) {
            return false;
        }

        if ($outlet && $outlet->tenant_id === $tenant->id) {
            return true;
        }

        return ! $tenant->trashed() && $tenant->is_active;
    }

    private function canUseCanteen(?string $canteenId, ?Outlet $outlet = null): bool
    {
        if (! $canteenId) {
            return true;
        }

        $canteen = Canteen::withTrashed()->find($canteenId);

        if (! $canteen) {
            return false;
        }

        if ($outlet && $outlet->canteen_id === $canteen->id) {
            return true;
        }

        return ! $canteen->trashed() && $canteen->is_active;
    }

    public function index(OutletDataTable $dataTable): mixed
    {
        $this->ensureAdministrator();

        return $dataTable->render('outlets.index');
    }

    public function inactive(OutletsInactiveDataTable $dataTable): mixed
    {
        $this->ensureAdministrator();

        return $dataTable->render('outlets.inactive');
    }

    public function trash(OutletsRestoreDataTable $dataTable): mixed
    {
        $this->ensureAdministrator();

        return $dataTable->render('outlets.trash');
    }

    public function create(): View
    {
        $this->ensureAdministrator();
        $tenants = $this->activeTenants();
        $canteens = $this->activeCanteens();

        return view('outlets.create', compact('tenants', 'canteens'));
    }

    public function store(Request $request): RedirectResponse
    {
        $this->ensureAdministrator();

        $validated = $request->validate([
            'tenant_id' => ['required', 'uuid', 'exists:tenants,id'],
            'canteen_id' => ['nullable', 'uuid', 'exists:canteens,id'],
            'name' => ['required', 'string', 'max:255'],
            'location' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'description' => ['nullable', 'string'],
        ]);

        if (! $this->canUseTenant($validated['tenant_id'])) {
            return back()->withInput()->withErrors([
                'tenant_id' => 'Pilih tenant yang masih aktif.',
            ]);
        }

        if (! $this->canUseCanteen($validated['canteen_id'] ?? null)) {
            return back()->withInput()->withErrors([
                'canteen_id' => 'Pilih kantin yang masih aktif.',
            ]);
        }

        $validated['code'] = $this->generateOutletCode();
        $validated['is_active'] = true;

        Outlet::create($validated);

        return redirect()
            ->route('outlets.index')
            ->with('success', 'Outlet berhasil ditambahkan.');
    }

    public function selectDetail(Request $request): RedirectResponse
    {
        $this->ensureAdministrator();
        $outlet = $this->selectOutlet($request);
        session()->put('outlets.selected_outlet_id', $outlet->id);

        return redirect()->route('outlets.show');
    }

    public function show(): View
    {
        $this->ensureAdministrator();
        $outlet = $this->selectedOutlet()->load([
            'tenant' => fn (Builder $query) => $query->withTrashed(),
            'canteen' => fn (Builder $query) => $query->withTrashed(),
        ]);
        $outlet->loadCount(['users', 'products']);

        return view('outlets.show', compact('outlet'));
    }

    public function selectEdit(Request $request): RedirectResponse
    {
        $this->ensureAdministrator();
        $outlet = $this->selectOutlet($request);
        session()->put('outlets.selected_outlet_id', $outlet->id);

        return redirect()->route('outlets.edit');
    }

    public function edit(): View
    {
        $this->ensureAdministrator();
        $outlet = $this->selectedOutlet();
        $tenants = $this->activeTenants($outlet);
        $canteens = $this->activeCanteens($outlet);

        return view('outlets.edit', compact('outlet', 'tenants', 'canteens'));
    }

    public function update(Request $request): RedirectResponse
    {
        $this->ensureAdministrator();
        $outlet = $this->selectedOutlet();

        $validated = $request->validate([
            'tenant_id' => ['required', 'uuid', 'exists:tenants,id'],
            'canteen_id' => ['nullable', 'uuid', 'exists:canteens,id'],
            'name' => ['required', 'string', 'max:255'],
            'location' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:255'],
            'description' => ['nullable', 'string'],
        ]);

        if (! $this->canUseTenant($validated['tenant_id'], $outlet)) {
            return back()->withInput()->withErrors([
                'tenant_id' => 'Pilih tenant yang masih aktif.',
            ]);
        }

        if (! $this->canUseCanteen($validated['canteen_id'] ?? null, $outlet)) {
            return back()->withInput()->withErrors([
                'canteen_id' => 'Pilih kantin yang masih aktif.',
            ]);
        }

        $outlet->update($validated);

        return redirect()
            ->route('outlets.show')
            ->with('success', 'Data outlet berhasil diperbarui.');
    }

    public function toggleStatus(Request $request): RedirectResponse
    {
        $this->ensureAdministrator();
        $outlet = $this->selectOutlet($request);
        $outlet->is_active = ! $outlet->is_active;
        $outlet->save();

        return back()->with(
            'success',
            $outlet->is_active ? 'Outlet berhasil diaktifkan.' : 'Outlet berhasil dinonaktifkan.'
        );
    }

    public function destroy(Request $request): RedirectResponse
    {
        $this->ensureAdministrator();
        $outlet = $this->selectOutlet($request);

        if (
            User::withTrashed()->where('outlet_id', $outlet->id)->exists()
            || Product::withTrashed()->where('outlet_id', $outlet->id)->exists()
            || TenantOrder::where('outlet_id', $outlet->id)->exists()
        ) {
            return back()->with(
                'error',
                'Outlet tidak dapat dihapus karena masih memiliki pegawai, produk, atau riwayat pesanan terkait.'
            );
        }

        $outlet->delete();

        if (session('outlets.selected_outlet_id') === $outlet->id) {
            session()->forget('outlets.selected_outlet_id');
        }

        return redirect()
            ->route('outlets.inactive')
            ->with('success', 'Outlet berhasil dihapus.');
    }

    public function restore(Request $request): RedirectResponse
    {
        $this->ensureAdministrator();

        $validated = $request->validate([
            'outlet_id' => ['required', 'uuid', 'exists:outlets,id'],
        ]);

        $outlet = Outlet::onlyTrashed()->findOrFail($validated['outlet_id']);
        $outlet->is_active = false;
        $outlet->restore();

        return redirect()
            ->route('outlets.trash')
            ->with('success', 'Outlet berhasil dipulihkan dan berstatus nonaktif.');
    }

    public function forceDelete(Request $request): RedirectResponse
    {
        $this->ensureAdministrator();

        $validated = $request->validate([
            'outlet_id' => ['required', 'uuid', 'exists:outlets,id'],
        ]);

        $outlet = Outlet::onlyTrashed()->findOrFail($validated['outlet_id']);

        $hasRelatedData = User::withTrashed()->where('outlet_id', $outlet->id)->exists()
            || Product::withTrashed()->where('outlet_id', $outlet->id)->exists()
            || TenantOrder::where('outlet_id', $outlet->id)->exists();

        if ($hasRelatedData) {
            return redirect()
                ->route('outlets.trash')
                ->with('error', 'Outlet tidak dapat dihapus permanen karena masih memiliki pegawai, produk, atau riwayat pesanan.');
        }

        $outlet->forceDelete();

        if (session('outlets.selected_outlet_id') === $outlet->id) {
            session()->forget('outlets.selected_outlet_id');
        }

        return redirect()
            ->route('outlets.trash')
            ->with('success', 'Outlet berhasil dihapus permanen.');
    }
}
