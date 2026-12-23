@extends('layouts.customerorders')

@section('title', __('Keranjang Belanja'))

@section('customer-content')
    @php
        $grandTotal = 0;
        $hasUnavailableItems = false;
    @endphp

    <div id="customer-cart-content" data-customer-cart>
        {{-- Header --}}
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end gap-3 mb-4">
            <div class="d-flex align-items-center gap-3">
                <span class="cust-page-icon">
                    <i class="fa-solid fa-basket-shopping"></i>
                </span>
                <div>
                    <h2 class="fw-bold mb-0 text-dark">
                        {{ __('Keranjang') }} <span class="text-primary">{{ __('Belanja') }}</span>
                    </h2>
                    <p class="text-muted small mb-0">
                        {{ __('Periksa kembali jumlah menu dan outlet pilihanmu sebelum checkout.') }}
                    </p>
                </div>
            </div>

            <a href="{{ route('customer.products') }}" class="btn btn-sm btn-outline-secondary rounded-pill px-3 fw-semibold align-self-start align-self-md-auto">
                <i class="fa-solid fa-arrow-left me-1"></i>
                {{ __('Tambah Menu Lain') }}
            </a>
        </div>

        <div class="row g-4">
            {{-- Left Column: Cart Items by Outlet --}}
            <div class="col-lg-8">
                @forelse ($cart as $tenantId => $tenantCart)
                    @php
                        $tenant = $tenants->get($tenantId);
                        $tenantActive = $tenant && $tenant->is_active;
                        $tenantSubtotal = 0;
                    @endphp

                    <div class="cust-card overflow-hidden mb-3" data-cart-tenant="{{ $tenantId }}">
                        <div class="px-3 px-md-4 py-2 d-flex justify-content-between align-items-center {{ $tenantActive ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger' }}">
                            <span class="fw-semibold small">
                                <i class="fa-solid {{ $tenantActive ? 'fa-circle-check' : 'fa-circle-exclamation' }} me-1"></i>
                                {{ $tenantActive ? __('Outlet masih menerima pesanan') : __('Outlet sedang tidak tersedia') }}
                            </span>
                        </div>

                        <div class="p-3 p-md-4">
                            <div class="d-flex align-items-center gap-2 mb-3">
                                <span class="rounded-3 bg-light text-primary d-inline-flex align-items-center justify-content-center" style="width: 34px; height: 34px;">
                                    <i class="fa-solid fa-store"></i>
                                </span>
                                <h6 class="fw-bold text-dark mb-0">{{ $tenantCart['tenant_name'] }}</h6>
                            </div>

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

                                    <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-3 pb-3 border-bottom" data-cart-item="{{ $productId }}">
                                        <div class="d-flex align-items-center gap-3 min-w-0">
                                            <img
                                                src="{{ $image }}"
                                                class="rounded-3 object-fit-cover border flex-shrink-0"
                                                alt="{{ $item['product_name'] }}"
                                                style="width: 72px; height: 60px;"
                                            >
                                            <div class="min-w-0">
                                                <div class="d-flex align-items-center flex-wrap gap-1">
                                                    <span class="fw-bold text-dark small">{{ $item['product_name'] }}</span>
                                                    <span class="badge rounded-pill {{ $productActive ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger' }}" style="font-size: 10px;">
                                                        {{ $productActive ? __('Tersedia') : __('Tidak Tersedia') }}
                                                    </span>
                                                </div>
                                                <div class="text-muted small" style="font-variant-numeric: tabular-nums;">
                                                    Rp {{ number_format($unitPrice, 0, ',', '.') }}
                                                </div>
                                            </div>
                                        </div>

                                        <div class="d-flex align-items-center justify-content-between justify-content-sm-end gap-2">
                                            @if ($product)
                                                <div class="cust-qty-box">
                                                    <form action="{{ route('customer.cart.decrease', $productId) }}" method="POST" data-cart-action class="m-0">
                                                        @csrf
                                                        <button
                                                            type="submit"
                                                            class="btn btn-outline-secondary cust-qty-btn"
                                                            data-cart-decrease
                                                            {{ $quantity <= 1 ? 'disabled' : '' }}
                                                            aria-label="{{ __('Kurangi jumlah') }}"
                                                        >
                                                            <i class="fa-solid fa-minus"></i>
                                                        </button>
                                                    </form>

                                                    <span class="fw-bold small text-dark text-center" style="min-width: 18px;" data-cart-quantity>
                                                        {{ $quantity }}
                                                    </span>

                                                    <form action="{{ route('customer.cart.increase', $productId) }}" method="POST" data-cart-action class="m-0">
                                                        @csrf
                                                        <button
                                                            type="submit"
                                                            class="btn btn-primary cust-qty-btn"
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

                                            <form action="{{ route('customer.cart.remove', $productId) }}" method="POST" data-cart-action class="m-0">
                                                @csrf
                                                <button
                                                    type="submit"
                                                    class="btn btn-sm btn-light border text-danger rounded-circle"
                                                    style="width: 32px; height: 32px; padding: 0;"
                                                    title="{{ __('Hapus produk') }}"
                                                >
                                                    <i class="fa-solid fa-trash-can" style="font-size: 12px;"></i>
                                                </button>
                                            </form>

                                            <span class="fw-bold small text-dark text-end ms-1" style="min-width: 82px; font-variant-numeric: tabular-nums;" data-cart-item-subtotal>
                                                Rp {{ number_format($itemSubtotal, 0, ',', '.') }}
                                            </span>
                                        </div>
                                    </div>
                                @endforeach
                            </div>

                            <div class="d-flex justify-content-between align-items-center pt-3">
                                <span class="small fw-semibold text-muted">
                                    {{ __('Subtotal :name', ['name' => $tenantCart['tenant_name']]) }}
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
                        <div class="display-5 text-secondary mb-3">
                            <i class="fa-solid fa-basket-shopping"></i>
                        </div>
                        <h5 class="fw-bold text-dark mb-1">{{ __('Keranjang masih kosong') }}</h5>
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

            {{-- Right Column: Sticky Order Summary --}}
            <div class="col-lg-4">
                <div class="cust-card p-3 p-md-4 sticky-top" style="top: 86px; z-index: 10;">
                    <h6 class="fw-bold text-dark mb-3">{{ __('Ringkasan Pesanan') }}</h6>

                    @if (! empty($cart))
                        <div class="d-flex flex-column gap-3 mb-3">
                            @foreach ($cart as $tenantId => $tenantCart)
                                @php
                                    $summarySubtotal = 0;
                                @endphp
                                <div class="pb-2 border-bottom">
                                    <div class="fw-semibold small text-dark mb-2">{{ $tenantCart['tenant_name'] }}</div>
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
                                    <div class="d-flex justify-content-between align-items-center small fw-semibold text-dark mt-2">
                                        <span>{{ __('Subtotal') }}</span>
                                        <span style="font-variant-numeric: tabular-nums;">Rp {{ number_format($summarySubtotal, 0, ',', '.') }}</span>
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @endif

                    <div class="mb-3">
                        <div class="small text-muted">{{ __('Total Pembayaran') }}</div>
                        <div class="fs-3 fw-bold text-primary" style="font-variant-numeric: tabular-nums;" data-cart-grand-total>
                            Rp {{ number_format($grandTotal, 0, ',', '.') }}
                        </div>
                    </div>

                    <div class="p-2 px-3 rounded-3 bg-light border text-muted small mb-3">
                        <i class="fa-solid fa-circle-info text-primary me-1"></i>
                        {{ __('Pembayaran dilakukan dalam satu transaksi untuk seluruh outlet pilihanmu.') }}
                    </div>

                    <a
                        href="{{ route('customer.checkout') }}"
                        class="btn btn-primary w-100 rounded-pill py-2 fw-semibold {{ empty($cart) || $hasUnavailableItems ? 'disabled' : '' }}"
                    >
                        {{ __('Lanjut ke Checkout') }}
                        <i class="fa-solid fa-arrow-right-long ms-1"></i>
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
    </div>
@endsection
