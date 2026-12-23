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
        {{-- Stepper + Header --}}
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end gap-3 mb-4">
            <div>
                <div class="cust-stepper mb-2">
                    <span class="cust-step-pill done"><i class="fa-solid fa-check"></i> {{ __('1. Layanan & Meja') }}</span>
                    <span class="cust-step-pill done"><i class="fa-solid fa-check"></i> {{ __('2. Pilih Outlet') }}</span>
                    <span class="cust-step-pill active">{{ __('3. Pilih Menu') }}</span>
                </div>
                <h2 class="fw-bold mb-1 text-dark">
                    {{ __('Pilih') }} <span class="text-primary">{{ __('Menu') }}</span>
                </h2>
                <p class="text-muted small mb-0">
                    {{ __('Temukan makanan dan minuman favoritmu dari outlet pilihan.') }}
                </p>
            </div>

            <div class="d-flex flex-wrap gap-2">
                <a href="{{ route('customer.tenants') }}" class="btn btn-sm btn-outline-secondary rounded-pill px-3 fw-semibold">
                    <i class="fa-solid fa-arrow-left me-1"></i>
                    {{ __('Ubah Outlet') }}
                </a>
                <a href="{{ route('customer.cart') }}" class="btn btn-sm btn-primary rounded-pill px-3 fw-semibold">
                    <i class="fa-solid fa-basket-shopping me-1"></i>
                    {{ __('Lihat Keranjang') }} (<span data-products-cart-count>{{ $cartItemsCount }}</span>)
                </a>
            </div>
        </div>

        {{-- Search & Filter Bar --}}
        <div class="cust-card p-3 mb-4">
            <form method="GET" action="{{ route('customer.products') }}" class="row g-2 align-items-center">
                <div class="col-12 col-md-5">
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-white border-end-0 text-muted">
                            <i class="fa-solid fa-magnifying-glass"></i>
                        </span>
                        <input
                            type="search"
                            name="search"
                            value="{{ $search ?? '' }}"
                            class="form-control border-start-0"
                            placeholder="{{ __('Cari nama atau deskripsi menu...') }}"
                            aria-label="{{ __('Cari produk') }}"
                        >
                    </div>
                </div>

                <div class="col-6 col-md-3">
                    <select name="category_id" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="">{{ __('Semua Kategori') }}</option>
                        @foreach (($categories ?? collect()) as $category)
                            <option value="{{ $category->id }}" @selected(($categoryId ?? '') === $category->id)>
                                {{ $category->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-6 col-md-2">
                    <select name="showcase_id" class="form-select form-select-sm" onchange="this.form.submit()">
                        <option value="">{{ __('Semua Etalase') }}</option>
                        @foreach (($showcases ?? collect()) as $showcase)
                            <option value="{{ $showcase->id }}" @selected(($showcaseId ?? '') === $showcase->id)>
                                {{ $showcase->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-12 col-md-2 d-flex gap-1">
                    <button type="submit" class="btn btn-sm btn-primary w-100 rounded-3 fw-semibold">
                        {{ __('Filter') }}
                    </button>
                    @if ($hasActiveFilter)
                        <a href="{{ route('customer.products') }}" class="btn btn-sm btn-light border rounded-3" title="{{ __('Reset') }}">
                            <i class="fa-solid fa-rotate-left"></i>
                        </a>
                    @endif
                </div>
            </form>
        </div>

        {{-- Outlets & Products --}}
        @forelse ($tenants as $tenant)
            <section class="mb-5">
                {{-- Outlet Header --}}
                <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">
                    <div class="d-flex align-items-center gap-3">
                        <span class="cust-page-icon">
                            <i class="fa-solid fa-store"></i>
                        </span>
                        <div>
                            <div class="d-flex align-items-center gap-2 flex-wrap">
                                <h4 class="fw-bold mb-0 text-dark">{{ $tenant->name }}</h4>
                                <span class="badge {{ $tenant->is_active ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' }} rounded-pill px-2 py-1" style="font-size: 11px;">
                                    <i class="fa-solid fa-circle me-1" style="font-size: 7px;"></i>
                                    {{ $tenant->is_active ? __('Buka') : __('Tutup') }}
                                </span>
                            </div>
                            <div class="text-muted small">
                                {{ $tenant->description ?: __('Pilih makanan dan minuman favoritmu dari outlet ini.') }}
                            </div>
                        </div>
                    </div>
                    <span class="badge bg-light text-muted border rounded-pill px-3 py-1">
                        {{ __(':count menu', ['count' => $tenant->products->count()]) }}
                    </span>
                </div>

                {{-- Product Grid --}}
                <div class="row row-cols-1 row-cols-sm-2 row-cols-lg-3 g-3">
                    @forelse ($tenant->products as $product)
                        @php
                            $cartQuantity = session(
                                'customer_cart.' . $tenant->id . '.items.' . $product->id . '.quantity',
                                0
                            );
                        @endphp

                        <div class="col">
                            <div class="cust-card cust-card-hover h-100 d-flex flex-column position-relative overflow-hidden {{ ! $product->is_active ? 'opacity-75' : '' }}">
                                <div class="position-absolute top-0 end-0 m-3 z-1">
                                    <span class="badge bg-white border rounded-pill px-2 py-1 shadow-sm {{ $product->is_active ? 'text-success' : 'text-danger' }}" style="font-size: 11px;">
                                        {{ $product->is_active ? __('Tersedia') : __('Habis') }}
                                    </span>
                                </div>

                                <img
                                    src="{{ $product->image
                                        ? asset('storage/' . $product->image)
                                        : asset('img-dummy/supermarket.png') }}"
                                    class="cust-card-media"
                                    alt="{{ $product->name }}"
                                >

                                <div class="p-3 d-flex flex-column flex-grow-1">
                                    <div class="d-flex flex-wrap gap-1 mb-2">
                                        @if ($product->category)
                                            <span class="badge bg-light text-dark border fw-medium" style="font-size: 10px;">
                                                {{ $product->category->name }}
                                            </span>
                                        @endif
                                        @if ($product->showcase)
                                            <span class="badge bg-primary-subtle text-primary fw-medium" style="font-size: 10px;">
                                                {{ $product->showcase->name }}
                                            </span>
                                        @endif
                                    </div>

                                    <h6 class="fw-bold text-dark mb-1">{{ $product->name }}</h6>

                                    <p class="text-muted small mb-3 flex-grow-1">
                                        {{ $product->description ?: __('Menu pilihan siap disajikan segar untuk Anda.') }}
                                    </p>

                                    <div class="d-flex justify-content-between align-items-center pt-2 border-top gap-2">
                                        <div class="fw-bold text-primary" style="font-variant-numeric: tabular-nums;">
                                            Rp {{ number_format((float) $product->price, 0, ',', '.') }}
                                        </div>

                                        {{-- Cart Stepper --}}
                                        <div class="cust-qty-box">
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
                                                    {{ !$product->is_active || $cartQuantity <= 0 ? 'disabled' : '' }}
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
                                                    {{ !$product->is_active ? 'disabled' : '' }}
                                                    aria-label="{{ __('Tambah jumlah') }}"
                                                >
                                                    <i class="fa-solid fa-plus"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @empty
                        <div class="col-12">
                            <div class="cust-empty">
                                <div class="display-6 text-secondary mb-2"><i class="fa-solid fa-box-open"></i></div>
                                <h6 class="fw-semibold text-dark mb-1">{{ __('Belum ada menu yang sesuai') }}</h6>
                                <p class="text-muted small mb-0">{{ __('Coba ubah filter kategori, etalase, atau kata kunci pencarian.') }}</p>
                            </div>
                        </div>
                    @endforelse
                </div>
            </section>
        @empty
            <div class="cust-empty">
                <div class="display-6 text-secondary mb-2"><i class="fa-solid fa-store-slash"></i></div>
                <h6 class="fw-semibold text-dark mb-1">{{ __('Belum ada outlet yang dipilih') }}</h6>
                <p class="text-muted small mb-3">{{ __('Pilih minimal satu outlet terlebih dahulu untuk melihat daftar menu.') }}</p>
                <a href="{{ route('customer.tenants') }}" class="btn btn-primary rounded-pill px-4 fw-semibold">
                    {{ __('Pilih Outlet') }}
                </a>
            </div>
        @endforelse

        @if ($tenants->isNotEmpty())
            <div class="cust-sticky-bar p-3 d-flex justify-content-between align-items-center gap-3 mt-4">
                <div class="small">
                    <div class="fw-bold text-dark">{{ __('Sudah selesai memilih menu?') }}</div>
                    <div class="text-muted">{{ __('Lanjutkan ke keranjang untuk memeriksa pesananmu.') }}</div>
                </div>
                <a href="{{ route('customer.cart') }}" class="btn btn-primary rounded-pill px-4 py-2 fw-semibold flex-shrink-0">
                    <i class="fa-solid fa-basket-shopping me-1"></i>
                    {{ __('Keranjang') }}
                    <i class="fa-solid fa-arrow-right ms-1"></i>
                </a>
            </div>
        @endif
    </div>
@endsection
