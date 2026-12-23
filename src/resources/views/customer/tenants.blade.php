@extends('layouts.customerorders')

@section('title', __('Pilih Outlet'))

@section('customer-content')
    @php
        $serviceType = $customerService['service_type'] ?? session('customer_service.service_type');
        $serviceMeta = match ($serviceType) {
            'dine_in' => [
                'label' => __('Dine In'),
                'desc' => __('Makan langsung di meja kantin'),
                'icon' => 'fa-chair',
                'bg' => 'bg-primary-subtle text-primary',
            ],
            'take_away' => [
                'label' => __('Take Away'),
                'desc' => __('Dibawa pulang'),
                'icon' => 'fa-bag-shopping',
                'bg' => 'bg-warning-subtle text-warning-emphasis',
            ],
            'after_activity' => [
                'label' => __('Pesanan Terjadwal'),
                'desc' => __('Sesuai jadwal pengambilan'),
                'icon' => 'fa-calendar-check',
                'bg' => 'bg-success-subtle text-success',
            ],
            default => [
                'label' => __('Belum dipilih'),
                'desc' => __('Silakan tentukan layanan'),
                'icon' => 'fa-utensils',
                'bg' => 'bg-secondary-subtle text-secondary',
            ],
        };

        $selectedTenants = old('tenant_ids', session('customer_selected_tenants', []));
    @endphp

    {{-- Stepper + Header --}}
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end gap-3 mb-4">
        <div>
            <div class="cust-stepper mb-2">
                <span class="cust-step-pill done"><i class="fa-solid fa-check"></i> {{ __('1. Layanan & Meja') }}</span>
                <span class="cust-step-pill active">{{ __('2. Pilih Outlet') }}</span>
                <span class="cust-step-pill">{{ __('3. Menu & Bayar') }}</span>
            </div>
            <h2 class="fw-bold mb-1 text-dark">
                {{ __('Pilih') }} <span class="text-primary">{{ __('Outlet') }}</span>
            </h2>
            <p class="text-muted small mb-0">
                {{ __('Pilih satu atau beberapa outlet untuk melihat seluruh menu yang tersedia.') }}
            </p>
        </div>

        <a href="{{ route('customer.index') }}" class="btn btn-sm btn-outline-secondary rounded-pill px-3 fw-semibold align-self-start align-self-md-auto">
            <i class="fa-solid fa-arrow-left me-1"></i>
            {{ __('Ubah Layanan') }}
        </a>
    </div>

    {{-- Active Service & Table Summary --}}
    <div class="row g-3 mb-4">
        <div class="col-md-6">
            <div class="cust-card p-3 d-flex justify-content-between align-items-center gap-3 h-100">
                <div class="d-flex align-items-center gap-3 min-w-0">
                    <span class="rounded-3 d-inline-flex align-items-center justify-content-center fs-5 flex-shrink-0 {{ $serviceMeta['bg'] }}" style="width: 44px; height: 44px;">
                        <i class="fa-solid {{ $serviceMeta['icon'] }}"></i>
                    </span>
                    <div class="lh-sm min-w-0">
                        <div class="text-muted" style="font-size: 11px;">{{ __('Jenis Layanan') }}</div>
                        <div class="fw-bold text-dark">{{ $serviceMeta['label'] }}</div>
                        <div class="text-muted small text-truncate">{{ $serviceMeta['desc'] }}</div>
                    </div>
                </div>
                <a href="{{ route('customer.index') }}" class="btn btn-sm btn-light border rounded-pill px-3 fw-semibold flex-shrink-0">
                    {{ __('Ubah') }}
                </a>
            </div>
        </div>

        <div class="col-md-6">
            <div class="cust-card p-3 d-flex justify-content-between align-items-center gap-3 h-100">
                <div class="d-flex align-items-center gap-3 min-w-0">
                    <span class="rounded-3 d-inline-flex align-items-center justify-content-center fs-5 flex-shrink-0 bg-success-subtle text-success" style="width: 44px; height: 44px;">
                        <i class="fa-solid fa-location-dot"></i>
                    </span>
                    <div class="lh-sm min-w-0">
                        <div class="text-muted" style="font-size: 11px;">{{ __('Lokasi Pemesanan') }}</div>
                        @if ($serviceType === 'dine_in' && $selectedTable)
                            <div class="fw-bold text-dark text-truncate">
                                {{ $selectedTable->canteen?->name }} · {{ __('Meja') }} {{ $selectedTable->table_number }}
                            </div>
                            <div class="text-muted small text-truncate">
                                {{ $selectedTable->floor?->building?->name }} · {{ $selectedTable->floor?->name }}
                            </div>
                        @elseif ($serviceType === 'take_away')
                            <div class="fw-bold text-dark">{{ __('Pengambilan di Outlet') }}</div>
                            <div class="text-muted small">{{ __('Tidak memerlukan meja') }}</div>
                        @elseif ($serviceType === 'after_activity')
                            <div class="fw-bold text-dark">{{ __('Sesuai Jadwal Pengambilan') }}</div>
                            <div class="text-muted small">{{ __('Atur waktu saat checkout') }}</div>
                        @else
                            <div class="fw-bold text-dark">{{ __('Belum ditentukan') }}</div>
                            <div class="text-muted small">{{ __('Pilih layanan terlebih dahulu') }}</div>
                        @endif
                    </div>
                </div>
                @if ($serviceType === 'dine_in' && $selectedTable)
                    <span class="badge bg-success-subtle text-success rounded-pill px-2 py-1 flex-shrink-0" style="font-size: 11px;">
                        <i class="fa-solid fa-circle-check me-1"></i>{{ __('Meja Aktif') }}
                    </span>
                @endif
            </div>
        </div>
    </div>

    {{-- Live Search & Filter Pills --}}
    <div class="cust-card p-3 mb-4">
        <div class="row g-2 align-items-center">
            <div class="col-md">
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-white border-end-0 text-muted">
                        <i class="fa-solid fa-magnifying-glass"></i>
                    </span>
                    <input
                        type="search"
                        id="tenantSearchInput"
                        class="form-control border-start-0"
                        placeholder="{{ __('Cari nama atau deskripsi outlet...') }}"
                        aria-label="{{ __('Cari nama outlet') }}"
                    >
                </div>
            </div>
            <div class="col-md-auto d-flex flex-wrap gap-1">
                <button type="button" class="btn btn-sm btn-primary cust-pill tenant-filter-btn active" data-tenant-filter="all">
                    {{ __('Semua') }} ({{ $tenants->count() }})
                </button>
                <button type="button" class="btn btn-sm btn-light border text-muted cust-pill tenant-filter-btn" data-tenant-filter="has-menu">
                    <i class="fa-solid fa-utensils me-1"></i>{{ __('Ada Menu Tersedia') }}
                </button>
            </div>
        </div>
    </div>

    {{-- Outlet Selection Form --}}
    <form action="{{ route('customer.tenants.store') }}" method="POST" id="tenantsSelectForm">
        @csrf

        @if ($errors->has('tenant_ids'))
            <div class="alert alert-danger rounded-4 border-0 shadow-sm mb-3">
                <i class="fa-solid fa-circle-exclamation me-1"></i>
                {{ $errors->first('tenant_ids') }}
            </div>
        @endif

        <div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-3" id="tenantsGrid">
            @forelse ($tenants as $tenant)
                @php
                    $isChecked = in_array($tenant->id, $selectedTenants);
                @endphp
                <div
                    class="col tenant-grid-item"
                    data-name="{{ mb_strtolower($tenant->name . ' ' . ($tenant->description ?? '')) }}"
                    data-menu-count="{{ (int) $tenant->products_count }}"
                >
                    <label
                        for="tenant-{{ $loop->index }}"
                        class="cust-card cust-tenant-card h-100 d-flex flex-column position-relative overflow-hidden m-0 {{ $isChecked ? 'is-selected' : '' }}"
                        data-tenant-card
                    >
                        <div class="position-absolute top-0 end-0 m-3 z-1">
                            <span class="badge bg-white text-success border rounded-pill px-2 py-1 shadow-sm" style="font-size: 11px;">
                                <i class="fa-solid fa-circle me-1" style="font-size: 7px;"></i>{{ __('Buka') }}
                            </span>
                        </div>

                        <div class="position-absolute top-0 start-0 m-3 z-1">
                            <span class="badge bg-primary text-white rounded-pill px-2 py-1 shadow-sm d-none selected-badge" style="font-size: 11px;">
                                <i class="fa-solid fa-check me-1"></i>{{ __('Dipilih') }}
                            </span>
                        </div>

                        <img
                            src="{{ $tenant->logo ?? null ? asset('storage/' . $tenant->logo) : asset('img-dummy/supermarket.png') }}"
                            class="cust-card-media"
                            alt="{{ $tenant->name }}"
                        >

                        <div class="p-3 d-flex flex-column flex-grow-1">
                            <h6 class="fw-bold text-dark mb-1">{{ $tenant->name }}</h6>
                            <p class="text-muted small mb-3 flex-grow-1">
                                {{ $tenant->description ?: __('Berbagai pilihan menu segar siap dipesan dari outlet ini.') }}
                            </p>

                            <div class="d-flex justify-content-between align-items-center pt-2 border-top">
                                <span class="badge {{ $tenant->products_count > 0 ? 'bg-success-subtle text-success' : 'bg-light text-muted border' }} rounded-pill px-2 py-1" style="font-size: 11px;">
                                    <i class="fa-solid fa-bowl-food me-1"></i>
                                    {{ __(':count menu tersedia', ['count' => $tenant->products_count]) }}
                                </span>

                                <div class="form-check m-0">
                                    <input
                                        type="checkbox"
                                        class="form-check-input tenant-checkbox"
                                        name="tenant_ids[]"
                                        value="{{ $tenant->id }}"
                                        id="tenant-{{ $loop->index }}"
                                        @checked($isChecked)
                                    >
                                </div>
                            </div>
                        </div>
                    </label>
                </div>
            @empty
                <div class="col-12">
                    <div class="cust-empty">
                        <div class="display-6 text-secondary mb-2"><i class="fa-solid fa-store-slash"></i></div>
                        <h6 class="fw-semibold text-dark mb-1">{{ __('Belum ada outlet tersedia') }}</h6>
                        <p class="text-muted small mb-0">{{ __('Silakan coba lagi beberapa saat lagi.') }}</p>
                    </div>
                </div>
            @endforelse
        </div>

        <div class="cust-empty d-none mt-3" id="tenantsNoMatch">
            <div class="display-6 text-secondary mb-2"><i class="fa-solid fa-magnifying-glass"></i></div>
            <h6 class="fw-semibold text-dark mb-1">{{ __('Outlet tidak ditemukan') }}</h6>
            <p class="text-muted small mb-0">{{ __('Coba kata kunci pencarian atau filter lain.') }}</p>
        </div>

        @if ($tenants->isNotEmpty())
            <div class="cust-sticky-bar mt-4 p-3 d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-3">
                <div>
                    <div class="fw-bold text-dark" id="selected-count">{{ __('0 outlet dipilih') }}</div>
                    <div class="small text-muted">{{ __('Pilih minimal satu outlet untuk melihat menu.') }}</div>
                </div>

                <button
                    type="submit"
                    class="btn btn-primary rounded-pill px-4 py-2 fw-semibold"
                    id="continue-button"
                    disabled
                >
                    {{ __('Lihat Menu') }}
                    <i class="fa-solid fa-arrow-right-long ms-1"></i>
                </button>
            </div>
        @endif
    </form>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const checkboxes = document.querySelectorAll('.tenant-checkbox');
            const selectedCount = document.getElementById('selected-count');
            const continueButton = document.getElementById('continue-button');
            const searchInput = document.getElementById('tenantSearchInput');
            const filterButtons = document.querySelectorAll('.tenant-filter-btn');
            const items = document.querySelectorAll('.tenant-grid-item');
            const noMatch = document.getElementById('tenantsNoMatch');

            let activeFilter = 'all';

            const updateSelection = () => {
                let totalSelected = 0;

                checkboxes.forEach(cb => {
                    const card = cb.closest('[data-tenant-card]');
                    const badge = card?.querySelector('.selected-badge');

                    if (cb.checked) {
                        totalSelected++;
                    }

                    card?.classList.toggle('is-selected', cb.checked);
                    badge?.classList.toggle('d-none', !cb.checked);
                });

                if (selectedCount) {
                    selectedCount.textContent = `${totalSelected} outlet dipilih`;
                }

                if (continueButton) {
                    continueButton.disabled = totalSelected === 0;
                }
            };

            const applyFilter = () => {
                const keyword = (searchInput?.value || '').trim().toLowerCase();
                let visibleCount = 0;

                items.forEach(item => {
                    const name = item.dataset.name || '';
                    const menuCount = Number(item.dataset.menuCount || 0);
                    const matchesSearch = keyword === '' || name.includes(keyword);
                    const matchesFilter = activeFilter === 'all' || (activeFilter === 'has-menu' && menuCount > 0);
                    const visible = matchesSearch && matchesFilter;

                    item.classList.toggle('d-none', !visible);
                    if (visible) visibleCount++;
                });

                if (noMatch) {
                    noMatch.classList.toggle('d-none', visibleCount > 0 || items.length === 0);
                }
            };

            checkboxes.forEach(cb => cb.addEventListener('change', updateSelection));
            searchInput?.addEventListener('input', applyFilter);

            filterButtons.forEach(btn => {
                btn.addEventListener('click', () => {
                    activeFilter = btn.dataset.tenantFilter || 'all';
                    filterButtons.forEach(b => {
                        const isActive = b === btn;
                        b.classList.toggle('active', isActive);
                        b.classList.toggle('btn-primary', isActive);
                        b.classList.toggle('btn-light', !isActive);
                        b.classList.toggle('border', !isActive);
                        b.classList.toggle('text-muted', !isActive);
                    });
                    applyFilter();
                });
            });

            updateSelection();
        });
    </script>
@endsection
