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
    @endphp

    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show rounded-4 border-0 shadow-sm mb-3" role="alert">
            <i class="fa-solid fa-circle-check me-2"></i>
            {{ session('success') }}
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
                <h3 class="fw-bold mb-1 text-dark">{{ __('Ketersediaan Produk & Menu') }}</h3>
                <p class="mb-0 text-muted small">
                    {{ __('Kelola status aktif/nonaktif menu dengan cepat sesuai stok yang tersedia di outlet.') }}
                </p>
                <div class="d-flex flex-wrap gap-2 mt-3">
                    <a href="{{ $homeRoute }}" class="btn btn-sm btn-outline-secondary rounded-3 px-3 fw-semibold">
                        <i class="fa-solid fa-arrow-left me-1"></i>
                        {{ __('Kembali ke Dashboard') }}
                    </a>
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
    <div class="row row-cols-1 row-cols-sm-3 g-3 mb-4">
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
    </div>

    {{-- Product List Card --}}
    <section class="ops-section-card p-3 p-md-4">
        {{-- Header & Aligned Filters --}}
        <div class="mb-3">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-3">
                <div>
                    <h5 class="ops-section-title">{{ __('Daftar Produk & Menu') }}</h5>
                    <p class="ops-section-subtitle">{{ __('Cari, filter, lalu aktifkan atau nonaktifkan ketersediaan menu dalam satu klik.') }}</p>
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
                            <tr class="{{ ! $product->is_active ? 'opacity-75' : '' }}">
                                <td>
                                    <div class="d-flex align-items-center gap-3">
                                        @if ($product->image)
                                            <img
                                                src="{{ asset('storage/' . $product->image) }}"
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
                                    @if ($product->is_active)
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
                                    <form method="POST" action="{{ route('tenant.products.toggle', $product) }}" class="d-inline">
                                        @csrf
                                        <button
                                            type="submit"
                                            class="btn btn-sm rounded-pill px-3 fw-semibold {{ $product->is_active ? 'btn-outline-danger' : 'btn-success' }}"
                                        >
                                            <i class="fa-solid {{ $product->is_active ? 'fa-ban' : 'fa-check' }} me-1"></i>
                                            {{ $product->is_active ? __('Nonaktifkan') : __('Aktifkan') }}
                                        </button>
                                    </form>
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
                    <i class="fa-solid fa-cubes-stacked"></i>
                </div>
                <h6 class="m-0 fw-semibold text-dark">{{ __('Tidak ada produk ditemukan') }}</h6>
                <p class="text-muted small mb-3 mt-1">{{ __('Coba ubah kata kunci pencarian atau reset filter untuk melihat semua menu.') }}</p>
                @if ($hasActiveFilter)
                    <a href="{{ route('tenant.products') }}" class="btn btn-sm btn-outline-primary rounded-pill px-3">
                        <i class="fa-solid fa-rotate-left me-1"></i>
                        {{ __('Reset Filter') }}
                    </a>
                @endif
            </div>
        @endif
    </section>
@endsection
