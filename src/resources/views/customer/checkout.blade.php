@extends('layouts.customerorders')
@section('title', __('Checkout Pesanan'))
@section('customer-content')
    {{-- Header --}}
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end gap-3 mb-4">
        <div class="d-flex align-items-center gap-3">
            <span class="cust-page-icon">
                <i class="fa-solid fa-cash-register"></i>
            </span>
            <div>
                <h2 class="fw-bold mb-0 text-dark">
                    {{ __('Checkout') }} <span class="text-primary">{{ __('Pesanan') }}</span>
                </h2>
                <p class="text-muted small mb-0">
                    {{ __('Lengkapi data pemesan dan periksa rincian sebelum membuat pesanan.') }}
                </p>
            </div>
        </div>

        <a href="{{ route('customer.cart') }}" class="btn btn-sm btn-outline-secondary rounded-pill px-3 fw-semibold align-self-start align-self-md-auto">
            <i class="fa-solid fa-arrow-left me-1"></i>
            {{ __('Kembali ke Keranjang') }}
        </a>
    </div>

    <form action="{{ route('customer.checkout.place-order') }}" method="POST">
        @csrf

        <div class="row g-4">
            {{-- Left Column: Order Items & Per-Outlet Notes --}}
            <div class="col-lg-8">
                @if ($hasUnavailableItems)
                    <div class="alert alert-warning rounded-4 border-0 shadow-sm mb-3" role="alert">
                        <div class="d-flex align-items-start gap-2">
                            <i class="fa-solid fa-triangle-exclamation mt-1"></i>
                            <div>
                                <strong>{{ __('Ada produk yang tidak tersedia.') }}</strong>
                                <div class="small">
                                    {{ __('Beberapa produk dalam keranjang sudah tidak tersedia atau outlet sedang nonaktif. Silakan kembali ke keranjang untuk menyesuaikannya.') }}
                                </div>
                            </div>
                        </div>
                    </div>
                @endif

                @foreach ($cart as $tenantId => $tenantCart)
                    @php
                        $tenant = $tenants->get($tenantId);
                        $tenantSubtotal = 0;
                    @endphp

                    <div class="cust-card p-3 p-md-4 mb-3">
                        <div class="d-flex align-items-center gap-2 mb-3 pb-2 border-bottom">
                            <span class="rounded-3 bg-light text-primary d-inline-flex align-items-center justify-content-center" style="width: 34px; height: 34px;">
                                <i class="fa-solid fa-store"></i>
                            </span>
                            <h6 class="fw-bold text-dark mb-0">{{ $tenantCart['tenant_name'] }}</h6>
                        </div>

                        <div class="d-flex flex-column gap-3 mb-3">
                            @foreach ($tenantCart['items'] as $productId => $item)
                                @php
                                    $product = $tenant?->products->firstWhere('id', $productId);
                                    $unitPrice = (float) ($product?->price ?? $item['unit_price']);
                                    $quantity = (int) $item['quantity'];
                                    $subtotal = $unitPrice * $quantity;
                                    $tenantSubtotal += $subtotal;
                                    $image = ! empty($item['image'])
                                        ? asset('storage/' . $item['image'])
                                        : asset('img-dummy/supermarket.png');
                                @endphp

                                <div class="d-flex justify-content-between align-items-center gap-3 {{ !($item['is_available'] ?? false) ? 'opacity-50' : '' }}">
                                    <div class="d-flex align-items-center gap-3 min-w-0">
                                        <img
                                            src="{{ $image }}"
                                            class="rounded-3 object-fit-cover border flex-shrink-0"
                                            alt="{{ $item['product_name'] }}"
                                            style="width: 64px; height: 54px;"
                                        >
                                        <div class="min-w-0">
                                            <div class="fw-bold small text-dark text-truncate">{{ $item['product_name'] }}</div>
                                            @if (!($item['is_available'] ?? false))
                                                <span class="badge bg-danger-subtle text-danger rounded-pill" style="font-size: 10px;">
                                                    {{ __('Tidak Tersedia') }}
                                                </span>
                                            @else
                                                <div class="text-muted small" style="font-variant-numeric: tabular-nums;">
                                                    {{ $quantity }} × Rp {{ number_format($unitPrice, 0, ',', '.') }}
                                                </div>
                                            @endif
                                        </div>
                                    </div>

                                    <span class="fw-bold small text-dark flex-shrink-0" style="font-variant-numeric: tabular-nums;">
                                        @if ($item['is_available'] ?? false)
                                            Rp {{ number_format($subtotal, 0, ',', '.') }}
                                        @else
                                            <span class="text-danger">—</span>
                                        @endif
                                    </span>
                                </div>
                            @endforeach
                        </div>

                        <div class="d-flex justify-content-between align-items-center pt-2 pb-3 border-top border-bottom mb-3">
                            <span class="small fw-semibold text-muted">{{ __('Subtotal :name', ['name' => $tenantCart['tenant_name']]) }}</span>
                            <span class="fw-bold text-dark" style="font-variant-numeric: tabular-nums;">
                                Rp {{ number_format($tenantSubtotal, 0, ',', '.') }}
                            </span>
                        </div>

                        <div>
                            <label for="tenant-notes-{{ $tenantId }}" class="form-label small fw-semibold text-dark mb-1">
                                {{ __('Catatan untuk :name (Opsional)', ['name' => $tenantCart['tenant_name']]) }}
                            </label>
                            <textarea
                                name="tenant_notes[{{ $tenantId }}]"
                                id="tenant-notes-{{ $tenantId }}"
                                class="form-control form-control-sm rounded-3"
                                rows="2"
                                maxlength="500"
                                placeholder="{{ __('Contoh: Tidak pedas / tanpa saus.') }}"
                            >{{ old("tenant_notes.$tenantId", $checkoutDetails['tenant_notes'][$tenantId] ?? '') }}</textarea>
                            @error("tenant_notes.$tenantId")
                                <div class="text-danger small mt-1">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                @endforeach
            </div>

            {{-- Right Column: Customer Info + Summary --}}
            <div class="col-lg-4">
                <div class="sticky-top" style="top: 86px; z-index: 10;">
                    <div class="cust-card p-3 p-md-4 mb-3">
                        <h6 class="fw-bold text-dark mb-3">{{ __('Informasi Pesanan') }}</h6>

                        {{-- Service & Table Info Box --}}
                        <div class="p-3 rounded-3 bg-light border mb-3">
                            <div class="text-muted" style="font-size: 11px;">{{ __('Jenis Layanan') }}</div>
                            @switch($customerService['service_type'])
                                @case('dine_in')
                                    <div class="fw-bold text-dark small mb-1">
                                        <i class="fa-solid fa-chair text-primary me-1"></i>
                                        {{ __('Dine In') }}
                                    </div>
                                    @if ($customerTable)
                                        <div class="text-muted small">
                                            {{ $customerTable->canteen?->name ? $customerTable->canteen->name . ' · ' : '' }}{{ __('Meja') }} {{ $customerTable->table_number }}
                                        </div>
                                        @if ($customerTable->floor)
                                            <div class="text-muted" style="font-size: 11px;">
                                                {{ $customerTable->floor?->building?->name }} · {{ $customerTable->floor?->name }}
                                            </div>
                                        @endif
                                    @endif
                                    @break

                                @case('take_away')
                                    <div class="fw-bold text-dark small">
                                        <i class="fa-solid fa-bag-shopping text-warning-emphasis me-1"></i>
                                        {{ __('Take Away') }}
                                    </div>
                                    <div class="text-muted small">{{ __('Pesanan disiapkan untuk dibawa pulang.') }}</div>
                                    @break

                                @case('after_activity')
                                    <div class="fw-bold text-dark small">
                                        <i class="fa-solid fa-calendar-check text-success me-1"></i>
                                        {{ __('Pesanan Terjadwal') }}
                                    </div>
                                    <div class="text-muted small">{{ __('Pesanan disiapkan sesuai jadwal pengambilan.') }}</div>
                                    @break
                            @endswitch
                        </div>

                        @if ($customerService['service_type'] === 'after_activity')
                            <div class="row g-2 mb-3">
                                <div class="col-6">
                                    <label for="pickup-date" class="form-label small fw-semibold mb-1">
                                        {{ __('Tanggal') }} <span class="text-danger">*</span>
                                    </label>
                                    <input
                                        type="date"
                                        name="pickup_date"
                                        id="pickup-date"
                                        class="form-control form-control-sm rounded-3"
                                        value="{{ old('pickup_date', $checkoutDetails['pickup_date'] ?? '') }}"
                                        min="{{ now()->format('Y-m-d') }}"
                                        required
                                    >
                                    @error('pickup_date')
                                        <div class="text-danger small mt-1">{{ $message }}</div>
                                    @enderror
                                </div>
                                <div class="col-6">
                                    <label for="pickup-time" class="form-label small fw-semibold mb-1">
                                        {{ __('Jam') }} <span class="text-danger">*</span>
                                    </label>
                                    <input
                                        type="time"
                                        name="pickup_time"
                                        id="pickup-time"
                                        class="form-control form-control-sm rounded-3"
                                        value="{{ old('pickup_time', $checkoutDetails['pickup_time'] ?? '') }}"
                                        required
                                    >
                                    @error('pickup_time')
                                        <div class="text-danger small mt-1">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                        @endif

                        <div class="mb-3">
                            <label for="customer-name" class="form-label small fw-semibold mb-1">
                                {{ __('Nama Pemesan') }} <span class="text-danger">*</span>
                            </label>
                            <input
                                type="text"
                                name="customer_name"
                                id="customer-name"
                                class="form-control form-control-sm rounded-3"
                                placeholder="{{ __('Masukkan nama Anda') }}"
                                value="{{ old('customer_name', $checkoutDetails['customer_name'] ?? '') }}"
                                maxlength="100"
                                required
                            >
                            @error('customer_name')
                                <div class="text-danger small mt-1">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label for="customer-phone" class="form-label small fw-semibold mb-1">
                                {{ __('Nomor Telepon') }} <span class="text-danger">*</span>
                            </label>
                            <input
                                type="tel"
                                name="customer_phone"
                                id="customer-phone"
                                class="form-control form-control-sm rounded-3"
                                placeholder="{{ __('Contoh: 081234567890') }}"
                                value="{{ old('customer_phone', $checkoutDetails['customer_phone'] ?? '') }}"
                                maxlength="20"
                                required
                            >
                            @error('customer_phone')
                                <div class="text-danger small mt-1">{{ $message }}</div>
                            @enderror
                        </div>

                        <div>
                            <label for="order-notes" class="form-label small fw-semibold mb-1">
                                {{ __('Catatan Umum (Opsional)') }}
                            </label>
                            <textarea
                                name="notes"
                                id="order-notes"
                                class="form-control form-control-sm rounded-3"
                                rows="2"
                                maxlength="1000"
                                placeholder="{{ __('Catatan untuk keseluruhan pesanan...') }}"
                            >{{ old('notes', $checkoutDetails['notes'] ?? '') }}</textarea>
                            @error('notes')
                                <div class="text-danger small mt-1">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="cust-card p-3 p-md-4">
                        <h6 class="fw-bold text-dark mb-3">{{ __('Ringkasan Pembayaran') }}</h6>

                        <div class="d-flex flex-column gap-2 mb-3 pb-3 border-bottom">
                            @foreach ($cart as $tenantId => $tenantCart)
                                @php
                                    $tenant = $tenants->get($tenantId);
                                    $tenantSubtotal = 0;
                                    foreach ($tenantCart['items'] as $productId => $item) {
                                        $product = $tenant?->products->firstWhere('id', $productId);
                                        if ($tenant && $tenant->is_active && $product && $product->is_active) {
                                            $tenantSubtotal += (float) $product->price * (int) $item['quantity'];
                                        }
                                    }
                                @endphp
                                <div class="d-flex justify-content-between align-items-center small">
                                    <span class="text-muted text-truncate me-2">{{ $tenantCart['tenant_name'] }}</span>
                                    <strong class="text-dark" style="font-variant-numeric: tabular-nums;">Rp {{ number_format($tenantSubtotal, 0, ',', '.') }}</strong>
                                </div>
                            @endforeach
                        </div>

                        <div class="mb-3">
                            <div class="small text-muted">{{ __('Total Pembayaran') }}</div>
                            <div class="fs-3 fw-bold text-primary" style="font-variant-numeric: tabular-nums;">
                                Rp {{ number_format($grandTotal, 0, ',', '.') }}
                            </div>
                        </div>

                        <button
                            type="submit"
                            class="btn btn-success w-100 rounded-pill py-2 fw-semibold"
                            @disabled($hasUnavailableItems)
                        >
                            <i class="fa-solid fa-check-circle me-1"></i>
                            {{ __('Buat Pesanan') }}
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </form>
@endsection
