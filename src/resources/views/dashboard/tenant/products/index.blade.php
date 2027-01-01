@extends('layouts.tenantdashboard')
@section('title', __('Produk & Menu'))
@section('hide-default-header', true)

@section('tenant-dashboard-content')
    @php
        $role = auth()->user()?->role ?? '';
        $homeRoute = match ($role) {
            'tenant' => route('dashboard.tenant'),
            'outlet_manager', 'canteen_manager' => route('dashboard.outlet_manager'),
            'tenant_employee' => route('dashboard.employee'),
            default => route('dashboard.tenant'),
        };
        $heroClass = match ($role) {
            'tenant' => 'ops-hero--tenant',
            'outlet_manager', 'canteen_manager' => 'ops-hero--manager',
            'tenant_employee' => 'ops-hero--employee',
            default => 'ops-hero--tenant',
        };
        $hasActiveFilter = $search !== '' || $status !== 'all' || $categoryId !== '' || $showcaseId !== '' || $selectedOutletId !== '';
        $availabilityPercent = $totalProducts > 0 ? round(($availableProducts / $totalProducts) * 100) : 0;
        $isDeletedTab = $isTenant && $status === 'deleted';
    @endphp

    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show rounded-4 border-0 shadow-sm mb-3" role="alert">
            <i class="fa-solid fa-circle-check me-2"></i>
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if (session('error'))
        <div class="alert alert-danger alert-dismissible fade show rounded-4 border-0 shadow-sm mb-3" role="alert">
            <i class="fa-solid fa-circle-exclamation me-2"></i>
            {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger alert-dismissible fade show rounded-4 border-0 shadow-sm mb-3" role="alert">
            <div class="fw-semibold mb-1">
                <i class="fa-solid fa-triangle-exclamation me-1"></i>
                {{ __('Periksa kembali data yang dimasukkan:') }}
            </div>
            <ul class="mb-0 small ps-3">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    {{-- Unified Clean Header --}}
    <section class="ops-hero {{ $heroClass }} mb-4">
        <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3">
            <div>
                <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                    <span class="badge bg-primary-subtle text-primary rounded-pill px-3 py-1 fw-semibold">
                        <i class="fa-solid fa-cubes-stacked me-1"></i>
                        {{ __('Produk & Menu') }}
                    </span>
                    <span class="text-muted small">
                        {{ __(':count produk ditampilkan pada filter saat ini', ['count' => $products->total()]) }}
                    </span>
                </div>
                <h3 class="fw-bold mb-1 text-dark">{{ $isTenant ? __('Manajemen Produk & Menu') : __('Ketersediaan Produk & Menu') }}</h3>
                <p class="mb-0 text-muted small">
                    {{ $isTenant
                        ? __('Tambah, edit, nonaktifkan, hapus sementara, pulihkan, atau hapus permanen menu di seluruh outlet Anda.')
                        : __('Kelola status aktif/nonaktif menu dengan cepat sesuai stok yang tersedia di outlet.') }}
                </p>
                <div class="d-flex flex-wrap gap-2 mt-3">
                    <a href="{{ $homeRoute }}" class="btn btn-sm btn-outline-secondary rounded-3 px-3 fw-semibold">
                        <i class="fa-solid fa-arrow-left me-1"></i>
                        {{ __('Kembali ke Dashboard') }}
                    </a>
                    @if ($isTenant)
                        <button
                            type="button"
                            class="btn btn-sm btn-primary rounded-3 px-3 fw-semibold"
                            data-bs-toggle="modal"
                            data-bs-target="#createProductModal"
                            @disabled($activeOutlets->isEmpty())
                        >
                            <i class="fa-solid fa-plus me-1"></i>
                            {{ __('Tambah Menu') }}
                        </button>
                    @endif
                    @if ($hasActiveFilter)
                        <a href="{{ route('tenant.products') }}" class="btn btn-sm btn-light border rounded-3 px-3 fw-semibold">
                            <i class="fa-solid fa-rotate-left me-1"></i>
                            {{ __('Reset Filter') }}
                        </a>
                    @endif
                </div>
            </div>

            <div class="ops-hero-metric">
                <div class="d-flex justify-content-between align-items-center small text-muted mb-1">
                    <span class="fw-medium">{{ __('Tingkat Ketersediaan') }}</span>
                    <strong class="text-success">{{ $availabilityPercent }}%</strong>
                </div>
                <div class="ops-progress mb-2" style="height: 8px;">
                    <span style="width: {{ $availabilityPercent }}%; background: linear-gradient(90deg, #16a34a, #22c55e);"></span>
                </div>
                <div class="text-muted" style="font-size: 11px;">
                    {{ __(':avail dari :total produk sedang tersedia', ['avail' => $availableProducts, 'total' => $totalProducts]) }}
                </div>
            </div>
        </div>
    </section>

    {{-- KPI Row --}}
    <div class="row row-cols-1 row-cols-sm-3 {{ $isTenant ? 'row-cols-xl-4' : '' }} g-3 mb-4">
        <div class="col">
            <div class="ops-kpi-card d-flex align-items-center gap-3">
                <span class="ops-kpi-icon bg-primary-subtle text-primary">
                    <i class="fa-solid fa-boxes-stacked"></i>
                </span>
                <div>
                    <div class="ops-kpi-label">{{ __('Total Produk') }}</div>
                    <div class="ops-kpi-value">{{ $totalProducts }}</div>
                    <div class="ops-kpi-meta">{{ __('Sesuai cakupan outlet Anda') }}</div>
                </div>
            </div>
        </div>

        <div class="col">
            <div class="ops-kpi-card d-flex align-items-center gap-3">
                <span class="ops-kpi-icon bg-success-subtle text-success">
                    <i class="fa-solid fa-circle-check"></i>
                </span>
                <div>
                    <div class="ops-kpi-label">{{ __('Produk Tersedia') }}</div>
                    <div class="ops-kpi-value text-success">{{ $availableProducts }}</div>
                    <div class="ops-kpi-meta">{{ __('Dapat dipesan pelanggan') }}</div>
                </div>
            </div>
        </div>

        <div class="col">
            <div class="ops-kpi-card d-flex align-items-center gap-3">
                <span class="ops-kpi-icon bg-danger-subtle text-danger">
                    <i class="fa-solid fa-circle-xmark"></i>
                </span>
                <div>
                    <div class="ops-kpi-label">{{ __('Produk Tidak Tersedia') }}</div>
                    <div class="ops-kpi-value text-danger">{{ $unavailableProducts }}</div>
                    <div class="ops-kpi-meta">{{ __('Sementara tidak dijual') }}</div>
                </div>
            </div>
        </div>

        @if ($isTenant)
            <div class="col">
                <div class="ops-kpi-card d-flex align-items-center gap-3">
                    <span class="ops-kpi-icon bg-secondary-subtle text-secondary">
                        <i class="fa-solid fa-trash-can-arrow-up"></i>
                    </span>
                    <div>
                        <div class="ops-kpi-label">{{ __('Pemulihan') }}</div>
                        <div class="ops-kpi-value text-secondary">{{ $deletedProducts }}</div>
                        <div class="ops-kpi-meta">{{ __('Menu dihapus sementara') }}</div>
                    </div>
                </div>
            </div>
        @endif
    </div>

    {{-- Product List Card --}}
    <section class="ops-section-card p-3 p-md-4">
        {{-- Header & Aligned Filters --}}
        <div class="mb-3">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-3">
                <div>
                    <h5 class="ops-section-title">{{ $isDeletedTab ? __('Pemulihan Produk & Menu') : __('Daftar Produk & Menu') }}</h5>
                    <p class="ops-section-subtitle">
                        {{ $isDeletedTab
                            ? __('Pulihkan menu yang terhapus sementara atau hapus permanen jika belum memiliki riwayat pesanan.')
                            : __('Cari, filter, lalu kelola detail dan ketersediaan menu.') }}
                    </p>
                </div>

                {{-- Quick Status Pills --}}
                <div class="d-flex flex-wrap gap-1 ops-filter-bar">
                    <a
                        href="{{ route('tenant.products', array_filter(['search' => $search, 'outlet_id' => $selectedOutletId, 'category_id' => $categoryId, 'showcase_id' => $showcaseId, 'status' => 'all'])) }}"
                        class="btn btn-sm {{ $status === 'all' ? 'btn-dark' : 'btn-light border text-muted' }}"
                    >{{ __('Semua') }}</a>
                    <a
                        href="{{ route('tenant.products', array_filter(['search' => $search, 'outlet_id' => $selectedOutletId, 'category_id' => $categoryId, 'showcase_id' => $showcaseId, 'status' => 'available'])) }}"
                        class="btn btn-sm {{ $status === 'available' ? 'btn-success' : 'btn-light border text-muted' }}"
                    >{{ __('Tersedia') }}</a>
                    <a
                        href="{{ route('tenant.products', array_filter(['search' => $search, 'outlet_id' => $selectedOutletId, 'category_id' => $categoryId, 'showcase_id' => $showcaseId, 'status' => 'unavailable'])) }}"
                        class="btn btn-sm {{ $status === 'unavailable' ? 'btn-danger' : 'btn-light border text-muted' }}"
                    >{{ __('Tidak Tersedia') }}</a>
                    @if ($isTenant)
                        <a
                            href="{{ route('tenant.products', array_filter(['search' => $search, 'outlet_id' => $selectedOutletId, 'category_id' => $categoryId, 'showcase_id' => $showcaseId, 'status' => 'deleted'])) }}"
                            class="btn btn-sm {{ $status === 'deleted' ? 'btn-secondary' : 'btn-light border text-muted' }}"
                        >
                            <i class="fa-solid fa-trash-can-arrow-up me-1"></i>
                            {{ __('Pemulihan') }}
                            @if ($deletedProducts > 0)
                                <span class="badge bg-white text-dark ms-1">{{ $deletedProducts }}</span>
                            @endif
                        </a>
                    @endif
                </div>
            </div>

            <form method="GET" action="{{ route('tenant.products') }}" class="row g-2 align-items-center bg-light-subtle border rounded-3 p-2">
                <input type="hidden" name="status" value="{{ $status }}">

                <div class="col-12 col-md-4 col-xl">
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-white border-end-0 text-muted">
                            <i class="fa-solid fa-magnifying-glass"></i>
                        </span>
                        <input
                            type="search"
                            name="search"
                            value="{{ $search }}"
                            class="form-control border-start-0"
                            placeholder="{{ __('Cari nama atau kode produk...') }}"
                        >
                    </div>
                </div>

                @if ($outlets->count() > 1)
                    <div class="col-6 col-md-3 col-xl-2">
                        <select name="outlet_id" class="form-select form-select-sm" onchange="this.form.submit()">
                            <option value="">{{ __('Semua Outlet') }}</option>
                            @foreach ($outlets as $outlet)
                                <option value="{{ $outlet->id }}" @selected($selectedOutletId === $outlet->id)>
                                    {{ $outlet->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                @endif

                <div class="col-6 col-md-2 col-xl-2">
                    <select name="category_id" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="">{{ __('Semua Kategori') }}</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}" @selected($categoryId === $category->id)>
                                {{ $category->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-6 col-md-2 col-xl-2">
                    <select name="showcase_id" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="">{{ __('Semua Etalase') }}</option>
                        @foreach ($showcases as $showcase)
                            <option value="{{ $showcase->id }}" @selected($showcaseId === $showcase->id)>
                                {{ $showcase->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-auto d-flex gap-1">
                    <button type="submit" class="btn btn-sm btn-primary px-3">{{ __('Filter') }}</button>
                    @if ($hasActiveFilter)
                        <a href="{{ route('tenant.products') }}" class="btn btn-sm btn-outline-secondary" title="{{ __('Reset') }}">
                            <i class="fa-solid fa-rotate-left"></i>
                        </a>
                    @endif
                </div>
            </form>
        </div>

        @if ($products->count() > 0)
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>{{ __('Produk') }}</th>
                            @if ($outlets->count() > 1)
                                <th>{{ __('Outlet') }}</th>
                            @endif
                            <th>{{ __('Kategori & Etalase') }}</th>
                            <th class="text-end">{{ __('Harga') }}</th>
                            <th class="text-center">{{ __('Status') }}</th>
                            <th class="text-end">{{ __('Aksi') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($products as $product)
                            @php
                                $imageUrl = $product->image ? asset('storage/' . $product->image) : '';
                                $categoryLabel = $product->category?->name ?? '—';
                                if ($product->category?->trashed()) {
                                    $categoryLabel .= ' (' . __('terhapus') . ')';
                                } elseif ($product->category && ! $product->category->is_active) {
                                    $categoryLabel .= ' (' . __('nonaktif') . ')';
                                }
                                $showcaseLabel = $product->showcase?->name ?? '—';
                                if ($product->showcase?->trashed()) {
                                    $showcaseLabel .= ' (' . __('terhapus') . ')';
                                } elseif ($product->showcase && ! $product->showcase->is_active) {
                                    $showcaseLabel .= ' (' . __('nonaktif') . ')';
                                }
                                $outletLabel = $product->outlet?->name ?? '—';
                                if ($product->outlet?->trashed()) {
                                    $outletLabel .= ' (' . __('terhapus') . ')';
                                } elseif ($product->outlet && ! $product->outlet->is_active) {
                                    $outletLabel .= ' (' . __('nonaktif') . ')';
                                }
                            @endphp
                            <tr class="{{ ! $product->is_active || $product->trashed() ? 'opacity-75' : '' }}">
                                <td>
                                    <div class="d-flex align-items-center gap-3">
                                        @if ($product->image)
                                            <img
                                                src="{{ $imageUrl }}"
                                                alt="{{ $product->name }}"
                                                class="rounded-3 object-fit-cover border flex-shrink-0"
                                                style="width: 48px; height: 48px;"
                                            >
                                        @else
                                            <div
                                                class="bg-light border rounded-3 d-flex align-items-center justify-content-center text-secondary flex-shrink-0"
                                                style="width: 48px; height: 48px;"
                                            >
                                                <i class="fa-solid fa-utensils"></i>
                                            </div>
                                        @endif
                                        <div class="min-w-0">
                                            <div class="fw-semibold text-dark text-truncate">{{ $product->name }}</div>
                                            <div class="text-muted font-monospace" style="font-size: 11px;">{{ $product->code }}</div>
                                        </div>
                                    </div>
                                </td>

                                @if ($outlets->count() > 1)
                                    <td>
                                        <span class="small fw-medium text-dark">
                                            <i class="fa-solid fa-store text-muted me-1"></i>
                                            {{ $product->outlet?->name ?? '—' }}
                                        </span>
                                        @if ($product->outlet?->trashed())
                                            <div class="text-danger" style="font-size: 11px;">{{ __('Terhapus') }}</div>
                                        @elseif ($product->outlet && ! $product->outlet->is_active)
                                            <div class="text-muted" style="font-size: 11px;">{{ __('Nonaktif') }}</div>
                                        @endif
                                    </td>
                                @endif

                                <td>
                                    <div class="d-flex flex-wrap gap-1">
                                        <span class="badge bg-light text-dark border fw-medium">
                                            {{ $product->category?->name ?? __('Tanpa Kategori') }}
                                        </span>
                                        @if ($product->showcase)
                                            <span class="badge bg-primary-subtle text-primary fw-medium">
                                                {{ $product->showcase->name }}
                                            </span>
                                        @endif
                                    </div>
                                </td>

                                <td class="text-end fw-semibold text-dark" style="font-variant-numeric: tabular-nums;">
                                    Rp {{ number_format((float) $product->price, 0, ',', '.') }}
                                </td>

                                <td class="text-center">
                                    @if ($product->trashed())
                                        <span class="badge bg-secondary-subtle text-secondary rounded-pill px-3 py-1">
                                            <i class="fa-solid fa-trash-can me-1" style="font-size: 10px;"></i>
                                            {{ __('Terhapus') }}
                                        </span>
                                    @elseif ($product->is_active)
                                        <span class="badge bg-success-subtle text-success rounded-pill px-3 py-1">
                                            <i class="fa-solid fa-circle me-1" style="font-size: 7px;"></i>
                                            {{ __('Tersedia') }}
                                        </span>
                                    @else
                                        <span class="badge bg-danger-subtle text-danger rounded-pill px-3 py-1">
                                            <i class="fa-solid fa-circle me-1" style="font-size: 7px;"></i>
                                            {{ __('Tidak Tersedia') }}
                                        </span>
                                    @endif
                                </td>

                                <td class="text-end">
                                    <div class="d-inline-flex align-items-center gap-1 flex-nowrap">
                                        {{-- Detail Button --}}
                                        <button
                                            type="button"
                                            class="btn btn-sm btn-outline-primary rounded-3"
                                            title="{{ __('Lihat detail menu') }}"
                                            data-bs-toggle="modal"
                                            data-bs-target="#detailProductModal"
                                            data-code="{{ $product->code }}"
                                            data-name="{{ $product->name }}"
                                            data-price="Rp {{ number_format((float) $product->price, 0, ',', '.') }}"
                                            data-status="{{ $product->trashed() ? __('Terhapus') : ($product->is_active ? __('Aktif') : __('Nonaktif')) }}"
                                            data-status-class="{{ $product->trashed() ? 'bg-secondary-subtle text-secondary' : ($product->is_active ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger') }}"
                                            data-category="{{ $categoryLabel }}"
                                            data-showcase="{{ $showcaseLabel }}"
                                            data-outlet="{{ $outletLabel }}"
                                            data-canteen="{{ $product->outlet?->canteen?->name ?? '—' }}"
                                            data-description="{{ $product->description ?? '' }}"
                                            data-image="{{ $imageUrl }}"
                                            data-sold="{{ $product->order_items_count ?? 0 }}"
                                            data-created="{{ $product->created_at?->format('d M Y H:i') ?? '—' }}"
                                            data-updated="{{ $product->updated_at?->format('d M Y H:i') ?? '—' }}"
                                            data-deleted="{{ $product->deleted_at?->format('d M Y H:i') ?? '' }}"
                                        >
                                            <i class="fa-solid fa-eye"></i>
                                        </button>

                                        @if ($product->trashed() && $isTenant)
                                            {{-- Restore --}}
                                            <form method="POST" action="{{ route('tenant.products.restore', $product->id) }}" class="d-inline">
                                                @csrf
                                                <button
                                                    type="submit"
                                                    class="btn btn-sm btn-success rounded-3"
                                                    title="{{ __('Pulihkan menu') }}"
                                                    onclick="return confirm('{{ __('Pulihkan menu ini dalam status nonaktif?') }}')"
                                                >
                                                    <i class="fa-solid fa-rotate-left"></i>
                                                </button>
                                            </form>

                                            {{-- Force Delete --}}
                                            <form method="POST" action="{{ route('tenant.products.force-delete', $product->id) }}" class="d-inline">
                                                @csrf
                                                @method('DELETE')
                                                <button
                                                    type="submit"
                                                    class="btn btn-sm btn-danger rounded-3"
                                                    title="{{ __('Hapus permanen') }}"
                                                    onclick="return confirm('{{ __('Hapus permanen menu ini? Tindakan tidak dapat dibatalkan.') }}')"
                                                >
                                                    <i class="fa-solid fa-xmark"></i>
                                                </button>
                                            </form>
                                        @else
                                            {{-- Edit (Tenant only, active) --}}
                                            @if ($isTenant && $product->is_active)
                                                <button
                                                    type="button"
                                                    class="btn btn-sm btn-warning rounded-3"
                                                    title="{{ __('Edit menu') }}"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#editProductModal"
                                                    data-action="{{ route('tenant.products.update', $product) }}"
                                                    data-code="{{ $product->code }}"
                                                    data-outlet-id="{{ $product->outlet_id }}"
                                                    data-category-id="{{ $product->category_id ?? '' }}"
                                                    data-showcase-id="{{ $product->showcase_id ?? '' }}"
                                                    data-name="{{ $product->name }}"
                                                    data-price="{{ (float) $product->price }}"
                                                    data-description="{{ $product->description ?? '' }}"
                                                    data-image="{{ $imageUrl }}"
                                                >
                                                    <i class="fa-solid fa-pen-to-square"></i>
                                                </button>
                                            @endif

                                            {{-- Toggle Availability --}}
                                            <form method="POST" action="{{ route('tenant.products.toggle', $product) }}" class="d-inline">
                                                @csrf
                                                <button
                                                    type="submit"
                                                    class="btn btn-sm rounded-3 {{ $product->is_active ? 'btn-outline-danger' : 'btn-success' }}"
                                                    title="{{ $product->is_active ? __('Nonaktifkan menu') : __('Aktifkan menu') }}"
                                                >
                                                    <i class="fa-solid {{ $product->is_active ? 'fa-ban' : 'fa-check' }}"></i>
                                                </button>
                                            </form>

                                            {{-- Soft Delete (Tenant only, inactive) --}}
                                            @if ($isTenant && ! $product->is_active)
                                                <form method="POST" action="{{ route('tenant.products.destroy', $product) }}" class="d-inline">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button
                                                        type="submit"
                                                        class="btn btn-sm btn-danger rounded-3"
                                                        title="{{ __('Hapus menu') }}"
                                                        onclick="return confirm('{{ __('Pindahkan menu ini ke tab Pemulihan?') }}')"
                                                    >
                                                        <i class="fa-solid fa-trash"></i>
                                                    </button>
                                                </form>
                                            @endif
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="d-flex flex-column flex-sm-row justify-content-between align-items-center gap-2 mt-3 pt-2 border-top">
                <span class="small text-muted">
                    {{ __('Menampilkan :from–:to dari :total produk', [
                        'from' => $products->firstItem(),
                        'to' => $products->lastItem(),
                        'total' => $products->total(),
                    ]) }}
                </span>
                <div>
                    {{ $products->links('pagination::bootstrap-5') }}
                </div>
            </div>
        @else
            <div class="ops-empty-state">
                <div class="display-6 text-secondary mb-2">
                    <i class="fa-solid {{ $isDeletedTab ? 'fa-trash-can-arrow-up' : 'fa-cubes-stacked' }}"></i>
                </div>
                <h6 class="m-0 fw-semibold text-dark">
                    {{ $isDeletedTab ? __('Tidak ada menu di Pemulihan') : __('Tidak ada produk ditemukan') }}
                </h6>
                <p class="text-muted small mb-3 mt-1">
                    {{ $isDeletedTab
                        ? __('Menu yang dihapus sementara akan muncul di sini.')
                        : __('Coba ubah kata kunci pencarian atau reset filter untuk melihat semua menu.') }}
                </p>
                @if ($hasActiveFilter)
                    <a href="{{ route('tenant.products') }}" class="btn btn-sm btn-outline-primary rounded-pill px-3">
                        <i class="fa-solid fa-rotate-left me-1"></i>
                        {{ __('Reset Filter') }}
                    </a>
                @endif
            </div>
        @endif
    </section>

    {{-- Modal: Detail Produk --}}
    <div class="modal fade" id="detailProductModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content border-0 rounded-4 shadow">
                <div class="modal-header border-bottom">
                    <h5 class="modal-title fw-bold">
                        <i class="fa-solid fa-circle-info text-primary me-2"></i>
                        {{ __('Detail Menu') }}
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div id="detailImageWrap" class="mb-3 text-center d-none">
                        <img id="detailImage" src="" alt="" class="rounded-4 border object-fit-cover shadow-sm" style="max-height: 220px; width: auto; max-width: 100%;">
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-6 col-md-4">
                            <div class="small text-muted">{{ __('Kode menu') }}</div>
                            <div class="fw-semibold font-monospace" id="detailCode">—</div>
                        </div>
                        <div class="col-6 col-md-4">
                            <div class="small text-muted">{{ __('Status') }}</div>
                            <span class="badge rounded-pill px-3 py-1" id="detailStatus">—</span>
                        </div>
                        <div class="col-12 col-md-4">
                            <div class="small text-muted">{{ __('Harga') }}</div>
                            <div class="fw-bold text-primary" id="detailPrice">—</div>
                        </div>
                        <div class="col-12">
                            <div class="small text-muted">{{ __('Nama menu') }}</div>
                            <div class="fw-semibold fs-6" id="detailName">—</div>
                        </div>
                        <div class="col-6">
                            <div class="small text-muted">{{ __('Kategori') }}</div>
                            <div class="fw-medium" id="detailCategory">—</div>
                        </div>
                        <div class="col-6">
                            <div class="small text-muted">{{ __('Etalase') }}</div>
                            <div class="fw-medium" id="detailShowcase">—</div>
                        </div>
                        <div class="col-12">
                            <div class="small text-muted">{{ __('Deskripsi') }}</div>
                            <div class="small text-dark bg-light rounded-3 p-2" id="detailDescription">—</div>
                        </div>
                    </div>

                    <hr class="opacity-10">

                    <div class="row g-3 mb-3">
                        <div class="col-6 col-md-4">
                            <div class="small text-muted">{{ __('Outlet') }}</div>
                            <div class="fw-medium" id="detailOutlet">—</div>
                        </div>
                        <div class="col-6 col-md-4">
                            <div class="small text-muted">{{ __('Kantin') }}</div>
                            <div class="fw-medium" id="detailCanteen">—</div>
                        </div>
                        <div class="col-12 col-md-4">
                            <div class="small text-muted">{{ __('Total terjual (item pesanan)') }}</div>
                            <span class="badge bg-info-subtle text-info-emphasis rounded-pill px-3 py-1" id="detailSold">0</span>
                        </div>
                    </div>

                    <hr class="opacity-10">

                    <div class="row g-2 small text-muted">
                        <div class="col-6 col-md-4">
                            <div>{{ __('Dibuat') }}</div>
                            <div class="fw-medium text-dark" id="detailCreated">—</div>
                        </div>
                        <div class="col-6 col-md-4">
                            <div>{{ __('Terakhir diperbarui') }}</div>
                            <div class="fw-medium text-dark" id="detailUpdated">—</div>
                        </div>
                        <div class="col-12 col-md-4 d-none" id="detailDeletedWrap">
                            <div>{{ __('Dihapus') }}</div>
                            <div class="fw-medium text-danger" id="detailDeleted">—</div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-top">
                    <button type="button" class="btn btn-light border rounded-3" data-bs-dismiss="modal">{{ __('Tutup') }}</button>
                </div>
            </div>
        </div>
    </div>

    @if ($isTenant)
        {{-- Modal: Tambah Produk --}}
        <div class="modal fade" id="createProductModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
                <form method="POST" action="{{ route('tenant.products.store') }}" enctype="multipart/form-data" class="modal-content border-0 rounded-4 shadow" id="createProductForm">
                    @csrf
                    <div class="modal-header border-bottom">
                        <h5 class="modal-title fw-bold">
                            <i class="fa-solid fa-plus text-primary me-2"></i>
                            {{ __('Tambah Menu Baru') }}
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body p-4">
                        {{-- Mode Switcher --}}
                        <div class="mb-4">
                            <label class="form-label small fw-semibold d-block">{{ __('Mode Tambah Menu') }}</label>
                            <div class="btn-group w-100 w-sm-auto" role="group" aria-label="{{ __('Mode Tambah Menu') }}">
                                <input type="radio" class="btn-check" name="creation_mode" id="modeSingleProduct" value="single" autocomplete="off" @checked(old('creation_mode', 'single') !== 'multiple')>
                                <label class="btn btn-outline-primary btn-sm px-3 fw-semibold" for="modeSingleProduct">
                                    <i class="fa-solid fa-square-plus me-1"></i>
                                    {{ __('Single (1 Menu)') }}
                                </label>

                                <input type="radio" class="btn-check" name="creation_mode" id="modeMultipleProduct" value="multiple" autocomplete="off" @checked(old('creation_mode') === 'multiple')>
                                <label class="btn btn-outline-primary btn-sm px-3 fw-semibold" for="modeMultipleProduct">
                                    <i class="fa-solid fa-layer-group me-1"></i>
                                    {{ __('Multiple (Banyak Menu)') }}
                                </label>
                            </div>
                        </div>

                        {{-- Shared Outlet Selector --}}
                        <div class="mb-3">
                            <label class="form-label small fw-semibold">{{ __('Outlet') }} <span class="text-danger">*</span></label>
                            <select name="outlet_id" class="form-select" required>
                                <option value="">{{ __('Pilih outlet...') }}</option>
                                @foreach ($activeOutlets as $outlet)
                                    <option value="{{ $outlet->id }}" @selected(old('outlet_id', $selectedOutletId) === $outlet->id)>
                                        {{ $outlet->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        {{-- Single Mode Section --}}
                        <div id="singleProductSection">
                            <div class="row g-3">
                                <div class="col-12 col-md-4">
                                    <label class="form-label small fw-semibold">{{ __('Kode menu') }}</label>
                                    <input type="text" name="code" value="{{ old('code', $defaultProductCode) }}" class="form-control font-monospace" maxlength="30">
                                    <div class="form-text">{{ __('Otomatis dibuat jika dikosongkan.') }}</div>
                                </div>
                                <div class="col-12 col-md-4">
                                    <label class="form-label small fw-semibold">{{ __('Kategori') }}</label>
                                    <select name="category_id" class="form-select">
                                        <option value="">{{ __('Tanpa Kategori') }}</option>
                                        @foreach ($categories as $category)
                                            <option value="{{ $category->id }}" @selected(old('category_id') === $category->id)>
                                                {{ $category->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-12 col-md-4">
                                    <label class="form-label small fw-semibold">{{ __('Etalase') }}</label>
                                    <select name="showcase_id" class="form-select">
                                        <option value="">{{ __('Tanpa Etalase') }}</option>
                                        @foreach ($showcases as $showcase)
                                            <option value="{{ $showcase->id }}" @selected(old('showcase_id') === $showcase->id)>
                                                {{ $showcase->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-12 col-md-7">
                                    <label class="form-label small fw-semibold">{{ __('Nama menu') }} <span class="text-danger">*</span></label>
                                    <input type="text" name="name" value="{{ old('name') }}" class="form-control" maxlength="255" required>
                                </div>
                                <div class="col-12 col-md-5">
                                    <label class="form-label small fw-semibold">{{ __('Harga (Rp)') }} <span class="text-danger">*</span></label>
                                    <input type="number" name="price" value="{{ old('price') }}" class="form-control" min="0.01" step="0.01" required>
                                </div>
                                <div class="col-12">
                                    <label class="form-label small fw-semibold">{{ __('Deskripsi') }}</label>
                                    <textarea name="description" rows="3" class="form-control">{{ old('description') }}</textarea>
                                </div>
                                <div class="col-12">
                                    <label class="form-label small fw-semibold">{{ __('Foto menu') }}</label>
                                    <input type="file" name="image" accept="image/*" class="form-control">
                                    <div class="form-text">{{ __('Maksimal 2 MB (JPG, PNG, WebP).') }}</div>
                                </div>
                            </div>
                        </div>

                        {{-- Multiple Mode Section --}}
                        <div id="multipleProductSection" class="d-none">
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                                <div class="small text-muted">
                                    <i class="fa-solid fa-circle-info me-1 text-primary"></i>
                                    {{ __('Kode menu dibuat otomatis untuk setiap baris. Maksimal 50 menu per simpan.') }}
                                </div>
                                <span class="badge bg-primary-subtle text-primary rounded-pill px-3 py-1 fw-semibold" id="bulkRowCountBadge">
                                    {{ __('2 menu akan dibuat') }}
                                </span>
                            </div>

                            <div id="bulkProductRows" class="d-flex flex-column gap-3"></div>

                            <button type="button" class="btn btn-sm btn-outline-primary rounded-3 mt-3 fw-semibold" id="addBulkProductRow">
                                <i class="fa-solid fa-plus me-1"></i>
                                {{ __('Tambah Baris Menu') }}
                            </button>
                        </div>

                        {{-- Hidden Template for Bulk Product Row --}}
                        <template id="bulkProductRowTemplate">
                            <div class="border rounded-4 p-3 bg-light-subtle bulk-product-row">
                                <div class="d-flex justify-content-between align-items-center mb-2">
                                    <span class="badge bg-white text-dark border rounded-pill px-2 py-1 fw-semibold bulk-row-label">
                                        {{ __('Menu #1') }}
                                    </span>
                                    <button type="button" class="btn btn-sm btn-outline-danger rounded-3 py-0 px-2 remove-bulk-row" title="{{ __('Hapus baris') }}">
                                        <i class="fa-solid fa-trash-can"></i>
                                    </button>
                                </div>
                                <div class="row g-2">
                                    <div class="col-12 col-md-7">
                                        <label class="form-label small fw-semibold mb-1">{{ __('Nama menu') }} <span class="text-danger">*</span></label>
                                        <input type="text" name="items[__INDEX__][name]" class="form-control form-control-sm" maxlength="255" placeholder="{{ __('Contoh: Nasi Goreng Spesial') }}" required>
                                    </div>
                                    <div class="col-12 col-md-5">
                                        <label class="form-label small fw-semibold mb-1">{{ __('Harga (Rp)') }} <span class="text-danger">*</span></label>
                                        <input type="number" name="items[__INDEX__][price]" class="form-control form-control-sm" min="0.01" step="0.01" placeholder="15000" required>
                                    </div>
                                    <div class="col-6 col-md-4">
                                        <label class="form-label small fw-semibold mb-1">{{ __('Kategori') }}</label>
                                        <select name="items[__INDEX__][category_id]" class="form-select form-select-sm">
                                            <option value="">{{ __('Tanpa Kategori') }}</option>
                                            @foreach ($categories as $category)
                                                <option value="{{ $category->id }}">{{ $category->name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-6 col-md-4">
                                        <label class="form-label small fw-semibold mb-1">{{ __('Etalase') }}</label>
                                        <select name="items[__INDEX__][showcase_id]" class="form-select form-select-sm">
                                            <option value="">{{ __('Tanpa Etalase') }}</option>
                                            @foreach ($showcases as $showcase)
                                                <option value="{{ $showcase->id }}">{{ $showcase->name }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-12 col-md-4">
                                        <label class="form-label small fw-semibold mb-1">{{ __('Foto (opsional)') }}</label>
                                        <input type="file" name="items[__INDEX__][image]" accept="image/*" class="form-control form-control-sm">
                                    </div>
                                    <div class="col-12">
                                        <input type="text" name="items[__INDEX__][description]" class="form-control form-control-sm" placeholder="{{ __('Deskripsi singkat (opsional)') }}">
                                    </div>
                                </div>
                            </div>
                        </template>
                    </div>
                    <div class="modal-footer border-top">
                        <button type="button" class="btn btn-light border rounded-3" data-bs-dismiss="modal">{{ __('Batal') }}</button>
                        <button type="submit" class="btn btn-primary rounded-3 px-4 fw-semibold" id="createProductSubmitBtn">
                            <i class="fa-solid fa-floppy-disk me-1"></i>
                            <span id="createProductSubmitText">{{ __('Simpan Menu') }}</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>

        {{-- Modal: Edit Produk --}}
        <div class="modal fade" id="editProductModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
                <form method="POST" id="editProductForm" action="" enctype="multipart/form-data" class="modal-content border-0 rounded-4 shadow">
                    @csrf
                    @method('PUT')
                    <div class="modal-header border-bottom">
                        <h5 class="modal-title fw-bold">
                            <i class="fa-solid fa-pen-to-square text-warning me-2"></i>
                            {{ __('Edit Menu') }}
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body p-4">
                        <div class="row g-3">
                            <div class="col-12 col-md-6">
                                <label class="form-label small fw-semibold">{{ __('Kode menu') }}</label>
                                <input type="text" id="editCode" class="form-control font-monospace bg-light" disabled>
                            </div>
                            <div class="col-12 col-md-6">
                                <label class="form-label small fw-semibold">{{ __('Outlet') }} <span class="text-danger">*</span></label>
                                <select name="outlet_id" id="editOutletId" class="form-select" required>
                                    @foreach ($activeOutlets as $outlet)
                                        <option value="{{ $outlet->id }}">{{ $outlet->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-12 col-md-6">
                                <label class="form-label small fw-semibold">{{ __('Kategori') }}</label>
                                <select name="category_id" id="editCategoryId" class="form-select">
                                    <option value="">{{ __('Tanpa Kategori') }}</option>
                                    @foreach ($categories as $category)
                                        <option value="{{ $category->id }}">{{ $category->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-12 col-md-6">
                                <label class="form-label small fw-semibold">{{ __('Etalase') }}</label>
                                <select name="showcase_id" id="editShowcaseId" class="form-select">
                                    <option value="">{{ __('Tanpa Etalase') }}</option>
                                    @foreach ($showcases as $showcase)
                                        <option value="{{ $showcase->id }}">{{ $showcase->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-12 col-md-7">
                                <label class="form-label small fw-semibold">{{ __('Nama menu') }} <span class="text-danger">*</span></label>
                                <input type="text" name="name" id="editName" class="form-control" maxlength="255" required>
                            </div>
                            <div class="col-12 col-md-5">
                                <label class="form-label small fw-semibold">{{ __('Harga (Rp)') }} <span class="text-danger">*</span></label>
                                <input type="number" name="price" id="editPrice" class="form-control" min="0.01" step="0.01" required>
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-semibold">{{ __('Deskripsi') }}</label>
                                <textarea name="description" id="editDescription" rows="3" class="form-control"></textarea>
                            </div>
                            <div class="col-12">
                                <label class="form-label small fw-semibold">{{ __('Foto menu') }}</label>
                                <div id="editCurrentImageWrap" class="mb-2 d-none">
                                    <div class="d-flex align-items-center gap-3 p-2 bg-light border rounded-3">
                                        <img id="editCurrentImage" src="" alt="" class="rounded-2 object-fit-cover border" style="width: 56px; height: 56px;">
                                        <div class="form-check mb-0">
                                            <input class="form-check-input" type="checkbox" name="remove_image" value="1" id="editRemoveImage">
                                            <label class="form-check-label small" for="editRemoveImage">
                                                {{ __('Hapus foto saat ini') }}
                                            </label>
                                        </div>
                                    </div>
                                </div>
                                <input type="file" name="image" accept="image/*" class="form-control">
                                <div class="form-text">{{ __('Kosongkan jika tidak ingin mengganti foto. Maksimal 2 MB.') }}</div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer border-top">
                        <button type="button" class="btn btn-light border rounded-3" data-bs-dismiss="modal">{{ __('Batal') }}</button>
                        <button type="submit" class="btn btn-warning rounded-3 px-4 fw-semibold">
                            <i class="fa-solid fa-floppy-disk me-1"></i>
                            {{ __('Simpan Perubahan') }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    @endif

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const detailModal = document.getElementById('detailProductModal');
            detailModal?.addEventListener('show.bs.modal', event => {
                const btn = event.relatedTarget;
                if (!btn) return;

                const d = btn.dataset;
                document.getElementById('detailCode').textContent = d.code || '—';
                document.getElementById('detailName').textContent = d.name || '—';
                document.getElementById('detailPrice').textContent = d.price || '—';
                document.getElementById('detailCategory').textContent = d.category || '—';
                document.getElementById('detailShowcase').textContent = d.showcase || '—';
                document.getElementById('detailOutlet').textContent = d.outlet || '—';
                document.getElementById('detailCanteen').textContent = d.canteen || '—';
                document.getElementById('detailDescription').textContent = d.description || '—';
                document.getElementById('detailSold').textContent = d.sold || '0';
                document.getElementById('detailCreated').textContent = d.created || '—';
                document.getElementById('detailUpdated').textContent = d.updated || '—';

                const statusEl = document.getElementById('detailStatus');
                statusEl.textContent = d.status || '—';
                statusEl.className = 'badge rounded-pill px-3 py-1 ' + (d.statusClass || 'bg-light text-dark');

                const imgWrap = document.getElementById('detailImageWrap');
                const img = document.getElementById('detailImage');
                if (d.image) {
                    img.src = d.image;
                    img.alt = d.name || '';
                    imgWrap.classList.remove('d-none');
                } else {
                    img.src = '';
                    imgWrap.classList.add('d-none');
                }

                const delWrap = document.getElementById('detailDeletedWrap');
                if (d.deleted) {
                    document.getElementById('detailDeleted').textContent = d.deleted;
                    delWrap.classList.remove('d-none');
                } else {
                    delWrap.classList.add('d-none');
                }
            });

            const editModal = document.getElementById('editProductModal');
            editModal?.addEventListener('show.bs.modal', event => {
                const btn = event.relatedTarget;
                if (!btn) return;

                const d = btn.dataset;
                document.getElementById('editProductForm').action = d.action || '';
                document.getElementById('editCode').value = d.code || '';
                document.getElementById('editOutletId').value = d.outletId || '';
                document.getElementById('editCategoryId').value = d.categoryId || '';
                document.getElementById('editShowcaseId').value = d.showcaseId || '';
                document.getElementById('editName').value = d.name || '';
                document.getElementById('editPrice').value = d.price || '';
                document.getElementById('editDescription').value = d.description || '';
                document.getElementById('editRemoveImage').checked = false;

                const imgWrap = document.getElementById('editCurrentImageWrap');
                const img = document.getElementById('editCurrentImage');
                if (d.image) {
                    img.src = d.image;
                    img.alt = d.name || '';
                    imgWrap.classList.remove('d-none');
                } else {
                    img.src = '';
                    imgWrap.classList.add('d-none');
                }
            });

            // Single / Multiple mode switcher & dynamic rows in Create Product Modal
            const modeSingle = document.getElementById('modeSingleProduct');
            const modeMultiple = document.getElementById('modeMultipleProduct');
            const singleSection = document.getElementById('singleProductSection');
            const multipleSection = document.getElementById('multipleProductSection');
            const bulkRowsContainer = document.getElementById('bulkProductRows');
            const bulkRowTemplate = document.getElementById('bulkProductRowTemplate');
            const addBulkRowBtn = document.getElementById('addBulkProductRow');
            const bulkCountBadge = document.getElementById('bulkRowCountBadge');
            const submitText = document.getElementById('createProductSubmitText');

            if (modeSingle && modeMultiple && singleSection && multipleSection && bulkRowsContainer && bulkRowTemplate) {
                let rowCounter = 0;
                const maxBulkRows = 50;

                const setSectionDisabled = (section, disabled) => {
                    section.querySelectorAll('input, select, textarea').forEach(el => {
                        el.disabled = disabled;
                    });
                };

                const updateBulkState = () => {
                    const rows = bulkRowsContainer.querySelectorAll('.bulk-product-row');
                    rows.forEach((row, idx) => {
                        const label = row.querySelector('.bulk-row-label');
                        if (label) {
                            label.textContent = `Menu #${idx + 1}`;
                        }
                        const removeBtn = row.querySelector('.remove-bulk-row');
                        if (removeBtn) {
                            removeBtn.classList.toggle('d-none', idx === 0);
                            removeBtn.disabled = idx === 0 || !modeMultiple.checked;
                        }
                    });

                    if (bulkCountBadge) {
                        bulkCountBadge.textContent = `${rows.length} {{ __('menu akan dibuat') }}`;
                    }

                    if (addBulkRowBtn) {
                        addBulkRowBtn.disabled = rows.length >= maxBulkRows;
                    }

                    if (submitText && modeMultiple.checked) {
                        submitText.textContent = `{{ __('Simpan') }} ${rows.length} {{ __('Menu') }}`;
                    }
                };

                const addBulkRow = () => {
                    const currentRows = bulkRowsContainer.querySelectorAll('.bulk-product-row').length;
                    if (currentRows >= maxBulkRows) return;

                    const html = bulkRowTemplate.innerHTML.replace(/__INDEX__/g, String(rowCounter++));
                    const wrapper = document.createElement('div');
                    wrapper.innerHTML = html.trim();
                    const rowEl = wrapper.firstElementChild;
                    bulkRowsContainer.appendChild(rowEl);

                    if (!modeMultiple.checked) {
                        setSectionDisabled(rowEl, true);
                    }

                    updateBulkState();
                };

                const syncMode = () => {
                    const isMultiple = modeMultiple.checked;

                    singleSection.classList.toggle('d-none', isMultiple);
                    multipleSection.classList.toggle('d-none', !isMultiple);

                    setSectionDisabled(singleSection, isMultiple);
                    setSectionDisabled(multipleSection, !isMultiple);

                    if (isMultiple) {
                        if (bulkRowsContainer.querySelectorAll('.bulk-product-row').length === 0) {
                            addBulkRow();
                            addBulkRow();
                        }
                        updateBulkState();
                    } else if (submitText) {
                        submitText.textContent = '{{ __('Simpan Menu') }}';
                    }
                };

                addBulkRowBtn?.addEventListener('click', addBulkRow);

                bulkRowsContainer.addEventListener('click', event => {
                    const removeBtn = event.target.closest('.remove-bulk-row');
                    if (!removeBtn || removeBtn.disabled) return;

                    const row = removeBtn.closest('.bulk-product-row');
                    if (row && bulkRowsContainer.querySelectorAll('.bulk-product-row').length > 1) {
                        row.remove();
                        updateBulkState();
                    }
                });

                modeSingle.addEventListener('change', syncMode);
                modeMultiple.addEventListener('change', syncMode);

                // Initialize default rows and active mode state
                addBulkRow();
                addBulkRow();
                syncMode();
            }
        });
    </script>
@endsection
