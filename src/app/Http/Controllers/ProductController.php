<?php

namespace App\Http\Controllers;

use App\DataTables\ProductDataTable;
use App\DataTables\ProductsInactiveDataTable;
use App\DataTables\ProductsRestoreDataTable;
use App\Models\Outlet;
use App\Models\Product;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class ProductController extends Controller
{
    /* Authorization */
    /* -------------------------------------------------------------------------- */

    private function currentUser()
    {
        return auth()->user();
    }

    private function ensureTenantAccess(): void
    {
        $user = $this->currentUser();

        abort_unless(
            $user && (
                $user->isAdministrator() ||
                $user->isTenant() ||
                $user->role === 'tenant_employee'
            ),
            403,
            'Anda tidak memiliki akses ke halaman ini.'
        );

        if (! $user->isAdministrator()) {
            abort_unless(
                $user->outlet_id || $user->tenant_id,
                403,
                'Akun Anda belum terhubung dengan outlet atau tenant.'
            );
        }
    }

    private function ensureTenantManager(): void
    {
        $user = $this->currentUser();

        abort_unless(
            $user && (
                $user->isAdministrator() ||
                $user->isTenant()
            ),
            403,
            'Anda tidak memiliki akses untuk mengelola produk.'
        );
    }

    /* -------------------------------------------------------------------------- */

    /* Helper */
    /* -------------------------------------------------------------------------- */

    private function generateProductCode(): string
    {
        do {
            $code = 'PR-'.str_pad(
                (string) random_int(0, 999999),
                6,
                '0',
                STR_PAD_LEFT
            );
        } while (Product::where('code', $code)->exists());

        return $code;
    }

    private function accessibleOutletIds(): array
    {
        $user = $this->currentUser();

        if ($user->outlet_id) {
            return [$user->outlet_id];
        }

        if (! $user->tenant_id) {
            return [];
        }

        return Outlet::query()
            ->where('tenant_id', $user->tenant_id)
            ->pluck('id')
            ->all();
    }

    private function productQuery()
    {
        $user = $this->currentUser();

        $query = Product::query()->with(['outlet.tenant']);

        // Tenant/pegawai hanya dapat mengakses produk pada outlet miliknya.
        if (! $user->isAdministrator()) {
            $query->whereIn('outlet_id', $this->accessibleOutletIds());
        }

        return $query;
    }

    private function selectProduct(Request $request): Product
    {
        $validated = $request->validate([
            'product_id' => [
                'required',
                'uuid',
                'exists:products,id',
            ],
        ]);

        return $this->productQuery()
            ->findOrFail($validated['product_id']);
    }

    private function selectedProduct(): Product
    {
        $productId = session('products.selected_product_id');

        abort_unless($productId, 404, 'Produk belum dipilih.');

        return $this->productQuery()->findOrFail($productId);
    }

    private function tenantOptions()
    {
        $query = Outlet::query()->orderBy('name');

        if (! $this->currentUser()->isAdministrator()) {
            $query->whereIn('id', $this->accessibleOutletIds());
        }

        return $query->get(['id', 'code', 'name']);
    }

    /* -------------------------------------------------------------------------- */

    /* Master & Inactive Products */
    /* -------------------------------------------------------------------------- */

    public function index(ProductDataTable $dataTable): mixed
    {
        $this->ensureTenantAccess();

        $tenants = $this->currentUser()->isAdministrator()
            ? $this->tenantOptions()
            : collect();

        return $dataTable->render('products.index', compact('tenants'));
    }

    public function inactive(ProductsInactiveDataTable $dataTable): mixed
    {
        $this->ensureTenantAccess();

        return $dataTable->render('products.inactive');
    }

    /* -------------------------------------------------------------------------- */

    /* Create Product */
    /* -------------------------------------------------------------------------- */

    public function create()
    {
        $this->ensureTenantManager();

        $user = $this->currentUser();

        $tenants = $user->isAdministrator()
            ? $this->tenantOptions()
            : collect();

        return view('products.create', compact('tenants'));
    }

    public function store(Request $request)
    {
        $this->ensureTenantManager();

        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'price' => ['required', 'numeric', 'min:0.01'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];

        if (auth()->user()->isAdministrator()) {
            $rules['outlet_id'] = ['nullable', 'uuid', 'exists:outlets,id'];
            $rules['tenant_id'] = ['nullable', 'uuid', 'exists:outlets,id'];
        }

        $validated = $request->validate($rules);

        $outletId = auth()->user()->isAdministrator()
            ? ($validated['outlet_id'] ?? $validated['tenant_id'] ?? null)
            : (auth()->user()->outlet_id ?? ($this->accessibleOutletIds()[0] ?? null));

        abort_unless($outletId, 422, 'Outlet wajib dipilih.');

        $imagePath = $request->hasFile('image')
            ? $request->file('image')->store('products', 'public')
            : null;

        Product::create([
            'outlet_id' => $outletId,
            'code' => $this->generateProductCode(),
            'name' => $validated['name'],
            'description' => $validated['description'] ?? null,
            'price' => $validated['price'],
            'image' => $imagePath,
            'is_active' => true,
        ]);

        return redirect()
            ->route('products.index')
            ->with('success', 'Produk berhasil ditambahkan.');
    }

    /* -------------------------------------------------------------------------- */

    /* Product Detail */
    /* -------------------------------------------------------------------------- */

    public function selectDetail(Request $request)
    {
        $this->ensureTenantAccess();

        $product = $this->selectProduct($request);

        session()->put('products.selected_product_id', $product->id);

        return redirect()->route('products.show');
    }

    public function show()
    {
        $this->ensureTenantAccess();

        $product = $this->selectedProduct();

        $product->load(['outlet.tenant']);

        return view('products.show', compact('product'));
    }

    /* -------------------------------------------------------------------------- */

    /* Edit Product */
    /* -------------------------------------------------------------------------- */

    public function selectEdit(Request $request)
    {
        $this->ensureTenantManager();

        $product = $this->selectProduct($request);

        session()->put('products.selected_product_id', $product->id);

        return redirect()->route('products.edit');
    }

    public function edit()
    {
        $this->ensureTenantManager();

        $product = $this->selectedProduct();

        $tenants = auth()->user()->isAdministrator()
            ? $this->tenantOptions()
            : collect();

        return view('products.edit', compact('product', 'tenants'));
    }

    public function update(Request $request)
    {
        $this->ensureTenantManager();

        $product = $this->selectedProduct();

        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'price' => ['required', 'numeric', 'min:0.01'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];

        if (auth()->user()->isAdministrator()) {
            $rules['outlet_id'] = ['nullable', 'uuid', 'exists:outlets,id'];
            $rules['tenant_id'] = ['nullable', 'uuid', 'exists:outlets,id'];
        }

        $validated = $request->validate($rules);

        $oldImage = $product->image;
        $newImage = null;

        if ($request->hasFile('image')) {
            $newImage = $request->file('image')->store('products', 'public');
        }

        $outletId = auth()->user()->isAdministrator()
            ? ($validated['outlet_id'] ?? $validated['tenant_id'] ?? $product->outlet_id)
            : $product->outlet_id;

        try {
            $product->update([
                'outlet_id' => $outletId,
                'name' => $validated['name'],
                'description' => $validated['description'] ?? null,
                'price' => $validated['price'],
                'image' => $newImage ?? $oldImage,
            ]);

            // Hapus foto lama setelah perubahan berhasil disimpan.
            if ($newImage && $oldImage) {
                Storage::disk('public')->delete($oldImage);
            }
        } catch (\Throwable $e) {
            // Bersihkan foto baru jika proses penyimpanan gagal.
            if ($newImage) {
                Storage::disk('public')->delete($newImage);
            }

            throw $e;
        }

        return redirect()
            ->route('products.index')
            ->with('success', 'Produk berhasil diperbarui.');
    }

    /* -------------------------------------------------------------------------- */

    /* Product Availability */
    /* -------------------------------------------------------------------------- */

    public function toggleStatus(Request $request)
    {
        $this->ensureTenantAccess();

        $request->validate([
            'product_id' => ['required', 'uuid'],
        ]);

        $product = $this->productQuery()
            ->where('id', $request->product_id)
            ->firstOrFail();

        $product->update([
            'is_active' => ! $product->is_active,
        ]);

        return back()
            ->with(
                'success',
                $product->is_active
                    ? 'Produk berhasil diaktifkan dan tersedia untuk dijual.'
                    : 'Produk berhasil dinonaktifkan dan tidak tersedia untuk dijual.'
            );
    }

    /* -------------------------------------------------------------------------- */

    /* Soft Delete */
    /* -------------------------------------------------------------------------- */

    public function destroy(Request $request)
    {
        $this->ensureTenantManager();

        $request->validate([
            'product_id' => ['required', 'uuid'],
        ]);

        $product = $this->productQuery()
            ->where('id', $request->product_id)
            ->firstOrFail();

        // Soft Delete saja, jangan hapus foto.
        $product->delete();

        if (session('products.selected_product_id') === $product->id) {
            session()->forget('products.selected_product_id');
        }

        return redirect()
            ->route('products.inactive')
            ->with('success', 'Produk berhasil dihapus.');
    }

    /* -------------------------------------------------------------------------- */

    public function trash(ProductsRestoreDataTable $dataTable): mixed
    {
        $this->ensureTenantManager();

        return $dataTable->render('products.trash');
    }

    public function restore(Request $request)
    {
        $this->ensureTenantManager();

        $request->validate([
            'product_id' => ['required', 'uuid'],
        ]);

        $query = Product::onlyTrashed();

        if (! auth()->user()->isAdministrator()) {
            $query->whereIn('outlet_id', $this->accessibleOutletIds());
        }

        $product = $query
            ->where('id', $request->product_id)
            ->firstOrFail();

        $product->is_active = false;
        $product->restore();

        return redirect()
            ->route('products.trash')
            ->with('success', 'Produk berhasil dipulihkan dengan status tidak tersedia.');
    }

    public function forceDelete(Request $request)
    {
        $this->ensureTenantManager();

        $request->validate([
            'product_id' => ['required', 'uuid'],
        ]);

        $query = Product::onlyTrashed();

        if (! auth()->user()->isAdministrator()) {
            $query->whereIn('outlet_id', $this->accessibleOutletIds());
        }

        $product = $query
            ->where('id', $request->product_id)
            ->firstOrFail();

        $image = $product->image;

        // Hapus permanen data produk.
        $product->forceDelete();

        // Hapus foto hanya setelah data berhasil dihapus permanen.
        if ($image) {
            Storage::disk('public')->delete($image);
        }

        return redirect()
            ->route('products.trash')
            ->with('success', 'Produk dan foto berhasil dihapus permanen.');
    }
}
