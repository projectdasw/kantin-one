@extends('layouts.customerorders')
@section('title', __('Pemesanan'))
@section('customer-content')
    @php
        $initialService = old('service_type', session('customer_service.service_type', 'dine_in'));
        $selectedTableId = old('table_id', $selectedTable?->id);
    @endphp

    <div class="container py-3 py-md-4">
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

        <div class="row g-4 align-items-center">
            {{-- Left Column: Hero & Ordering Steps --}}
            <div class="col-lg-6">
                <div class="pe-lg-4">
                    <span class="badge bg-primary-subtle text-primary rounded-pill px-3 py-2 fw-semibold mb-3" style="letter-spacing: 0.08em; font-size: 0.72rem;">
                        <i class="fa-solid fa-utensils me-1"></i>
                        {{ __('SELAMAT DATANG') }}
                    </span>

                    <h1 class="display-5 fw-bold mb-3" style="color: var(--text-main); line-height: 1.15;">
                        {{ __('Mau makan apa') }}<br>
                        <span style="color: var(--primary);">{{ __('hari ini?') }}</span>
                    </h1>

                    <p class="text-muted mb-4">
                        {{ __('Nikmati kemudahan memesan makanan dan minuman dari berbagai outlet kantin tanpa antre lama.') }}
                    </p>

                    {{-- Simple 3-Step Flow --}}
                    <div class="d-flex flex-column gap-2 mb-4">
                        <div class="d-flex align-items-center gap-3 p-3 bg-white border rounded-4 shadow-sm">
                            <span class="rounded-circle bg-primary text-white d-inline-flex align-items-center justify-content-center fw-bold flex-shrink-0" style="width: 32px; height: 32px; font-size: 0.85rem;">1</span>
                            <div class="lh-sm">
                                <div class="fw-semibold text-dark small">{{ __('Pilih Layanan & Meja') }}</div>
                                <div class="text-muted" style="font-size: 12px;">{{ __('Tentukan Dine In (dengan nomor meja), Take Away, atau Pesanan Terjadwal.') }}</div>
                            </div>
                        </div>
                        <div class="d-flex align-items-center gap-3 p-3 bg-white border rounded-4 shadow-sm">
                            <span class="rounded-circle bg-primary-subtle text-primary d-inline-flex align-items-center justify-content-center fw-bold flex-shrink-0" style="width: 32px; height: 32px; font-size: 0.85rem;">2</span>
                            <div class="lh-sm">
                                <div class="fw-semibold text-dark small">{{ __('Pilih Outlet & Menu') }}</div>
                                <div class="text-muted" style="font-size: 12px;">{{ __('Telusuri menu favorit berdasarkan kategori atau etalase outlet.') }}</div>
                            </div>
                        </div>
                        <div class="d-flex align-items-center gap-3 p-3 bg-white border rounded-4 shadow-sm">
                            <span class="rounded-circle bg-primary-subtle text-primary d-inline-flex align-items-center justify-content-center fw-bold flex-shrink-0" style="width: 32px; height: 32px; font-size: 0.85rem;">3</span>
                            <div class="lh-sm">
                                <div class="fw-semibold text-dark small">{{ __('Bayar & Pantau Pesanan') }}</div>
                                <div class="text-muted" style="font-size: 12px;">{{ __('Selesaikan pembayaran lalu pantau status pesanan hingga siap diambil.') }}</div>
                            </div>
                        </div>
                    </div>

                    <div class="d-flex align-items-start gap-2 p-3 rounded-4 bg-light border text-muted small">
                        <i class="fa-solid fa-circle-info text-primary mt-1 flex-shrink-0"></i>
                        <span>
                            {{ __('Fitur scan QR Code meja masih dalam tahap konsep. Untuk layanan Dine In, silakan langsung pilih meja yang Anda gunakan pada formulir di samping.') }}
                        </span>
                    </div>
                </div>
            </div>

            {{-- Right Column: Service & Table Selection Card --}}
            <div class="col-lg-6">
                <div class="card border-0 shadow-sm rounded-4">
                    <div class="card-body p-4 p-md-5">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <h5 class="fw-bold mb-0 text-dark">{{ __('Mulai Pemesanan') }}</h5>
                            <span class="badge bg-success-subtle text-success rounded-pill px-2 py-1" style="font-size: 11px;">
                                {{ __('Langkah 1 dari 3') }}
                            </span>
                        </div>
                        <p class="text-muted small mb-3">{{ __('Pilih jenis layanan yang Anda inginkan untuk melanjutkan.') }}</p>
                        <hr class="my-3 opacity-10">

                        <form action="{{ route('customer.service.store') }}" method="POST" id="serviceOrderForm">
                            @csrf

                            <div class="d-flex flex-column gap-3">
                                {{-- Dine In --}}
                                <div class="border rounded-4 p-3 service-option" data-service-card="dine_in">
                                    <label for="service-dine-in" class="d-flex justify-content-between align-items-center gap-3 m-0" style="cursor: pointer;">
                                        <span class="d-flex align-items-center gap-3">
                                            <span class="bg-primary-subtle px-3 py-2 fs-5 rounded-3 flex-shrink-0">
                                                <i class="fa-solid fa-chair text-primary"></i>
                                            </span>
                                            <span>
                                                <strong class="d-block small text-dark">{{ __('Dine In') }}</strong>
                                                <small class="text-muted">
                                                    {{ __('Nikmati makanan dan minuman langsung di meja kantin.') }}
                                                </small>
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
                                                {{ __('Pastikan nomor meja sesuai dengan tempat duduk Anda saat ini.') }}
                                            </div>
                                        @else
                                            <div class="alert alert-warning small mb-0 py-2 rounded-3">
                                                <i class="fa-solid fa-triangle-exclamation me-1"></i>
                                                {{ __('Belum ada meja aktif yang tersedia saat ini. Silakan pilih layanan Take Away atau hubungi pengelola kantin.') }}
                                            </div>
                                        @endif
                                    </div>
                                </div>

                                {{-- Take Away --}}
                                <label for="service-take-away" class="d-flex justify-content-between align-items-center gap-3 p-3 border rounded-4 m-0 service-option" data-service-card="take_away" style="cursor: pointer;">
                                    <span class="d-flex align-items-center gap-3">
                                        <span class="bg-warning-subtle px-3 py-2 fs-5 rounded-3 flex-shrink-0">
                                            <i class="fa-solid fa-bag-shopping text-warning-emphasis"></i>
                                        </span>
                                        <span>
                                            <strong class="d-block small text-dark">{{ __('Take Away') }}</strong>
                                            <small class="text-muted">
                                                {{ __('Pesan sekarang dan bawa pulang pesanan Anda.') }}
                                            </small>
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
                                <label for="service-after-activity" class="d-flex justify-content-between align-items-center gap-3 p-3 border rounded-4 m-0 service-option" data-service-card="after_activity" style="cursor: pointer;">
                                    <span class="d-flex align-items-center gap-3">
                                        <span class="bg-success-subtle px-3 py-2 fs-5 rounded-3 flex-shrink-0">
                                            <i class="fa-solid fa-calendar-check text-success"></i>
                                        </span>
                                        <span>
                                            <strong class="d-block small text-dark">{{ __('Pesanan Terjadwal') }}</strong>
                                            <small class="text-muted">
                                                {{ __('Pesan sekarang dan tentukan waktu pengambilan.') }}
                                            </small>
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

                            <button type="submit" class="btn btn-primary bg-gradient w-100 mt-4 rounded-3 py-3 fw-semibold">
                                {{ __('Lanjutkan Pilih Outlet') }}
                                <i class="fa-solid fa-arrow-right-long ms-1"></i>
                            </button>
                        </form>

                        @if ($selectedTable)
                            <div class="d-flex justify-content-between align-items-center mt-3 pt-3 border-top small">
                                <span class="text-muted text-truncate me-2">
                                    <i class="fa-solid fa-check-circle text-success me-1"></i>
                                    {{ __('Meja tersimpan:') }}
                                    <strong class="text-dark">{{ __('Meja') }} {{ $selectedTable->table_number }}</strong>
                                </span>
                                <form action="{{ route('customer.table.disconnect') }}" method="POST" class="m-0 flex-shrink-0">
                                    @csrf
                                    <button type="submit" class="btn btn-link btn-sm text-danger text-decoration-none p-0 fw-semibold">
                                        {{ __('Hapus pilihan meja') }}
                                    </button>
                                </form>
                            </div>
                        @endif

                        <div class="text-muted text-center small mt-3">
                            <i class="fa-solid fa-shield-halved me-1"></i>
                            <span>{{ __('Pemesanan mudah, aman, dan praktis.') }}</span>
                        </div>
                    </div>
                </div>
            </div>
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
                    card.classList.toggle('bg-primary-subtle', active && card.dataset.serviceCard !== 'dine_in');
                    card.classList.toggle('bg-opacity-10', active && card.dataset.serviceCard !== 'dine_in');
                });
            };

            form.querySelectorAll('input[name="service_type"]').forEach(radio => {
                radio.addEventListener('change', syncServiceState);
            });

            syncServiceState();
        });
    </script>
@endsection
