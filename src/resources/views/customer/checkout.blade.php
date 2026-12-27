@extends('layouts.customerorders')

@section('title', __('Checkout Pesanan'))

@section('customer-content')
    {{-- Compact Top Header --}}
    <div class="d-flex justify-content-between align-items-center gap-2 mb-3">
        <a href="{{ route('customer.cart') }}" class="btn btn-sm btn-white bg-white border rounded-pill px-3 fw-semibold text-dark">
            <i class="fa-solid fa-arrow-left me-1"></i>
            {{ __('Kembali ke Keranjang') }}
        </a>
    </div>

    <div class="mb-3">
        <h4 class="fw-bold mb-0 text-dark" style="letter-spacing: -0.02em;">
            {{ __('Checkout') }}
        </h4>
        <p class="text-muted small mb-0">
            {{ __('Lengkapi data pemesan dan periksa rincian sebelum bayar.') }}
        </p>
    </div>

    <form action="{{ route('customer.checkout.place-order') }}" method="POST">
        @csrf

        <div class="row g-3 g-lg-4">
            {{-- Left Column: Service Info, Customer Details, & Order Items --}}
            <div class="col-lg-8">
                @if ($hasUnavailableItems)
                    <div class="alert alert-warning rounded-4 border-0 shadow-sm mb-3" role="alert">
                        <div class="d-flex align-items-start gap-2">
                            <i class="fa-solid fa-triangle-exclamation mt-1"></i>
                            <div>
                                <strong>{{ __('Ada produk yang tidak tersedia.') }}</strong>
                                <div class="small">
                                    {{ __('Silakan kembali ke keranjang untuk menyesuaikan pesananmu.') }}
                                </div>
                            </div>
                        </div>
                    </div>
                @endif

                {{-- Service & Table Pill Card --}}
                <div class="cust-card p-3 mb-3 d-flex justify-content-between align-items-center gap-3">
                    <div class="d-flex align-items-center gap-3 min-w-0">
                        @switch($customerService['service_type'])
                            @case('dine_in')
                                <span class="rounded-4 d-inline-flex align-items-center justify-content-center bg-primary-subtle text-primary fs-5 flex-shrink-0" style="width: 44px; height: 44px;">
                                    <i class="fa-solid fa-chair"></i>
                                </span>
                                <div class="lh-sm min-w-0">
                                    <div class="fw-bold text-dark small">{{ __('Dine In') }}</div>
                                    <div class="text-muted small text-truncate">
                                        @if ($customerTable)
                                            {{ $customerTable->canteen?->name ? $customerTable->canteen->name . ' · ' : '' }}{{ $customerTable->name ?: __('Meja') . ' ' . $customerTable->table_number }}
                                        @else
                                            {{ __('Makan langsung di meja kantin') }}
                                        @endif
                                    </div>
                                </div>
                                @break

                            @case('take_away')
                                <span class="rounded-4 d-inline-flex align-items-center justify-content-center bg-warning-subtle text-warning-emphasis fs-5 flex-shrink-0" style="width: 44px; height: 44px;">
                                    <i class="fa-solid fa-bag-shopping"></i>
                                </span>
                                <div class="lh-sm min-w-0">
                                    <div class="fw-bold text-dark small">{{ __('Take Away') }}</div>
                                    <div class="text-muted small text-truncate">{{ __('Pesanan disiapkan untuk dibawa pulang.') }}</div>
                                </div>
                                @break

                            @case('after_activity')
                                <span class="rounded-4 d-inline-flex align-items-center justify-content-center bg-success-subtle text-success fs-5 flex-shrink-0" style="width: 44px; height: 44px;">
                                    <i class="fa-solid fa-calendar-check"></i>
                                </span>
                                <div class="lh-sm min-w-0">
                                    <div class="fw-bold text-dark small">{{ __('Pesanan Terjadwal') }}</div>
                                    <div class="text-muted small text-truncate">{{ __('Pesanan disiapkan sesuai jadwal pengambilan.') }}</div>
                                </div>
                                @break
                        @endswitch
                    </div>

                    <a href="{{ route('customer.index') }}" class="btn btn-sm btn-light border rounded-pill px-3 fw-semibold flex-shrink-0">
                        {{ __('Ubah') }}
                    </a>
                </div>

                {{-- Order Items by Outlet --}}
                @foreach ($cart as $tenantId => $tenantCart)
                    @php
                        $tenant = $tenants->get($tenantId);
                        $tenantSubtotal = 0;
                    @endphp

                    <div class="cust-card overflow-hidden mb-3">
                        <div class="px-3 py-2 bg-light border-bottom d-flex align-items-center gap-2">
                            <span class="rounded-3 bg-white border text-primary d-inline-flex align-items-center justify-content-center flex-shrink-0" style="width: 30px; height: 30px;">
                                <i class="fa-solid fa-store" style="font-size: 0.8rem;"></i>
                            </span>
                            <h6 class="fw-bold text-dark mb-0" style="font-size: 0.92rem;">{{ $tenantCart['tenant_name'] }}</h6>
                        </div>

                        <div class="p-3">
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

                                    <div class="d-flex justify-content-between align-items-center gap-3 {{ ! ($item['is_available'] ?? false) ? 'opacity-50' : '' }}">
                                        <div class="d-flex align-items-center gap-3 min-w-0">
                                            <img
                                                src="{{ $image }}"
                                                class="rounded-3 object-fit-cover bg-light flex-shrink-0"
                                                alt="{{ $item['product_name'] }}"
                                                style="width: 56px; height: 56px;"
                                            >
                                            <div class="min-w-0">
                                                <div class="fw-bold small text-dark text-truncate">{{ $item['product_name'] }}</div>
                                                @if (! ($item['is_available'] ?? false))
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
                                <span class="small fw-semibold text-muted">{{ __('Subtotal outlet') }}</span>
                                <span class="fw-bold text-dark" style="font-variant-numeric: tabular-nums;">
                                    Rp {{ number_format($tenantSubtotal, 0, ',', '.') }}
                                </span>
                            </div>

                            <div>
                                <label for="tenant-notes-{{ $tenantId }}" class="form-label small fw-semibold text-dark mb-1">
                                    <i class="fa-regular fa-note-sticky text-primary me-1"></i>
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
                    </div>
                @endforeach

                {{-- Customer Data Form --}}
                <div class="cust-card p-3 mb-3">
                    <h6 class="fw-bold text-dark mb-3" style="font-size: 0.95rem;">
                        <i class="fa-solid fa-user text-primary me-1"></i>
                        {{ __('Data Pemesan') }}
                    </h6>

                    @if ($customerService['service_type'] === 'after_activity')
                        <div class="row g-2 mb-3">
                            <div class="col-6">
                                <label for="pickup-date" class="form-label small fw-semibold mb-1">
                                    {{ __('Tanggal Pengambilan') }} <span class="text-danger">*</span>
                                </label>
                                <input
                                    type="date"
                                    name="pickup_date"
                                    id="pickup-date"
                                    class="form-control rounded-3"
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
                                    {{ __('Jam Pengambilan') }} <span class="text-danger">*</span>
                                </label>
                                <input
                                    type="time"
                                    name="pickup_time"
                                    id="pickup-time"
                                    class="form-control rounded-3"
                                    value="{{ old('pickup_time', $checkoutDetails['pickup_time'] ?? '') }}"
                                    required
                                >
                                @error('pickup_time')
                                    <div class="text-danger small mt-1">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    @endif

                    <div class="row g-3">
                        <div class="col-sm-6">
                            <label for="customer-name" class="form-label small fw-semibold mb-1">
                                {{ __('Nama Pemesan') }} <span class="text-danger">*</span>
                            </label>
                            <input
                                type="text"
                                name="customer_name"
                                id="customer-name"
                                class="form-control rounded-3"
                                placeholder="{{ __('Masukkan nama Anda') }}"
                                value="{{ old('customer_name', $checkoutDetails['customer_name'] ?? '') }}"
                                maxlength="100"
                                required
                            >
                            @error('customer_name')
                                <div class="text-danger small mt-1">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-sm-6">
                            <label for="customer-phone" class="form-label small fw-semibold mb-1">
                                {{ __('Nomor Telepon') }} <span class="text-danger">*</span>
                            </label>
                            <input
                                type="tel"
                                name="customer_phone"
                                id="customer-phone"
                                class="form-control rounded-3"
                                placeholder="{{ __('Contoh: 081234567890') }}"
                                value="{{ old('customer_phone', $checkoutDetails['customer_phone'] ?? '') }}"
                                maxlength="20"
                                required
                            >
                            @error('customer_phone')
                                <div class="text-danger small mt-1">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-12">
                            <label for="order-notes" class="form-label small fw-semibold mb-1">
                                {{ __('Catatan Umum (Opsional)') }}
                            </label>
                            <textarea
                                name="notes"
                                id="order-notes"
                                class="form-control rounded-3"
                                rows="2"
                                maxlength="1000"
                                placeholder="{{ __('Catatan untuk keseluruhan pesanan...') }}"
                            >{{ old('notes', $checkoutDetails['notes'] ?? '') }}</textarea>
                            @error('notes')
                                <div class="text-danger small mt-1">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>
                </div>
            </div>

            {{-- Right Column: Desktop Sticky Payment Summary --}}
            <div class="col-lg-4 d-none d-lg-block">
                <div class="cust-card p-4 sticky-top" style="top: 84px; z-index: 10;">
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

                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <span class="small text-muted">{{ __('Total Pembayaran') }}</span>
                        <span class="fs-4 fw-bold text-primary" style="font-variant-numeric: tabular-nums;">
                            Rp {{ number_format($grandTotal, 0, ',', '.') }}
                        </span>
                    </div>

                    <button
                        type="submit"
                        class="btn btn-primary w-100 rounded-pill py-2 fw-semibold"
                        @disabled($hasUnavailableItems)
                    >
                        <i class="fa-solid fa-check-circle me-1"></i>
                        {{ __('Buat Pesanan') }}
                    </button>
                </div>
            </div>
        </div>

        {{-- Mobile Sticky Place Order Bar --}}
        <div class="d-lg-none mt-3">
            <div class="cust-floating-cart d-flex justify-content-between align-items-center gap-3">
                <div class="lh-sm">
                    <div class="small" style="opacity: 0.85;">{{ __('Total Pembayaran') }}</div>
                    <div class="fw-bold fs-5" style="font-variant-numeric: tabular-nums;">
                        Rp {{ number_format($grandTotal, 0, ',', '.') }}
                    </div>
                </div>
                <button
                    type="submit"
                    class="btn btn-light btn-sm rounded-pill px-3 py-2 fw-bold text-primary flex-shrink-0"
                    @disabled($hasUnavailableItems)
                >
                    <i class="fa-solid fa-check-circle me-1"></i>
                    {{ __('Buat Pesanan') }}
                </button>
            </div>
        </div>
    </form>
@endsection
