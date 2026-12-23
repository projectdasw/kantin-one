@php
    $currentUser = auth()->user();
    $tenantName = $currentUser?->tenant?->name ?? __('Tenant');
@endphp

<div class="ops-sidebar-inner d-flex flex-column h-100">
    {{-- Brand --}}
    <div class="ops-sidebar-brand d-flex align-items-center gap-2 px-3 py-3 border-bottom">
        <a href="{{ route('dashboard.tenant') }}" class="d-flex align-items-center gap-2 text-decoration-none text-dark min-w-0">
            <span class="ops-brand-icon flex-shrink-0">
                <i class="fa-solid fa-utensils"></i>
            </span>
            <div class="lh-sm min-w-0">
                <div class="fw-bold fs-6">
                    Kantin<span class="text-success">.ONE</span>
                </div>
                <div class="text-muted text-truncate" style="font-size: 11px;">
                    {{ $tenantName }}
                </div>
            </div>
        </a>
    </div>

    {{-- Menu Groups --}}
    <nav class="ops-sidebar-nav flex-grow-1 overflow-y-auto px-2 py-3">
        <div class="ops-sidebar-group-label">{{ __('Utama') }}</div>
        <a
            href="{{ route('dashboard.tenant') }}"
            class="ops-sidebar-link {{ request()->routeIs('dashboard.tenant') ? 'active' : '' }}"
        >
            <i class="fa-solid fa-chart-pie"></i>
            <span>{{ __('Ringkasan') }}</span>
        </a>

        <div class="ops-sidebar-group-label mt-3">{{ __('Monitoring Outlet') }}</div>
        <a
            href="{{ route('tenant.outlets') }}"
            class="ops-sidebar-link {{ request()->routeIs('tenant.outlets') ? 'active' : '' }}"
        >
            <i class="fa-solid fa-store"></i>
            <span>{{ __('Daftar Outlet') }}</span>
        </a>
        <a
            href="{{ route('tenant.staff') }}"
            class="ops-sidebar-link {{ request()->routeIs('tenant.staff') ? 'active' : '' }}"
        >
            <i class="fa-solid fa-users"></i>
            <span>{{ __('Pegawai & Staf') }}</span>
        </a>
        <a
            href="{{ route('tenant.products') }}"
            class="ops-sidebar-link {{ request()->routeIs('tenant.products', 'tenant.produk_tenant') ? 'active' : '' }}"
        >
            <i class="fa-solid fa-cubes-stacked"></i>
            <span>{{ __('Produk & Menu') }}</span>
        </a>

        <div class="ops-sidebar-group-label mt-3">{{ __('Transaksi & Laporan') }}</div>
        <a
            href="{{ route('tenant.orders.history') }}"
            class="ops-sidebar-link {{ request()->routeIs('tenant.orders.history') ? 'active' : '' }}"
        >
            <i class="fa-solid fa-receipt"></i>
            <span>{{ __('Riwayat Pesanan') }}</span>
        </a>
        <a
            href="{{ route('tenant.sales') }}"
            class="ops-sidebar-link {{ request()->routeIs('tenant.sales', 'tenant.penjualan_tenant') ? 'active' : '' }}"
        >
            <i class="fa-solid fa-chart-line"></i>
            <span>{{ __('Penjualan & Closing') }}</span>
        </a>
    </nav>

    {{-- Sidebar Footer --}}
    <div class="ops-sidebar-footer border-top px-3 py-3">
        <div class="d-flex align-items-center justify-content-between">
            <span class="badge bg-primary-subtle text-primary rounded-pill px-2 py-1" style="font-size: 11px;">
                <i class="fa-solid fa-building me-1"></i>{{ __('Kepala Tenant') }}
            </span>
            <form action="{{ filament()->getLogoutUrl() }}" method="POST" class="m-0">
                @csrf
                <button type="submit" class="btn btn-sm btn-light border text-danger px-2 py-1" title="{{ __('Keluar') }}">
                    <i class="fa-solid fa-right-from-bracket"></i>
                </button>
            </form>
        </div>
    </div>
</div>
