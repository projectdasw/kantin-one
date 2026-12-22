@extends('layouts.customerorders')

@section('title', __('Daftar Produk'))

@section('customer-content')
    <div class="container p-0 mb-3" data-customer-products>

        {{-- Header --}}
        <div class="container d-flex justify-content-between align-items-center mb-4">
            <div>
                <h2 class="my-2" style="font-weight: 800; color: var(--text-main);">
                    {{ __('Pilih') }} <span style="color: var(--primary);">{{ __('Produk') }}</span>
                </h2>

                <span class="small" style="color: var(--text-muted);">
                    {{ __('Temukan makanan dan minuman favoritmu dari berbagai kantin.') }}
                </span>
            </div>

            <a href="{{ route('customer.tenants') }}" class="btn btn-sm btn-primary bg-gradient">
                <i class="fa-solid fa-arrow-left-long me-1"></i>
                <span>{{ __('Ubah Pilihan Kantin') }}</span>
            </a>
        </div>

        <div class="container">

            {{-- Pencarian & Filter Kategori / Etalase --}}
            <form method="GET" action="{{ route('customer.products') }}" class="row g-2 align-items-center mb-4">
                <div class="col-md-5">
                    <div class="input-group shadow-sm">
                        <span class="input-group-text bg-white border-0">
                            <i class="fa-solid fa-magnifying-glass"></i>
                        </span>
                        <input
                            type="search"
                            name="search"
                            value="{{ $search ?? '' }}"
                            class="form-control border-0"
                            placeholder="{{ __('Cari produk dari seluruh kantin') }}"
                            aria-label="{{ __('Cari produk') }}"
                        >
                    </div>
                </div>

                <div class="col-6 col-md-3">
                    <select name="category_id" class="form-select border-0 shadow-sm" onchange="this.form.submit()">
                        <option value="">{{ __('Semua Kategori') }}</option>
                        @foreach (($categories ?? collect()) as $category)
                            <option value="{{ $category->id }}" @selected(($categoryId ?? '') === $category->id)>
                                {{ $category->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-6 col-md-2">
                    <select name="showcase_id" class="form-select border-0 shadow-sm" onchange="this.form.submit()">
                        <option value="">{{ __('Semua Etalase') }}</option>
                        @foreach (($showcases ?? collect()) as $showcase)
                            <option value="{{ $showcase->id }}" @selected(($showcaseId ?? '') === $showcase->id)>
                                {{ $showcase->name }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="col-md-2 d-flex gap-2">
                    <button type="submit" class="btn btn-primary w-100 shadow-sm">
                        {{ __('Filter') }}
                    </button>
                    @if (($search ?? '') !== '' || ($categoryId ?? '') !== '' || ($showcaseId ?? '') !== '')
                        <a href="{{ route('customer.products') }}" class="btn btn-outline-secondary shadow-sm" title="{{ __('Reset') }}">
                            <i class="fa-solid fa-rotate-left"></i>
                        </a>
                    @endif
                </div>
            </form>

            {{-- Daftar Kantin dan Produk --}}
            @forelse ($tenants as $tenant)

                <div class="mb-5">

                    {{-- Informasi Kantin --}}
                    <div class="d-flex align-items-center mb-3">
                        <h3 class="bg-light px-2 py-1 rounded-3 me-3 border-0">
                            <i class="fa-solid fa-store" style="color: var(--primary);"></i>
                        </h3>

                        <div class="d-flex flex-column align-items-start">
                            <span class="badge d-flex justify-content-center align-items-center
                                {{ $tenant->is_active ? 'text-success' : 'text-secondary' }}
                                bg-white border border-1">
                                <i class="fa-solid fa-circle me-1" style="font-size: 8px;"></i>
                                <span>{{ $tenant->is_active ? __('Kantin Buka') : __('Kantin Tutup') }}</span>
                            </span>

                            <h4 class="my-1 fw-bold" style="color: var(--text-main);">
                                {{ $tenant->name }}
                            </h4>

                            <span class="small" style="color: var(--text-muted);">
                                {{ $tenant->description ?: __('Temukan makanan dan minuman favoritmu dari kantin ini.') }}
                            </span>
                        </div>
                    </div>

                    {{-- Produk Kantin --}}
                    <div class="container p-0">
                        <div class="row row-cols-1 row-cols-md-3 g-3">

                            @forelse ($tenant->products as $product)

                                @php
                                    $cartQuantity = session(
                                        'customer_cart.' . $tenant->id . '.items.' . $product->id . '.quantity',
                                        0
                                    );
                                @endphp

                                <div class="col">
                                    <div class="card h-100 border-0 rounded-4 shadow-sm position-relative">

                                        {{-- Status Produk --}}
                                        <div class="position-absolute top-0 end-0 m-3">
                                            <span class="badge d-flex justify-content-center align-items-center
                                                {{ $product->is_active ? 'text-success' : 'text-danger' }}
                                                bg-white border border-1">
                                                <span class="small">
                                                    {{ $product->is_active ? __('Tersedia') : __('Tidak Tersedia') }}
                                                </span>
                                            </span>
                                        </div>

                                        {{-- Gambar Produk --}}
                                        <img
                                            src="{{ $product->image
                                                ? asset('storage/' . $product->image)
                                                : asset('img-dummy/supermarket.png') }}"
                                            class="card-img-top"
                                            alt="{{ $product->name }}"
                                        >

                                        <div class="card-body d-flex flex-column">

                                            <div class="d-flex flex-wrap gap-1 mb-2">
                                                @if ($product->category)
                                                    <span class="badge bg-light text-dark border small">
                                                        {{ $product->category->name }}
                                                    </span>
                                                @endif
                                                @if ($product->showcase)
                                                    <span class="badge bg-primary-subtle text-primary small">
                                                        {{ $product->showcase->name }}
                                                    </span>
                                                @endif
                                            </div>

                                            <h6 class="card-title fw-bold mb-1">
                                                {{ $product->name }}
                                            </h6>

                                            <div class="fw-bold text-success mb-2">
                                                Rp {{ number_format((float) $product->price, 0, ',', '.') }}
                                            </div>

                                            <p class="card-text text-muted small m-0 flex-grow-1">
                                                {{ $product->description ?: __('Belum ada deskripsi produk.') }}
                                            </p>

                                            <hr>

                                            {{-- Kontrol Keranjang --}}
                                            <div class="d-flex justify-content-center align-items-center gap-3">

                                                <form
                                                    action="{{ route('customer.cart.decrease', $product) }}"
                                                    method="POST"
                                                    data-cart-action
                                                >
                                                    @csrf

                                                    <button
                                                        type="submit"
                                                        class="btn btn-sm btn-danger bg-gradient"
                                                        data-cart-decrease
                                                        {{ !$product->is_active || $cartQuantity <= 0 ? 'disabled' : '' }}
                                                    >
                                                        <i class="fa-solid fa-minus"></i>
                                                    </button>
                                                </form>

                                                <span class="fw-bold" data-cart-quantity>
                                                    {{ $cartQuantity }}
                                                </span>

                                                <form
                                                    action="{{ route('customer.cart.increase', $product) }}"
                                                    method="POST"
                                                    data-cart-action
                                                >
                                                    @csrf

                                                    <button
                                                        type="submit"
                                                        class="btn btn-sm btn-success bg-gradient"
                                                        {{ !$product->is_active ? 'disabled' : '' }}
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
                                    <div class="alert alert-light text-center rounded-4">
                                        <i class="fa-solid fa-box-open fs-2 mb-2"></i>
                                        <p class="mb-0">
                                            {{ __('Belum ada produk yang sesuai dari kantin ini.') }}
                                        </p>
                                    </div>
                                </div>

                            @endforelse

                        </div>
                    </div>
                </div>

                @if (!$loop->last)
                    <hr class="my-4">
                @endif

            @empty

                <div class="alert alert-light text-center rounded-4">
                    <i class="fa-solid fa-store-slash fs-2 mb-2"></i>
                    <p class="mb-0">
                        {{ __('Belum ada kantin yang dipilih.') }}
                    </p>
                </div>

            @endforelse

        </div>
    </div>
@endsection
