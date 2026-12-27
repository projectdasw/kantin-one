@extends('layouts.customerorders')

@section('title', __('Pemesanan'))

@section('customer-content')
    @php
        $initialService = old('service_type', session('customer_service.service_type', 'dine_in'));
        $selectedTableId = old('table_id', $selectedTable?->id);
    @endphp

    <div class="mx-auto" style="max-width: 620px;">
        @if (session('success'))
            <div class="alert alert-success alert-dismissible fade show rounded-4 border-0 shadow-sm mb-3" role="alert">
                <i class="fa-solid fa-circle-check me-2"></i>
                {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="{{ __('Tutup') }}"></button>
            </div>
        @endif

        @if (session('warning'))
            <div class="alert alert-warning alert-dismissible fade show rounded-4 border-0 shadow-sm mb-3" role="alert">
                <i class="fa-solid fa-triangle-exclamation me-2"></i>
                {{ session('warning') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="{{ __('Tutup') }}"></button>
            </div>
        @endif

        {{-- Compact Welcome Banner --}}
        <div class="cust-promo-banner mb-3 d-flex align-items-center justify-content-between gap-3">
            <div class="position-relative" style="z-index: 1;">
                <div class="small fw-semibold mb-1" style="opacity: 0.85;">
                    <i class="fa-solid fa-utensils me-1"></i>Kantin.ONE
                </div>
                <h4 class="fw-bold mb-1" style="letter-spacing: -0.02em;">
                    {{ __('Mau makan apa hari ini?') }}
                </h4>
                <div class="small" style="opacity: 0.88;">
                    {{ __('Pilih layanan dulu, lalu langsung pilih outlet favoritmu.') }}
                </div>
            </div>
            <div class="cust-promo-icon position-relative" style="z-index: 1;">
                <i class="fa-solid fa-bag-shopping"></i>
            </div>
        </div>

        {{-- Service & Table Selection Card --}}
        <div class="cust-card p-3 p-md-4 mb-3">
            <div class="mb-3">
                <h5 class="fw-bold mb-0 text-dark">{{ __('Pilih Jenis Layanan') }}</h5>
                <p class="text-muted small mb-0">{{ __('Tentukan cara menikmati pesananmu.') }}</p>
            </div>

            <form action="{{ route('customer.service.store') }}" method="POST" id="serviceOrderForm">
                @csrf

                <div class="d-flex flex-column gap-2">
                    {{-- Dine In --}}
                    <div class="border rounded-4 p-3 service-option bg-white" data-service-card="dine_in" style="transition: all 0.15s ease;">
                        <label for="service-dine-in" class="d-flex justify-content-between align-items-center gap-3 m-0" style="cursor: pointer;">
                            <span class="d-flex align-items-center gap-3 min-w-0">
                                <span class="rounded-4 d-inline-flex align-items-center justify-content-center bg-primary-subtle text-primary fs-5 flex-shrink-0" style="width: 46px; height: 46px;">
                                    <i class="fa-solid fa-chair"></i>
                                </span>
                                <span class="min-w-0">
                                    <strong class="d-block text-dark" style="font-size: 0.94rem;">{{ __('Dine In') }}</strong>
                                    <small class="text-muted d-block">{{ __('Makan langsung di meja kantin') }}</small>
                                </span>
                            </span>

                            <input
                                class="form-check-input fs-5 m-0 flex-shrink-0"
                                type="radio"
                                name="service_type"
                                id="service-dine-in"
                                value="dine_in"
                                @checked($initialService === 'dine_in')
                                required
                            >
                        </label>

                        {{-- Embedded Table Selector for Dine In --}}
                        <div id="tableSelectionPanel" class="mt-3 pt-3 border-top {{ $initialService === 'dine_in' ? '' : 'd-none' }}">
                            <label for="table_id" class="form-label small fw-semibold text-dark mb-1">
                                <i class="fa-solid fa-location-dot text-primary me-1"></i>
                                {{ __('Pilih Meja yang Digunakan') }}
                                <span class="text-danger">*</span>
                            </label>

                            @if ($tables->isNotEmpty())
                                <select
                                    name="table_id"
                                    id="table_id"
                                    class="form-select rounded-3 @error('table_id') is-invalid @enderror"
                                    @if ($initialService === 'dine_in') required @endif
                                >
                                    <option value="">{{ __('-- Pilih Meja --') }}</option>
                                    @foreach ($tables as $table)
                                        <option
                                            value="{{ $table->id }}"
                                            @selected($selectedTableId === $table->id)
                                        >
                                            {{ $table->canteen->name }} — {{ $table->floor->building->name }}, {{ $table->floor->name }} ({{ __('Meja') }} {{ $table->table_number }})
                                        </option>
                                    @endforeach
                                </select>
                                @error('table_id')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                                <div class="form-text small">
                                    {{ __('Pastikan nomor meja sesuai dengan tempat dudukmu saat ini.') }}
                                </div>
                            @else
                                <div class="alert alert-warning small mb-0 py-2 rounded-3">
                                    <i class="fa-solid fa-triangle-exclamation me-1"></i>
                                    {{ __('Belum ada meja aktif yang tersedia. Silakan pilih Take Away atau hubungi pengelola kantin.') }}
                                </div>
                            @endif
                        </div>
                    </div>

                    {{-- Take Away --}}
                    <label for="service-take-away" class="d-flex justify-content-between align-items-center gap-3 p-3 border rounded-4 m-0 service-option bg-white" data-service-card="take_away" style="cursor: pointer; transition: all 0.15s ease;">
                        <span class="d-flex align-items-center gap-3 min-w-0">
                            <span class="rounded-4 d-inline-flex align-items-center justify-content-center bg-warning-subtle text-warning-emphasis fs-5 flex-shrink-0" style="width: 46px; height: 46px;">
                                <i class="fa-solid fa-bag-shopping"></i>
                            </span>
                            <span class="min-w-0">
                                <strong class="d-block text-dark" style="font-size: 0.94rem;">{{ __('Take Away') }}</strong>
                                <small class="text-muted d-block">{{ __('Pesan sekarang dan bawa pulang') }}</small>
                            </span>
                        </span>

                        <input
                            class="form-check-input fs-5 m-0 flex-shrink-0"
                            type="radio"
                            name="service_type"
                            id="service-take-away"
                            value="take_away"
                            @checked($initialService === 'take_away')
                        >
                    </label>

                    {{-- Scheduled Order (After Activity) --}}
                    <label for="service-after-activity" class="d-flex justify-content-between align-items-center gap-3 p-3 border rounded-4 m-0 service-option bg-white" data-service-card="after_activity" style="cursor: pointer; transition: all 0.15s ease;">
                        <span class="d-flex align-items-center gap-3 min-w-0">
                            <span class="rounded-4 d-inline-flex align-items-center justify-content-center bg-success-subtle text-success fs-5 flex-shrink-0" style="width: 46px; height: 46px;">
                                <i class="fa-solid fa-calendar-check"></i>
                            </span>
                            <span class="min-w-0">
                                <strong class="d-block text-dark" style="font-size: 0.94rem;">{{ __('Pesanan Terjadwal') }}</strong>
                                <small class="text-muted d-block">{{ __('Atur waktu pengambilan pesanan') }}</small>
                            </span>
                        </span>

                        <input
                            class="form-check-input fs-5 m-0 flex-shrink-0"
                            type="radio"
                            name="service_type"
                            id="service-after-activity"
                            value="after_activity"
                            @checked($initialService === 'after_activity')
                        >
                    </label>
                </div>

                @error('service_type')
                    <div class="text-danger small mt-2">{{ $message }}</div>
                @enderror

                <button type="submit" class="btn btn-primary w-100 mt-4 rounded-pill py-3 fw-semibold shadow-sm">
                    {{ __('Lanjut Pilih Outlet') }}
                    <i class="fa-solid fa-arrow-right ms-1"></i>
                </button>
            </form>

            @if ($selectedTable)
                <div class="d-flex justify-content-between align-items-center mt-3 pt-3 border-top small">
                    <span class="text-muted text-truncate me-2">
                        <i class="fa-solid fa-circle-check text-success me-1"></i>
                        {{ __('Meja tersimpan:') }}
                        <strong class="text-dark">{{ $selectedTable->name ?: __('Meja') . ' ' . $selectedTable->table_number }}</strong>
                    </span>
                    <form action="{{ route('customer.table.disconnect') }}" method="POST" class="m-0 flex-shrink-0">
                        @csrf
                        <button type="submit" class="btn btn-link btn-sm text-danger text-decoration-none p-0 fw-semibold">
                            {{ __('Hapus') }}
                        </button>
                    </form>
                </div>
            @endif
        </div>

        <div class="d-flex align-items-start gap-2 px-3 py-2 rounded-4 bg-white border text-muted small">
            <i class="fa-solid fa-circle-info text-primary mt-1 flex-shrink-0"></i>
            <span>
                {{ __('Fitur scan QR meja masih dalam pengembangan. Untuk Dine In, silakan pilih meja yang sedang kamu gunakan.') }}
            </span>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const form = document.getElementById('serviceOrderForm');
            const tablePanel = document.getElementById('tableSelectionPanel');
            const tableSelect = document.getElementById('table_id');
            const cards = document.querySelectorAll('[data-service-card]');

            if (!form) {
                return;
            }

            const syncServiceState = () => {
                const selected = form.querySelector('input[name="service_type"]:checked')?.value;
                const isDineIn = selected === 'dine_in';

                if (tablePanel) {
                    tablePanel.classList.toggle('d-none', !isDineIn);
                }

                if (tableSelect) {
                    tableSelect.required = isDineIn;
                    tableSelect.disabled = !isDineIn;
                }

                cards.forEach(card => {
                    const active = card.dataset.serviceCard === selected;
                    card.classList.toggle('border-primary', active);
                    card.classList.toggle('shadow-sm', active);
                    card.style.backgroundColor = active ? '#f8fbff' : '#ffffff';
                });
            };

            form.querySelectorAll('input[name="service_type"]').forEach(radio => {
                radio.addEventListener('change', syncServiceState);
            });

            syncServiceState();
        });
    </script>
@endsection
