<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Outlet;
use App\Models\Product;
use App\Models\Showcase;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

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
     * Menampilkan daftar produk operasional berdasarkan hak akses pengguna.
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

        $statsQuery = Product::query()->whereIn('outlet_id', $scopedOutletIds);
        $totalProducts = (clone $statsQuery)->count();
        $availableProducts = (clone $statsQuery)->where('is_active', true)->count();
        $unavailableProducts = (clone $statsQuery)->where('is_active', false)->count();

        $search = trim((string) $request->input('search', ''));
        $status = (string) $request->input('status', 'all');
        $categoryId = (string) $request->input('category_id', '');
        $showcaseId = (string) $request->input('showcase_id', '');

        $productsQuery = Product::query()
            ->with(['outlet', 'category', 'showcase'])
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

        return view('dashboard.tenant.products.index', compact(
            'products',
            'outlets',
            'categories',
            'showcases',
            'totalProducts',
            'availableProducts',
            'unavailableProducts',
            'search',
            'status',
            'categoryId',
            'showcaseId',
            'selectedOutletId'
        ));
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

        $product->update([
            'is_active' => ! $product->is_active,
        ]);

        return back()->with(
            'success',
            $product->is_active
                ? __('Produk :name sekarang tersedia.', ['name' => $product->name])
                : __('Produk :name dinonaktifkan.', ['name' => $product->name])
        );
    }
}
