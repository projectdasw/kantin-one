@extends('layouts.tenantdashboard')
@section('title', __('Dashboard Pegawai Outlet'))
@section('hide-default-header', true)

@section('tenant-dashboard-content')
    {{-- Unified Clean Header --}}
    <section class="ops-hero ops-hero--employee mb-4">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
            <div>
                <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                    <span class="badge bg-warning-subtle text-warning-emphasis rounded-pill px-3 py-1 fw-semibold">
                        <i class="fa-solid fa-kitchen-set me-1"></i>
                        {{ __('Pegawai Outlet') }}
                    </span>
                    @if ($outlet->canteen)
                        <span class="badge bg-light text-dark border rounded-pill px-3 py-1 fw-medium">
                            <i class="fa-solid fa-building text-warning me-1"></i>
                            {{ $outlet->canteen->name }}
                        </span>
                    @endif
                    <span class="badge bg-success-subtle text-success rounded-pill px-3 py-1 fw-medium">
                        <i class="fa-solid fa-circle-check me-1"></i>
                        {{ __(':avail/:total tersedia', ['avail' => $availableProducts, 'total' => $totalProducts]) }}
                    </span>
                </div>
                <h3 class="fw-bold mb-1 text-dark">{{ $outlet->name }}</h3>
                <p class="mb-0 text-muted small">
                    {{ __('Halo, :name — fokus proses antrian pesanan dari konfirmasi hingga siap diambil.', ['name' => auth()->user()?->name]) }}
                </p>
            </div>

            <div class="d-flex flex-wrap gap-2">
                <a href="{{ route('tenant.products') }}" class="btn btn-sm btn-outline-secondary rounded-3 px-3 py-2 fw-semibold">
                    <i class="fa-solid fa-cubes-stacked me-1"></i>
                    <span>{{ __('Kelola Stok Produk') }}</span>
                </a>
                <button type="button" class="btn btn-sm btn-warning rounded-3 px-3 py-2 fw-semibold text-dark" id="refreshOrders">
                    <i class="fa-solid fa-rotate me-1"></i>
                    <span>{{ __('Refresh Pesanan') }}</span>
                </button>
            </div>
        </div>
    </section>

    {{-- Unavailable Products Quick Alert --}}
    @if ($unavailableProducts > 0)
        <div class="ops-section-card border-warning-subtle bg-warning-subtle bg-opacity-25 px-3 px-md-4 py-3 mb-4">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2">
                <div class="d-flex align-items-start gap-2">
                    <i class="fa-solid fa-triangle-exclamation text-warning-emphasis mt-1"></i>
                    <div>
                        <div class="fw-semibold small text-dark">
                            {{ __(':count produk sedang ditandai habis / tidak aktif', ['count' => $unavailableProducts]) }}
                        </div>
                        @if (isset($unavailableProductsList) && $unavailableProductsList->count() > 0)
                            <div class="text-muted small">
                                {{ $unavailableProductsList->pluck('name')->join(', ') }}@if ($unavailableProducts > $unavailableProductsList->count()), {{ __('dan lainnya') }}@endif
                            </div>
                        @endif
                    </div>
                </div>
                <a href="{{ route('tenant.products', ['status' => 'unavailable']) }}" class="btn btn-sm btn-outline-warning text-dark rounded-3 fw-semibold flex-shrink-0">
                    {{ __('Perbarui Stok') }}
                    <i class="fa-solid fa-arrow-right ms-1"></i>
                </a>
            </div>
        </div>
    @endif

    {{-- Big Scannable Status Cards --}}
    <div class="row row-cols-2 row-cols-lg-4 g-3 mb-4">
        <div class="col">
            <div class="ops-kpi-card d-flex align-items-center gap-3">
                <span class="ops-kpi-icon bg-warning-subtle text-warning-emphasis">
                    <i class="fa-solid fa-clock"></i>
                </span>
                <div>
                    <div class="ops-kpi-label">{{ __('Menunggu') }}</div>
                    <div class="ops-kpi-value" id="countWaiting">0</div>
                </div>
            </div>
        </div>

        <div class="col">
            <div class="ops-kpi-card d-flex align-items-center gap-3">
                <span class="ops-kpi-icon bg-danger-subtle text-danger">
                    <i class="fa-solid fa-fire-burner"></i>
                </span>
                <div>
                    <div class="ops-kpi-label">{{ __('Sedang Diproses') }}</div>
                    <div class="ops-kpi-value" id="countProcessing">0</div>
                </div>
            </div>
        </div>

        <div class="col">
            <div class="ops-kpi-card d-flex align-items-center gap-3">
                <span class="ops-kpi-icon bg-info-subtle text-info-emphasis">
                    <i class="fa-solid fa-bell"></i>
                </span>
                <div>
                    <div class="ops-kpi-label">{{ __('Siap Diambil') }}</div>
                    <div class="ops-kpi-value" id="countReady">0</div>
                </div>
            </div>
        </div>

        <div class="col">
            <div class="ops-kpi-card d-flex align-items-center gap-3">
                <span class="ops-kpi-icon bg-success-subtle text-success">
                    <i class="fa-solid fa-check"></i>
                </span>
                <div>
                    <div class="ops-kpi-label">{{ __('Selesai') }}</div>
                    <div class="ops-kpi-value" id="countCompleted">0</div>
                </div>
            </div>
        </div>
    </div>

    {{-- Live Order Queue --}}
    <section class="ops-section-card p-3 p-md-4">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-3">
            <div>
                <h5 class="ops-section-title">{{ __('Daftar Pesanan Masuk') }}</h5>
                <p class="ops-section-subtitle">
                    {{ __('Alur kerja:') }}
                    <span class="fw-medium text-dark">{{ __('Menunggu') }}</span>
                    <i class="fa-solid fa-arrow-right mx-1 text-muted" style="font-size: 10px;"></i>
                    <span class="fw-medium text-dark">{{ __('Diproses') }}</span>
                    <i class="fa-solid fa-arrow-right mx-1 text-muted" style="font-size: 10px;"></i>
                    <span class="fw-medium text-dark">{{ __('Siap Diambil') }}</span>
                    <i class="fa-solid fa-arrow-right mx-1 text-muted" style="font-size: 10px;"></i>
                    <span class="fw-medium text-dark">{{ __('Selesai') }}</span>
                </p>
            </div>

            <div class="w-100 w-md-auto" style="max-width: 320px;">
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-white border-end-0 text-muted">
                        <i class="fa-solid fa-magnifying-glass"></i>
                    </span>
                    <input
                        type="search"
                        class="form-control border-start-0"
                        id="searchOrders"
                        placeholder="{{ __('Cari kode pesanan / nama') }}"
                        aria-label="{{ __('Cari kode pesanan') }}"
                    >
                </div>
            </div>
        </div>

        <ul class="nav nav-pills ops-filter-bar gap-2 mb-3" id="orderFilters">
            <li class="nav-item">
                <button class="btn btn-sm btn-outline-secondary active" data-filter="all">
                    {{ __('Semua Pesanan') }}
                </button>
            </li>
            <li class="nav-item">
                <button class="btn btn-sm btn-outline-warning text-dark" data-filter="pending">
                    {{ __('Menunggu Konfirmasi') }}
                </button>
            </li>
            <li class="nav-item">
                <button class="btn btn-sm btn-outline-danger" data-filter="preparing">
                    {{ __('Sedang Diproses') }}
                </button>
            </li>
            <li class="nav-item">
                <button class="btn btn-sm btn-outline-info text-dark" data-filter="ready">
                    {{ __('Siap Diambil') }}
                </button>
            </li>
            <li class="nav-item">
                <button class="btn btn-sm btn-outline-success" data-filter="completed">
                    {{ __('Selesai') }}
                </button>
            </li>
        </ul>

        <hr class="my-3 opacity-10">

        <div id="ordersContainer">
            <div class="ops-empty-state">
                <div class="display-6 text-secondary mb-2">
                    <i class="fa-solid fa-receipt"></i>
                </div>
                <h6 class="m-0 fw-semibold text-dark">{{ __('Belum ada pesanan masuk') }}</h6>
                <p class="text-muted small mb-0 mt-1">{{ __('Pesanan baru dari pelanggan akan otomatis muncul di sini.') }}</p>
            </div>
        </div>
    </section>

    @vite('resources/js/pages/customer/tenant-orders.js')
@endsection
