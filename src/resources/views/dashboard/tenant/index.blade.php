@extends('layouts.tenantdashboard')
@section('title', __('Dashboard Kantin'))
@section('page-title', __('Dashboard Kantin'))
@section('page-description', __('Kelola dan pantau pesanan pelanggan'))
@section('tenant-dashboard-content')
    @php
        $currentUser = auth()->user();
        $displayEntity = $currentUser?->outlet?->name
            ?? $currentUser?->tenant?->name
            ?? __('Outlet');
    @endphp

    @section('buttonlist_dashboard')
        <button type="button" class="btn btn-sm btn-outline-primary rounded-3 px-3 fw-semibold" id="refreshOrders">
            <i class="fa-solid fa-rotate me-1"></i>
            <span>{{ __('Refresh Data') }}</span>
        </button>
    @endsection

    <div class="row row-cols-2 row-cols-lg-4 g-3 mb-4">
        <div class="col">
            <div class="ops-stat-card h-100">
                <div class="ops-stat-accent bg-warning"></div>
                <div class="p-3 d-flex align-items-center gap-3">
                    <span class="ops-stat-icon bg-warning-subtle text-warning-emphasis">
                        <i class="fa-solid fa-clock"></i>
                    </span>
                    <div>
                        <div class="text-muted small mb-1">{{ __('Verifikasi Pesanan') }}</div>
                        <div class="ops-stat-value" id="countWaiting">0</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col">
            <div class="ops-stat-card h-100">
                <div class="ops-stat-accent bg-danger"></div>
                <div class="p-3 d-flex align-items-center gap-3">
                    <span class="ops-stat-icon bg-danger-subtle text-danger">
                        <i class="fa-solid fa-fire-burner"></i>
                    </span>
                    <div>
                        <div class="text-muted small mb-1">{{ __('Sedang diproses') }}</div>
                        <div class="ops-stat-value" id="countProcessing">0</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col">
            <div class="ops-stat-card h-100">
                <div class="ops-stat-accent bg-info"></div>
                <div class="p-3 d-flex align-items-center gap-3">
                    <span class="ops-stat-icon bg-info-subtle text-info-emphasis">
                        <i class="fa-solid fa-bell"></i>
                    </span>
                    <div>
                        <div class="text-muted small mb-1">{{ __('Siap diambil') }}</div>
                        <div class="ops-stat-value" id="countReady">0</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col">
            <div class="ops-stat-card h-100">
                <div class="ops-stat-accent bg-success"></div>
                <div class="p-3 d-flex align-items-center gap-3">
                    <span class="ops-stat-icon bg-success-subtle text-success">
                        <i class="fa-solid fa-check"></i>
                    </span>
                    <div>
                        <div class="text-muted small mb-1">{{ __('Pesanan Selesai') }}</div>
                        <div class="ops-stat-value" id="countCompleted">0</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <section class="ops-section-card p-3 p-md-4">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-3">
            <div class="d-flex align-items-center gap-3">
                <span class="ops-stat-icon bg-primary-subtle text-primary">
                    <i class="fa-solid fa-bowl-rice"></i>
                </span>
                <div>
                    <h5 class="m-0 fw-bold text-dark">{{ __('Daftar Pesanan') }}</h5>
                    <span class="text-muted small">
                        {{ __('Kelola daftar pesanan') }} — {{ $displayEntity }}.
                    </span>
                </div>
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
                        placeholder="{{ __('Cari kode pesanan') }}"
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
