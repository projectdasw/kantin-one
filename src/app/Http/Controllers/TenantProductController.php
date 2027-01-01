<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Outlet;
use App\Models\Product;
use App\Models\Showcase;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class TenantProductController extends Controller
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
     * Mengambil daftar ID outlet (termasuk yang terhapus) yang dapat dikelola penuh.
     */
    private function tenantOutletIds(): array
    {
        $user = auth()->user();

        if (! $user) {
            abort(403, __('Anda tidak memiliki akses untuk mengelola data produk.'));
        }

        if ($user->isTenant() && $user->tenant_id) {
            return Outlet::withTrashed()
                ->where('tenant_id', $user->tenant_id)
                ->pluck('id')
                ->all();
        }

        if ($user->isOutletManager() && $user->outlet_id) {
            return [$user->outlet_id];
        }

        abort(403, __('Hanya Kepala Tenant dan Kepala Operasional yang dapat mengelola data produk.'));
    }

    /**
     * Menampilkan daftar produk operasional berdasarkan hak akses pengguna.
     */
    public function index(Request $request): View
    {
        $user = auth()->user();
        $isTenant = $user && ($user->isTenant() || $user->isOutletManager());
        $outletIds = $isTenant ? $this->tenantOutletIds() : $this->accessibleOutletIds();

        if (empty($outletIds)) {
            abort(403, __('Akun tidak terhubung dengan outlet atau tenant.'));
        }

        $outlets = Outlet::query()
            ->whereIn('id', $outletIds)
            ->orderBy('name')
            ->get(['id', 'name', 'is_active']);

        $activeOutlets = $outlets->where('is_active', true)->values();

        $selectedOutletId = $request->string('outlet_id')->toString();
        if ($selectedOutletId !== '' && ! in_array($selectedOutletId, $outletIds, true)) {
            $selectedOutletId = '';
        }
        if ($selectedOutletId === '' && $activeOutlets->count() === 1) {
            $selectedOutletId = (string) $activeOutlets->first()->id;
        }

        $scopedOutletIds = $selectedOutletId !== '' ? [$selectedOutletId] : $outletIds;

        $statsQuery = Product::query()->whereIn('outlet_id', $scopedOutletIds);
        $totalProducts = (clone $statsQuery)->count();
        $availableProducts = (clone $statsQuery)->where('is_active', true)->count();
        $unavailableProducts = (clone $statsQuery)->where('is_active', false)->count();
        $deletedProducts = $isTenant
            ? Product::onlyTrashed()->whereIn('outlet_id', $scopedOutletIds)->count()
            : 0;

        $search = trim((string) $request->input('search', ''));
        $status = (string) $request->input('status', 'all');
        if ($status === 'deleted' && ! $isTenant) {
            $status = 'all';
        }
        $categoryId = (string) $request->input('category_id', '');
        $showcaseId = (string) $request->input('showcase_id', '');

        $productsQuery = ($status === 'deleted' ? Product::onlyTrashed() : Product::query())
            ->with(['outlet.canteen', 'category', 'showcase'])
            ->withCount('orderItems')
            ->whereIn('outlet_id', $scopedOutletIds);

        if ($search !== '') {
            $productsQuery->where(function ($query) use ($search) {
                $query->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%");
            });
        }

        if ($status === 'available') {
            $productsQuery->where('is_active', true);
        } elseif ($status === 'unavailable') {
            $productsQuery->where('is_active', false);
        }

        if ($categoryId !== '') {
            $productsQuery->where('category_id', $categoryId);
        }

        if ($showcaseId !== '') {
            $productsQuery->where('showcase_id', $showcaseId);
        }

        $products = $productsQuery
            ->orderBy('name')
            ->paginate(20)
            ->withQueryString();

        $categories = Category::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name']);

        $showcases = Showcase::query()
            ->where('is_active', true)
            ->orderBy('name')
            ->get(['id', 'name']);

        $defaultProductCode = $isTenant ? Product::generateCode() : null;

        return view('dashboard.tenant.products.index', compact(
            'products',
            'outlets',
            'activeOutlets',
            'categories',
            'showcases',
            'totalProducts',
            'availableProducts',
            'unavailableProducts',
            'deletedProducts',
            'search',
            'status',
            'categoryId',
            'showcaseId',
            'selectedOutletId',
            'isTenant',
            'defaultProductCode'
        ));
    }

    /**
     * Menyimpan produk/menu baru milik tenant.
     */
    public function store(Request $request): RedirectResponse
    {
        $outletIds = $this->tenantOutletIds();

        if ($request->input('creation_mode') === 'multiple') {
            $validated = $request->validate([
                'outlet_id' => [
                    'required',
                    'uuid',
                    Rule::in($outletIds),
                    Rule::exists('outlets', 'id')->where(fn ($query) => $query->where('is_active', true)->whereNull('deleted_at')),
                ],
                'items' => ['required', 'array', 'min:1', 'max:50'],
                'items.*.name' => ['required', 'string', 'max:255'],
                'items.*.price' => ['required', 'numeric', 'min:0.01'],
                'items.*.category_id' => [
                    'nullable',
                    'uuid',
                    Rule::exists('categories', 'id')->where(fn ($query) => $query->where('is_active', true)->whereNull('deleted_at')),
                ],
                'items.*.showcase_id' => [
                    'nullable',
                    'uuid',
                    Rule::exists('showcases', 'id')->where(fn ($query) => $query->where('is_active', true)->whereNull('deleted_at')),
                ],
                'items.*.description' => ['nullable', 'string'],
                'items.*.image' => ['nullable', 'image', 'max:2048'],
            ]);

            $uploadedPaths = [];

            try {
                $createdCount = DB::transaction(function () use ($request, $validated, &$uploadedPaths): int {
                    $count = 0;

                    foreach ($validated['items'] as $index => $item) {
                        $imagePath = null;
                        if ($request->hasFile("items.{$index}.image")) {
                            $imagePath = $request->file("items.{$index}.image")->store('products', 'public');
                            $uploadedPaths[] = $imagePath;
                        }

                        Product::create([
                            'code' => Product::generateCode(),
                            'outlet_id' => $validated['outlet_id'],
                            'category_id' => $item['category_id'] ?? null,
                            'showcase_id' => $item['showcase_id'] ?? null,
                            'name' => $item['name'],
                            'price' => $item['price'],
                            'description' => $item['description'] ?? null,
                            'image' => $imagePath,
                            'is_active' => true,
                        ]);

                        $count++;
                    }

                    return $count;
                });
            } catch (\Throwable $e) {
                if (! empty($uploadedPaths)) {
                    Storage::disk('public')->delete($uploadedPaths);
                }

                throw $e;
            }

            return back()->with('success', __(':count menu berhasil ditambahkan.', ['count' => $createdCount]));
        }

        $validated = $request->validate([
            'code' => [
                'nullable',
                'string',
                'max:30',
                Rule::unique('products', 'code'),
            ],
            'outlet_id' => [
                'required',
                'uuid',
                Rule::in($outletIds),
                Rule::exists('outlets', 'id')->where(fn ($query) => $query->where('is_active', true)->whereNull('deleted_at')),
            ],
            'category_id' => [
                'nullable',
                'uuid',
                Rule::exists('categories', 'id')->where(fn ($query) => $query->where('is_active', true)->whereNull('deleted_at')),
            ],
            'showcase_id' => [
                'nullable',
                'uuid',
                Rule::exists('showcases', 'id')->where(fn ($query) => $query->where('is_active', true)->whereNull('deleted_at')),
            ],
            'name' => ['required', 'string', 'max:255'],
            'price' => ['required', 'numeric', 'min:0.01'],
            'description' => ['nullable', 'string'],
            'image' => ['nullable', 'image', 'max:2048'],
        ]);

        $imagePath = null;
        if ($request->hasFile('image')) {
            $imagePath = $request->file('image')->store('products', 'public');
        }

        $product = Product::create([
            'code' => filled($validated['code'] ?? null) ? trim($validated['code']) : Product::generateCode(),
            'outlet_id' => $validated['outlet_id'],
            'category_id' => $validated['category_id'] ?? null,
            'showcase_id' => $validated['showcase_id'] ?? null,
            'name' => $validated['name'],
            'price' => $validated['price'],
            'description' => $validated['description'] ?? null,
            'image' => $imagePath,
            'is_active' => true,
        ]);

        return back()->with('success', __('Menu :name berhasil ditambahkan.', ['name' => $product->name]));
    }

    /**
     * Memperbarui data produk/menu milik tenant.
     */
    public function update(Request $request, Product $product): RedirectResponse
    {
        $outletIds = $this->tenantOutletIds();

        if (! in_array($product->outlet_id, $outletIds, true)) {
            abort(403, __('Anda tidak memiliki akses ke produk ini.'));
        }

        if ($product->trashed() || ! $product->is_active) {
            return back()->with('error', __('Hanya menu aktif yang dapat diedit. Aktifkan menu terlebih dahulu.'));
        }

        $validated = $request->validate([
            'outlet_id' => [
                'required',
                'uuid',
                Rule::in($outletIds),
                Rule::exists('outlets', 'id')->where(fn ($query) => $query->where('is_active', true)->whereNull('deleted_at')),
            ],
            'category_id' => [
                'nullable',
                'uuid',
                Rule::exists('categories', 'id')->where(fn ($query) => $query->whereNull('deleted_at')->where(function ($q) use ($product) {
                    $q->where('is_active', true)->orWhere('id', $product->category_id);
                })),
            ],
            'showcase_id' => [
                'nullable',
                'uuid',
                Rule::exists('showcases', 'id')->where(fn ($query) => $query->whereNull('deleted_at')->where(function ($q) use ($product) {
                    $q->where('is_active', true)->orWhere('id', $product->showcase_id);
                })),
            ],
            'name' => ['required', 'string', 'max:255'],
            'price' => ['required', 'numeric', 'min:0.01'],
            'description' => ['nullable', 'string'],
            'image' => ['nullable', 'image', 'max:2048'],
            'remove_image' => ['nullable', 'boolean'],
        ]);

        $imagePath = $product->image;

        if ($request->boolean('remove_image') && $imagePath) {
            Storage::disk('public')->delete($imagePath);
            $imagePath = null;
        }

        if ($request->hasFile('image')) {
            if ($imagePath) {
                Storage::disk('public')->delete($imagePath);
            }
            $imagePath = $request->file('image')->store('products', 'public');
        }

        $product->update([
            'outlet_id' => $validated['outlet_id'],
            'category_id' => $validated['category_id'] ?? null,
            'showcase_id' => $validated['showcase_id'] ?? null,
            'name' => $validated['name'],
            'price' => $validated['price'],
            'description' => $validated['description'] ?? null,
            'image' => $imagePath,
        ]);

        return back()->with('success', __('Menu :name berhasil diperbarui.', ['name' => $product->name]));
    }

    /**
     * Mengubah status ketersediaan (aktif/nonaktif) produk.
     */
    public function toggleAvailability(Product $product): RedirectResponse
    {
        $outletIds = $this->accessibleOutletIds();

        if (empty($outletIds) || ! in_array($product->outlet_id, $outletIds, true)) {
            abort(403, __('Anda tidak memiliki akses ke produk ini.'));
        }

        $nextStatus = ! $product->is_active;

        if ($nextStatus && (! $product->outlet || $product->outlet->trashed() || ! $product->outlet->is_active)) {
            return back()->with('error', __('Gagal mengaktifkan menu. Outlet induk sedang nonaktif atau sudah dihapus.'));
        }

        $product->update([
            'is_active' => $nextStatus,
        ]);

        return back()->with(
            'success',
            $nextStatus
                ? __('Menu :name sekarang tersedia.', ['name' => $product->name])
                : __('Menu :name dinonaktifkan.', ['name' => $product->name])
        );
    }

    /**
     * Menghapus sementara (soft delete) produk nonaktif milik tenant.
     */
    public function destroy(Product $product): RedirectResponse
    {
        $outletIds = $this->tenantOutletIds();

        if (! in_array($product->outlet_id, $outletIds, true)) {
            abort(403, __('Anda tidak memiliki akses ke produk ini.'));
        }

        if ($product->is_active) {
            return back()->with('error', __('Nonaktifkan menu terlebih dahulu sebelum menghapus.'));
        }

        $name = $product->name;
        $product->delete();

        return back()->with('success', __('Menu :name dipindahkan ke tab Pemulihan.', ['name' => $name]));
    }

    /**
     * Memulihkan produk yang dihapus sementara (kembali dalam status nonaktif).
     */
    public function restore(string $product): RedirectResponse
    {
        $outletIds = $this->tenantOutletIds();

        $record = Product::onlyTrashed()
            ->with('outlet')
            ->whereIn('outlet_id', $outletIds)
            ->findOrFail($product);

        if (! $record->outlet || $record->outlet->trashed() || ! $record->outlet->is_active) {
            return back()->with('error', __('Gagal memulihkan menu. Outlet induk sedang nonaktif atau sudah dihapus.'));
        }

        $record->is_active = false;
        $record->restore();

        return back()->with('success', __('Menu :name berhasil dipulihkan (status nonaktif).', ['name' => $record->name]));
    }

    /**
     * Menghapus permanen produk terhapus yang belum memiliki riwayat pesanan.
     */
    public function forceDelete(string $product): RedirectResponse
    {
        $outletIds = $this->tenantOutletIds();

        $record = Product::onlyTrashed()
            ->whereIn('outlet_id', $outletIds)
            ->findOrFail($product);

        if ($record->hasRelatedRecords()) {
            return back()->with('error', __('Menu :name sudah memiliki riwayat pesanan sehingga tidak dapat dihapus permanen.', ['name' => $record->name]));
        }

        $name = $record->name;
        $image = $record->image;
        $record->forceDelete();

        if ($image) {
            Storage::disk('public')->delete($image);
        }

        return back()->with('success', __('Menu :name berhasil dihapus permanen.', ['name' => $name]));
    }
}
