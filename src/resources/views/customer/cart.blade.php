@extends('layouts.customerorders')

@section('title', __('Keranjang Belanja'))

@section('customer-content')
    @php
        $grandTotal = 0;
        $totalItems = 0;
        $hasUnavailableItems = false;

        foreach ($cart as $cTenant) {
            foreach ($cTenant['items'] ?? [] as $cItem) {
                $totalItems += (int) ($cItem['quantity'] ?? 0);
            }
        }
    @endphp

    <div id="customer-cart-content" data-customer-cart>
        {{-- Compact Top Header --}}
        <div class="d-flex justify-content-between align-items-center gap-2 mb-3">
            <a href="{{ route('customer.products') }}" class="btn btn-sm btn-white bg-white border rounded-pill px-3 fw-semibold text-dark">
                <i class="fa-solid fa-arrow-left me-1"></i>
                {{ __('Tambah Menu') }}
            </a>
            <span class="badge bg-primary-subtle text-primary rounded-pill px-3 py-1 fw-semibold" style="font-size: 0.75rem;">
                {{ __(':count item', ['count' => $totalItems]) }}
            </span>
        </div>

        <div class="mb-3">
            <h4 class="fw-bold mb-0 text-dark" style="letter-spacing: -0.02em;">
                {{ __('Keranjang') }}
            </h4>
            <p class="text-muted small mb-0">
                {{ __('Periksa pesananmu sebelum lanjut ke checkout.') }}
            </p>
        </div>

        <div class="row g-3 g-lg-4">
            {{-- Left Column: Cart Items by Outlet --}}
            <div class="col-lg-8">
                @forelse ($cart as $tenantId => $tenantCart)
                    @php
                        $tenant = $tenants->get($tenantId);
                        $tenantActive = $tenant && $tenant->is_active;
                        $tenantSubtotal = 0;
                    @endphp

                    <div class="cust-card overflow-hidden mb-3" data-cart-tenant="{{ $tenantId }}">
                        {{-- Outlet Header --}}
                        <div class="px-3 py-2 border-bottom d-flex justify-content-between align-items-center gap-2 {{ $tenantActive ? 'bg-light' : 'bg-danger-subtle' }}">
                            <div class="d-flex align-items-center gap-2 min-w-0">
                                <span class="rounded-3 bg-white border text-primary d-inline-flex align-items-center justify-content-center flex-shrink-0" style="width: 32px; height: 32px;">
                                    <i class="fa-solid fa-store" style="font-size: 0.85rem;"></i>
                                </span>
                                <span class="fw-bold text-dark text-truncate" style="font-size: 0.92rem;">
                                    {{ $tenantCart['tenant_name'] }}
                                </span>
                            </div>
                            <span class="badge rounded-pill flex-shrink-0 {{ $tenantActive ? 'bg-success-subtle text-success' : 'bg-danger text-white' }}" style="font-size: 10px;">
                                <i class="fa-solid {{ $tenantActive ? 'fa-circle-check' : 'fa-circle-exclamation' }} me-1"></i>
                                {{ $tenantActive ? __('Buka') : __('Tutup') }}
                            </span>
                        </div>

                        <div class="p-3">
                            <div class="d-flex flex-column gap-3">
                                @foreach ($tenantCart['items'] as $productId => $item)
                                    @php
                                        $product = $tenant?->products->firstWhere('id', $productId);
                                        $productActive = $product && $product->is_active && $tenantActive;

                                        $quantity = (int) $item['quantity'];
                                        $unitPrice = (float) $item['unit_price'];
                                        $itemSubtotal = $unitPrice * $quantity;
                                        $tenantSubtotal += $itemSubtotal;

                                        if (! $productActive) {
                                            $hasUnavailableItems = true;
                                        }

                                        $image = ! empty($item['image'])
                                            ? asset('storage/' . $item['image'])
                                            : asset('img-dummy/supermarket.png');
                                    @endphp

                                    <div class="d-flex gap-3 pb-3 border-bottom" data-cart-item="{{ $productId }}">
                                        <img
                                            src="{{ $image }}"
                                            class="rounded-3 object-fit-cover flex-shrink-0 bg-light"
                                            alt="{{ $item['product_name'] }}"
                                            style="width: 68px; height: 68px;"
                                        >

                                        <div class="flex-grow-1 min-w-0 d-flex flex-column justify-content-between">
                                            <div class="d-flex justify-content-between align-items-start gap-2">
                                                <div class="min-w-0">
                                                    <div class="fw-bold text-dark text-truncate" style="font-size: 0.9rem;">
                                                        {{ $item['product_name'] }}
                                                    </div>
                                                    <div class="d-flex align-items-center gap-2 flex-wrap">
                                                        <span class="text-muted small" style="font-variant-numeric: tabular-nums;">
                                                            Rp {{ number_format($unitPrice, 0, ',', '.') }}
                                                        </span>
                                                        @unless ($productActive)
                                                            <span class="badge bg-danger-subtle text-danger rounded-pill" style="font-size: 10px;">
                                                                {{ __('Tidak Tersedia') }}
                                                            </span>
                                                        @endunless
                                                    </div>
                                                </div>

                                                <form action="{{ route('customer.cart.remove', $productId) }}" method="POST" data-cart-action class="m-0 flex-shrink-0">
                                                    @csrf
                                                    <button
                                                        type="submit"
                                                        class="btn btn-sm btn-light text-danger rounded-circle d-inline-flex align-items-center justify-content-center"
                                                        style="width: 28px; height: 28px; padding: 0;"
                                                        title="{{ __('Hapus produk') }}"
                                                        aria-label="{{ __('Hapus produk') }}"
                                                    >
                                                        <i class="fa-solid fa-trash-can" style="font-size: 11px;"></i>
                                                    </button>
                                                </form>
                                            </div>

                                            <div class="d-flex justify-content-between align-items-center gap-2 mt-2">
                                                <span class="fw-bold text-dark small" style="font-variant-numeric: tabular-nums;" data-cart-item-subtotal>
                                                    Rp {{ number_format($itemSubtotal, 0, ',', '.') }}
                                                </span>

                                                @if ($product)
                                                    <div class="cust-qty-box" style="gap: 0.45rem; padding: 0.16rem;">
                                                        <form action="{{ route('customer.cart.decrease', $productId) }}" method="POST" data-cart-action class="m-0">
                                                            @csrf
                                                            <button
                                                                type="submit"
                                                                class="btn btn-outline-secondary cust-qty-btn"
                                                                style="width: 26px; height: 26px; font-size: 0.7rem;"
                                                                data-cart-decrease
                                                                {{ $quantity <= 1 ? 'disabled' : '' }}
                                                                aria-label="{{ __('Kurangi jumlah') }}"
                                                            >
                                                                <i class="fa-solid fa-minus"></i>
                                                            </button>
                                                        </form>

                                                        <span class="fw-bold small text-dark text-center" style="min-width: 16px;" data-cart-quantity>
                                                            {{ $quantity }}
                                                        </span>

                                                        <form action="{{ route('customer.cart.increase', $productId) }}" method="POST" data-cart-action class="m-0">
                                                            @csrf
                                                            <button
                                                                type="submit"
                                                                class="btn btn-primary cust-qty-btn"
                                                                style="width: 26px; height: 26px; font-size: 0.7rem;"
                                                                data-cart-increase
                                                                {{ ! $productActive ? 'disabled' : '' }}
                                                                aria-label="{{ __('Tambah jumlah') }}"
                                                            >
                                                                <i class="fa-solid fa-plus"></i>
                                                            </button>
                                                        </form>
                                                    </div>
                                                @else
                                                    <span class="fw-bold small px-2" data-cart-quantity>{{ $quantity }}</span>
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>

                            <div class="d-flex justify-content-between align-items-center pt-3">
                                <span class="small fw-semibold text-muted">
                                    {{ __('Subtotal outlet') }}
                                </span>
                                <span class="fw-bold text-dark" style="font-variant-numeric: tabular-nums;" data-tenant-subtotal>
                                    Rp {{ number_format($tenantSubtotal, 0, ',', '.') }}
                                </span>
                            </div>

                            @php
                                $grandTotal += $tenantSubtotal;
                            @endphp

                            @unless ($tenantActive)
                                <div class="text-danger small fw-semibold mt-2">
                                    <i class="fa-solid fa-triangle-exclamation me-1"></i>
                                    {{ __('Outlet sedang tidak menerima pesanan. Hapus item ini untuk melanjutkan.') }}
                                </div>
                            @endunless
                        </div>
                    </div>
                @empty
                    <div class="cust-empty py-5">
                        <div class="cust-empty-icon">
                            <i class="fa-solid fa-basket-shopping"></i>
                        </div>
                        <h6 class="fw-bold text-dark mb-1">{{ __('Keranjang masih kosong') }}</h6>
                        <p class="text-muted small mb-4">
                            {{ __('Yuk, pilih makanan atau minuman favoritmu dari outlet yang tersedia.') }}
                        </p>
                        <a href="{{ route('customer.tenants') }}" class="btn btn-primary rounded-pill px-4 py-2 fw-semibold">
                            <i class="fa-solid fa-utensils me-1"></i>
                            {{ __('Mulai Belanja') }}
                        </a>
                    </div>
                @endforelse
            </div>

            {{-- Right Column: Desktop Sticky Order Summary --}}
            <div class="col-lg-4 d-none d-lg-block">
                <div class="cust-card p-4 sticky-top" style="top: 84px; z-index: 10;">
                    <h6 class="fw-bold text-dark mb-3">{{ __('Ringkasan Pembayaran') }}</h6>

                    @if (! empty($cart))
                        <div class="d-flex flex-column gap-3 mb-3 pb-3 border-bottom">
                            @foreach ($cart as $tenantId => $tenantCart)
                                @php
                                    $summarySubtotal = 0;
                                @endphp
                                <div>
                                    <div class="fw-semibold small text-dark mb-1">{{ $tenantCart['tenant_name'] }}</div>
                                    @foreach ($tenantCart['items'] as $item)
                                        @php
                                            $lineSubtotal = (float) $item['unit_price'] * (int) $item['quantity'];
                                            $summarySubtotal += $lineSubtotal;
                                        @endphp
                                        <div class="d-flex justify-content-between align-items-center small text-muted mb-1">
                                            <span class="text-truncate me-2">{{ $item['product_name'] }} × {{ $item['quantity'] }}</span>
                                            <span style="font-variant-numeric: tabular-nums;">Rp {{ number_format($lineSubtotal, 0, ',', '.') }}</span>
                                        </div>
                                    @endforeach
                                </div>
                            @endforeach
                        </div>
                    @endif

                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <span class="text-muted small">{{ __('Total Pembayaran') }}</span>
                        <span class="fs-4 fw-bold text-primary" style="font-variant-numeric: tabular-nums;" data-cart-grand-total>
                            Rp {{ number_format($grandTotal, 0, ',', '.') }}
                        </span>
                    </div>

                    <div class="p-2 px-3 rounded-3 bg-light border text-muted small mb-3">
                        <i class="fa-solid fa-circle-info text-primary me-1"></i>
                        {{ __('Satu pembayaran untuk seluruh outlet pilihanmu.') }}
                    </div>

                    <a
                        href="{{ route('customer.checkout') }}"
                        class="btn btn-primary w-100 rounded-pill py-2 fw-semibold {{ empty($cart) || $hasUnavailableItems ? 'disabled' : '' }}"
                    >
                        {{ __('Lanjut ke Checkout') }}
                        <i class="fa-solid fa-arrow-right ms-1"></i>
                    </a>

                    @if ($hasUnavailableItems)
                        <div class="text-danger small mt-2">
                            <i class="fa-solid fa-triangle-exclamation me-1"></i>
                            {{ __('Hapus produk yang tidak tersedia sebelum melanjutkan.') }}
                        </div>
                    @endif
                </div>
            </div>
        </div>

        {{-- Mobile Sticky Checkout Bar (sits above fixed bottom nav) --}}
        @if (! empty($cart))
            <div class="d-lg-none mt-3">
                @if ($hasUnavailableItems)
                    <div class="alert alert-danger rounded-4 border-0 small py-2 px-3 mb-2">
                        <i class="fa-solid fa-triangle-exclamation me-1"></i>
                        {{ __('Hapus produk yang tidak tersedia sebelum melanjutkan.') }}
                    </div>
                @endif

                <a
                    href="{{ route('customer.checkout') }}"
                    class="cust-floating-cart d-flex justify-content-between align-items-center gap-3 {{ $hasUnavailableItems ? 'disabled opacity-75' : '' }}"
                >
                    <div class="lh-sm">
                        <div class="small" style="opacity: 0.85;">{{ __('Total Pembayaran') }}</div>
                        <div class="fw-bold fs-5" style="font-variant-numeric: tabular-nums;">
                            Rp {{ number_format($grandTotal, 0, ',', '.') }}
                        </div>
                    </div>
                    <span class="btn btn-light btn-sm rounded-pill px-3 fw-bold text-primary flex-shrink-0">
                        {{ __('Checkout') }}
                        <i class="fa-solid fa-arrow-right ms-1"></i>
                    </span>
                </a>
            </div>
        @endif
    </div>
@endsection
