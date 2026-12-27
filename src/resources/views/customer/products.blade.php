@extends('layouts.customerorders')

@section('title', __('Daftar Produk'))

@section('customer-content')
    @php
        $cartItemsCount = collect(session('customer_cart', []))->sum(function ($tenantCart) {
            return collect($tenantCart['items'] ?? [])->sum(fn ($item) => (int) ($item['quantity'] ?? 0));
        });
        $hasActiveFilter = ($search ?? '') !== '' || ($categoryId ?? '') !== '' || ($showcaseId ?? '') !== '';
    @endphp

    <div data-customer-products>
        {{-- Back Button --}}
        <div class="d-flex justify-content-between align-items-center mb-3">
            <a href="{{ route('customer.tenants') }}" class="btn btn-sm btn-white bg-white border rounded-pill px-3 fw-semibold text-dark">
                <i class="fa-solid fa-arrow-left me-1"></i>
                {{ __('Ganti Outlet') }}
            </a>
        </div>

        {{-- Search & Filters --}}
        <form method="GET" action="{{ route('customer.products') }}" class="mb-4">
            <div class="cust-search-wrap mb-2">
                <i class="fa-solid fa-magnifying-glass cust-search-icon"></i>
                <input
                    type="search"
                    name="search"
                    value="{{ $search ?? '' }}"
                    class="form-control cust-search-input"
                    placeholder="{{ __('Cari menu di outlet ini...') }}"
                    aria-label="{{ __('Cari produk') }}"
                    autocomplete="off"
                >
                @if (($search ?? '') !== '')
                    <a
                        href="{{ route('customer.products', array_filter(['category_id' => $categoryId ?? null, 'showcase_id' => $showcaseId ?? null])) }}"
                        class="cust-search-clear text-decoration-none"
                        aria-label="{{ __('Hapus pencarian') }}"
                    >
                        <i class="fa-solid fa-xmark"></i>
                    </a>
                @endif
            </div>

            <div class="d-flex flex-wrap align-items-center gap-2">
                <select name="category_id" class="form-select form-select-sm cust-filter-select w-auto" onchange="this.form.submit()">
                    <option value="">{{ __('Semua Kategori') }}</option>
                    @foreach (($categories ?? collect()) as $category)
                        <option value="{{ $category->id }}" @selected(($categoryId ?? '') === $category->id)>
                            {{ $category->name }}
                        </option>
                    @endforeach
                </select>

                <select name="showcase_id" class="form-select form-select-sm cust-filter-select w-auto" onchange="this.form.submit()">
                    <option value="">{{ __('Semua Etalase') }}</option>
                    @foreach (($showcases ?? collect()) as $showcase)
                        <option value="{{ $showcase->id }}" @selected(($showcaseId ?? '') === $showcase->id)>
                            {{ $showcase->name }}
                        </option>
                    @endforeach
                </select>

                @if ($hasActiveFilter)
                    <a href="{{ route('customer.products') }}" class="btn btn-sm btn-light border rounded-pill px-3 fw-semibold text-muted">
                        <i class="fa-solid fa-rotate-left me-1"></i>{{ __('Reset') }}
                    </a>
                @endif
            </div>
        </form>

        {{-- Outlets & Products (GrabFood / GoFood style) --}}
        @forelse ($tenants as $tenant)
            <section class="mb-4">
                {{-- Outlet Info Header --}}
                <div class="cust-outlet-header-card d-flex align-items-center gap-3 mb-3">
                    <img
                        src="{{ $tenant->logo ?? null ? asset('storage/' . $tenant->logo) : asset('img-dummy/supermarket.png') }}"
                        alt="{{ $tenant->name }}"
                        class="cust-outlet-header-thumb"
                    >
                    <div class="flex-grow-1 min-w-0">
                        <div class="d-flex align-items-center gap-2 flex-wrap mb-1">
                            <h5 class="fw-bold mb-0 text-dark text-truncate">{{ $tenant->name }}</h5>
                            <span class="cust-status-pill">
                                <span class="cust-status-dot"></span>
                                {{ $tenant->is_active ? __('Buka') : __('Tutup') }}
                            </span>
                        </div>
                        <div class="text-muted small text-truncate">
                            {{ $tenant->description ?: __('Pilih makanan dan minuman favoritmu dari outlet ini.') }}
                        </div>
                        <div class="d-flex flex-wrap align-items-center gap-2 mt-1" style="font-size: 0.74rem;">
                            <span class="text-primary fw-semibold">
                                <i class="fa-solid fa-bowl-food me-1"></i>{{ __(':count menu', ['count' => $tenant->products->count()]) }}
                            </span>
                            @if ($tenant->location)
                                <span class="text-muted">•</span>
                                <span class="text-muted text-truncate">
                                    <i class="fa-solid fa-location-dot text-primary me-1"></i>{{ $tenant->location }}
                                </span>
                            @endif
                        </div>
                    </div>
                </div>

                {{-- Menu List (Horizontal Row Cards) --}}
                <div class="row row-cols-1 row-cols-lg-2 g-2 g-md-3">
                    @forelse ($tenant->products as $product)
                        @php
                            $cartQuantity = session(
                                'customer_cart.' . $tenant->id . '.items.' . $product->id . '.quantity',
                                0
                            );
                        @endphp

                        <div class="col">
                            <div class="cust-product-row {{ ! $product->is_active ? 'opacity-75' : '' }}">
                                {{-- Left: Menu Info --}}
                                <div class="d-flex flex-column justify-content-between flex-grow-1 min-w-0">
                                    <div>
                                        <div class="d-flex flex-wrap gap-1 mb-1">
                                            @if (! $product->is_active)
                                                <span class="badge bg-danger-subtle text-danger rounded-pill" style="font-size: 10px;">
                                                    {{ __('Habis') }}
                                                </span>
                                            @endif
                                            @if ($product->category)
                                                <span class="badge bg-light text-secondary border fw-medium rounded-pill" style="font-size: 10px;">
                                                    {{ $product->category->name }}
                                                </span>
                                            @endif
                                            @if ($product->showcase)
                                                <span class="badge bg-primary-subtle text-primary fw-medium rounded-pill" style="font-size: 10px;">
                                                    {{ $product->showcase->name }}
                                                </span>
                                            @endif
                                        </div>

                                        <h6 class="fw-bold text-dark mb-1" style="font-size: 0.96rem;">
                                            {{ $product->name }}
                                        </h6>

                                        <p class="text-muted mb-2" style="font-size: 0.78rem; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; line-height: 1.4;">
                                            {{ $product->description ?: __('Menu pilihan siap disajikan segar untuk Anda.') }}
                                        </p>
                                    </div>

                                    <div class="fw-bold text-dark" style="font-size: 0.95rem; font-variant-numeric: tabular-nums;">
                                        Rp {{ number_format((float) $product->price, 0, ',', '.') }}
                                    </div>
                                </div>

                                {{-- Right: Thumbnail + Qty Stepper --}}
                                <div class="cust-product-right">
                                    <div class="cust-product-thumb-wrap">
                                        <img
                                            src="{{ $product->image
                                                ? asset('storage/' . $product->image)
                                                : asset('img-dummy/supermarket.png') }}"
                                            alt="{{ $product->name }}"
                                            loading="lazy"
                                        >
                                    </div>

                                    <div class="cust-qty-box cust-product-qty">
                                        <form
                                            action="{{ route('customer.cart.decrease', $product) }}"
                                            method="POST"
                                            data-cart-action
                                            class="m-0"
                                        >
                                            @csrf
                                            <button
                                                type="submit"
                                                class="btn btn-outline-danger cust-qty-btn"
                                                data-cart-decrease
                                                {{ ! $product->is_active || $cartQuantity <= 0 ? 'disabled' : '' }}
                                                aria-label="{{ __('Kurangi jumlah') }}"
                                            >
                                                <i class="fa-solid fa-minus"></i>
                                            </button>
                                        </form>

                                        <span class="fw-bold small text-dark text-center" style="min-width: 18px;" data-cart-quantity>
                                            {{ $cartQuantity }}
                                        </span>

                                        <form
                                            action="{{ route('customer.cart.increase', $product) }}"
                                            method="POST"
                                            data-cart-action
                                            class="m-0"
                                        >
                                            @csrf
                                            <button
                                                type="submit"
                                                class="btn btn-primary cust-qty-btn"
                                                {{ ! $product->is_active ? 'disabled' : '' }}
                                                aria-label="{{ __('Tambah jumlah') }}"
                                            >
                                                <i class="fa-solid fa-plus"></i>
                                            </button>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="col-12">
                            <div class="cust-empty">
                                <div class="cust-empty-icon">
                                    <i class="fa-solid fa-box-open"></i>
                                </div>
                                <h6 class="fw-bold text-dark mb-1">{{ __('Belum ada menu yang sesuai') }}</h6>
                                <p class="text-muted small mb-0">{{ __('Coba ubah filter kategori, etalase, atau kata kunci pencarian.') }}</p>
                            </div>
                        </div>
                    @endforelse
                </div>
            </section>
        @empty
            <div class="cust-empty">
                <div class="cust-empty-icon">
                    <i class="fa-solid fa-store-slash"></i>
                </div>
                <h6 class="fw-bold text-dark mb-1">{{ __('Belum ada outlet yang dipilih') }}</h6>
                <p class="text-muted small mb-3">{{ __('Pilih minimal satu outlet terlebih dahulu untuk melihat daftar menu.') }}</p>
                <a href="{{ route('customer.tenants') }}" class="btn btn-primary rounded-pill px-4 fw-semibold">
                    {{ __('Pilih Outlet') }}
                </a>
            </div>
        @endforelse

        {{-- Floating Cart Bar --}}
        @if ($tenants->isNotEmpty())
            <a href="{{ route('customer.cart') }}" class="cust-floating-cart d-flex justify-content-between align-items-center gap-3 mt-3">
                <div class="d-flex align-items-center gap-2 min-w-0">
                    <span class="badge bg-white text-primary rounded-pill px-2 py-1 fw-bold" style="font-size: 0.78rem;" data-products-cart-count>
                        {{ $cartItemsCount }}
                    </span>
                    <div class="lh-sm min-w-0">
                        <div class="fw-bold" style="font-size: 0.92rem;">{{ __('Lihat Keranjang') }}</div>
                        <div class="small" style="opacity: 0.85;">{{ __('Cek pesanan & lanjut bayar') }}</div>
                    </div>
                </div>
                <i class="fa-solid fa-arrow-right fs-6 flex-shrink-0"></i>
            </a>
        @endif
    </div>
@endsection
