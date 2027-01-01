@php
    $currentUser = auth()->user();
    $isTenant = (bool) $currentUser?->isTenant();
    $isCanteenManager = (bool) $currentUser?->isCanteenManager();
    $isManager = (bool) $currentUser?->isOutletManager();
    $isEmployee = (bool) $currentUser?->isOutletEmployee();

    $homeRoute = match (true) {
        $isTenant => route('dashboard.tenant'),
        $isCanteenManager => route('dashboard.canteen_manager'),
        $isManager => route('dashboard.outlet_manager'),
        default => route('dashboard.employee'),
    };

    $entityName = match (true) {
        $isTenant => $currentUser?->tenant?->name ?? __('Tenant'),
        $isCanteenManager => $currentUser?->canteen?->name ?? __('Kantin'),
        default => $currentUser?->outlet?->name ?? __('Outlet'),
    };

    $activeClass = match (true) {
        $isTenant => 'active',
        $isCanteenManager => 'active active--green',
        $isManager => 'active active--green',
        default => 'active active--amber',
    };
@endphp

<div class="ops-sidebar-inner d-flex flex-column h-100">
    {{-- Brand --}}
    <div class="ops-sidebar-brand d-flex align-items-center gap-2 px-3 py-3 border-bottom">
        <a href="{{ $homeRoute }}" class="d-flex align-items-center gap-2 text-decoration-none text-dark min-w-0">
            <span class="ops-brand-icon flex-shrink-0">
                <i class="fa-solid fa-utensils"></i>
            </span>
            <div class="lh-sm min-w-0">
                <div class="fw-bold fs-6">
                    Kantin<span class="text-success">.ONE</span>
                </div>
                <div class="text-muted text-truncate" style="font-size: 11px;">
                    {{ $entityName }}
                </div>
            </div>
        </a>
    </div>

    {{-- Menu Groups --}}
    <nav class="ops-sidebar-nav flex-grow-1 overflow-y-auto px-2 py-3">
        @if ($isTenant)
            <div class="ops-sidebar-group-label">{{ __('Utama') }}</div>
            <a
                href="{{ route('dashboard.tenant') }}"
                class="ops-sidebar-link {{ request()->routeIs('dashboard.tenant') ? $activeClass : '' }}"
            >
                <i class="fa-solid fa-chart-pie"></i>
                <span>{{ __('Ringkasan') }}</span>
            </a>

            <div class="ops-sidebar-group-label mt-3">{{ __('Monitoring Outlet') }}</div>
            <a
                href="{{ route('tenant.outlets') }}"
                class="ops-sidebar-link {{ request()->routeIs('tenant.outlets') ? $activeClass : '' }}"
            >
                <i class="fa-solid fa-store"></i>
                <span>{{ __('Daftar Outlet') }}</span>
            </a>
            <a
                href="{{ route('tenant.staff') }}"
                class="ops-sidebar-link {{ request()->routeIs('tenant.staff') ? $activeClass : '' }}"
            >
                <i class="fa-solid fa-users"></i>
                <span>{{ __('Pegawai & Staf') }}</span>
            </a>
            <a
                href="{{ route('tenant.products') }}"
                class="ops-sidebar-link {{ request()->routeIs('tenant.products', 'tenant.produk_tenant') ? $activeClass : '' }}"
            >
                <i class="fa-solid fa-cubes-stacked"></i>
                <span>{{ __('Produk & Menu') }}</span>
            </a>

            <div class="ops-sidebar-group-label mt-3">{{ __('Transaksi & Laporan') }}</div>
            <a
                href="{{ route('tenant.orders.history') }}"
                class="ops-sidebar-link {{ request()->routeIs('tenant.orders.history') ? $activeClass : '' }}"
            >
                <i class="fa-solid fa-receipt"></i>
                <span>{{ __('Riwayat Pesanan') }}</span>
            </a>
            <a
                href="{{ route('tenant.sales') }}"
                class="ops-sidebar-link {{ request()->routeIs('tenant.sales', 'tenant.penjualan_tenant') ? $activeClass : '' }}"
            >
                <i class="fa-solid fa-chart-line"></i>
                <span>{{ __('Penjualan & Closing') }}</span>
            </a>
        @elseif ($isCanteenManager)
            <div class="ops-sidebar-group-label">{{ __('Utama') }}</div>
            <a
                href="{{ route('dashboard.canteen_manager') }}"
                class="ops-sidebar-link {{ request()->routeIs('dashboard.canteen_manager') ? $activeClass : '' }}"
            >
                <i class="fa-solid fa-chart-pie"></i>
                <span>{{ __('Ringkasan Kantin') }}</span>
            </a>

            <div class="ops-sidebar-group-label mt-3">{{ __('Operasional Kantin') }}</div>
            <a
                href="{{ route('canteen_manager.outlets') }}"
                class="ops-sidebar-link {{ request()->routeIs('canteen_manager.outlets') ? $activeClass : '' }}"
            >
                <i class="fa-solid fa-store"></i>
                <span>{{ __('Daftar Outlet') }}</span>
            </a>
            <a
                href="{{ route('canteen_manager.orders') }}"
                class="ops-sidebar-link {{ request()->routeIs('canteen_manager.orders') ? $activeClass : '' }}"
            >
                <i class="fa-solid fa-receipt"></i>
                <span>{{ __('Monitoring Pesanan') }}</span>
            </a>
            <a
                href="{{ route('canteen_manager.tables') }}"
                class="ops-sidebar-link {{ request()->routeIs('canteen_manager.tables') ? $activeClass : '' }}"
            >
                <i class="fa-solid fa-chair"></i>
                <span>{{ __('Manajemen Meja') }}</span>
            </a>
        @elseif ($isManager)
            <div class="ops-sidebar-group-label">{{ __('Utama') }}</div>
            <a
                href="{{ route('dashboard.outlet_manager') }}"
                class="ops-sidebar-link {{ request()->routeIs('dashboard.outlet_manager') ? $activeClass : '' }}"
            >
                <i class="fa-solid fa-chart-pie"></i>
                <span>{{ __('Ringkasan') }}</span>
            </a>

            <div class="ops-sidebar-group-label mt-3">{{ __('Operasional Outlet') }}</div>
            <a
                href="{{ route('outlet_manager.orders') }}"
                class="ops-sidebar-link {{ request()->routeIs('outlet_manager.orders') ? $activeClass : '' }}"
            >
                <i class="fa-solid fa-bell-concierge"></i>
                <span>{{ __('Antrian Pesanan') }}</span>
            </a>
            <a
                href="{{ route('outlet_manager.staff') }}"
                class="ops-sidebar-link {{ request()->routeIs('outlet_manager.staff') ? $activeClass : '' }}"
            >
                <i class="fa-solid fa-users"></i>
                <span>{{ __('Pegawai Outlet') }}</span>
            </a>
            <a
                href="{{ route('tenant.products') }}"
                class="ops-sidebar-link {{ request()->routeIs('tenant.products', 'tenant.produk_tenant') ? $activeClass : '' }}"
            >
                <i class="fa-solid fa-cubes-stacked"></i>
                <span>{{ __('Produk & Menu') }}</span>
            </a>

            <div class="ops-sidebar-group-label mt-3">{{ __('Laporan') }}</div>
            <a
                href="{{ route('tenant.sales') }}"
                class="ops-sidebar-link {{ request()->routeIs('tenant.sales', 'tenant.penjualan_tenant') ? $activeClass : '' }}"
            >
                <i class="fa-solid fa-chart-line"></i>
                <span>{{ __('Penjualan & Closing') }}</span>
            </a>
        @else
            <div class="ops-sidebar-group-label">{{ __('Operasional Harian') }}</div>
            <a
                href="{{ route('dashboard.employee') }}"
                class="ops-sidebar-link {{ request()->routeIs('dashboard.employee') ? $activeClass : '' }}"
            >
                <i class="fa-solid fa-bell-concierge"></i>
                <span>{{ __('Antrian Pesanan') }}</span>
            </a>
            <a
                href="{{ route('tenant.products') }}"
                class="ops-sidebar-link {{ request()->routeIs('tenant.products', 'tenant.produk_tenant') ? $activeClass : '' }}"
            >
                <i class="fa-solid fa-cubes-stacked"></i>
                <span>{{ __('Stok Produk') }}</span>
            </a>
        @endif
    </nav>

    {{-- Sidebar Footer --}}
    <div class="ops-sidebar-footer border-top px-3 py-3">
        <div class="d-flex align-items-center justify-content-between">
            @if ($isTenant)
                <span class="badge bg-primary-subtle text-primary rounded-pill px-2 py-1" style="font-size: 11px;">
                    <i class="fa-solid fa-building me-1"></i>{{ __('Kepala Tenant') }}
                </span>
            @elseif ($isCanteenManager)
                <span class="badge bg-success-subtle text-success rounded-pill px-2 py-1" style="font-size: 11px;">
                    <i class="fa-solid fa-utensils me-1"></i>{{ __('Manager Kantin') }}
                </span>
            @elseif ($isManager)
                <span class="badge bg-success-subtle text-success rounded-pill px-2 py-1" style="font-size: 11px;">
                    <i class="fa-solid fa-user-tie me-1"></i>{{ __('Kepala Operasional') }}
                </span>
            @else
                <span class="badge bg-warning-subtle text-warning-emphasis rounded-pill px-2 py-1" style="font-size: 11px;">
                    <i class="fa-solid fa-kitchen-set me-1"></i>{{ __('Pegawai Outlet') }}
                </span>
            @endif
            <form action="{{ filament()->getLogoutUrl() }}" method="POST" class="m-0">
                @csrf
                <button type="submit" class="btn btn-sm btn-light border text-danger px-2 py-1" title="{{ __('Keluar') }}">
                    <i class="fa-solid fa-right-from-bracket"></i>
                </button>
            </form>
        </div>
    </div>
</div>
