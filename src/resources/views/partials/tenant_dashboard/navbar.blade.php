@php
    $currentUser = auth()->user();
    $role = $currentUser?->role ?? '';
    $homeRoute = match ($role) {
        'tenant' => route('dashboard.tenant'),
        'outlet_manager', 'canteen_manager' => route('dashboard.outlet_manager'),
        'tenant_employee' => route('dashboard.employee'),
        default => route('dashboard.tenant'),
    };
    $isHomeActive = request()->routeIs('dashboard.tenant', 'dashboard.outlet_manager', 'dashboard.employee');
    $displayEntity = $role === 'tenant'
        ? ($currentUser?->tenant?->name ?? __('Tenant'))
        : ($currentUser?->outlet?->name ?? $currentUser?->tenant?->name ?? __('Outlet'));
    $roleMeta = match ($role) {
        'tenant' => ['label' => __('Kepala Tenant'), 'badge' => 'bg-primary-subtle text-primary'],
        'outlet_manager', 'canteen_manager' => ['label' => __('Kepala Operasional Outlet'), 'badge' => 'bg-success-subtle text-success'],
        'tenant_employee' => ['label' => __('Pegawai Outlet'), 'badge' => 'bg-warning-subtle text-warning-emphasis'],
        default => ['label' => $displayEntity, 'badge' => 'bg-secondary-subtle text-secondary'],
    };
    $canViewSales = in_array($role, ['tenant', 'outlet_manager', 'canteen_manager'], true);
    $userInitial = mb_strtoupper(mb_substr(trim($currentUser?->name ?? 'U'), 0, 1));
@endphp

<nav class="container-xl px-3 px-md-4 py-2">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2">
        <a href="{{ $homeRoute }}" class="d-flex align-items-center text-decoration-none text-dark gap-2">
            <span class="ops-brand-icon">
                <i class="fa-solid fa-utensils"></i>
            </span>
            <div class="lh-sm">
                <div class="fw-bold fs-6">
                    Kantin<span class="text-success">.ONE</span>
                </div>
                <span class="text-muted" style="font-size: 11px;">{{ $displayEntity }}</span>
            </div>
        </a>

        <ul class="nav ops-nav gap-1 order-3 order-lg-2 w-100 w-lg-auto justify-content-start justify-content-lg-center pt-1 pt-lg-0">
            <li class="nav-item">
                <a class="nav-link {{ $isHomeActive ? 'active' : '' }}" href="{{ $homeRoute }}">
                    <i class="fa-solid fa-house"></i>
                    <span>{{ $role === 'tenant_employee' ? __('Pesanan Aktif') : __('Beranda') }}</span>
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link {{ request()->routeIs('tenant.products', 'tenant.produk_tenant') ? 'active' : '' }}" href="{{ route('tenant.products') }}">
                    <i class="fa-solid fa-cubes-stacked"></i>
                    <span>{{ __('Produk Kantin') }}</span>
                </a>
            </li>
            @if ($canViewSales)
                <li class="nav-item">
                    <a class="nav-link {{ request()->routeIs('tenant.sales', 'tenant.penjualan_tenant') ? 'active' : '' }}" href="{{ route('tenant.sales') }}">
                        <i class="fa-solid fa-chart-line"></i>
                        <span>{{ __('Penjualan') }}</span>
                    </a>
                </li>
            @endif
        </ul>

        <div class="d-flex align-items-center gap-2 order-2 order-lg-3">
            <div class="btn-group btn-group-sm" role="group" aria-label="{{ __('Pilih bahasa') }}">
                <a href="{{ route('locale.switch', 'id') }}" class="btn {{ app()->getLocale() === 'id' ? 'btn-success' : 'btn-outline-secondary' }}">ID</a>
                <a href="{{ route('locale.switch', 'en') }}" class="btn {{ app()->getLocale() === 'en' ? 'btn-success' : 'btn-outline-secondary' }}">EN</a>
            </div>

            <div class="dropdown">
                <button class="ops-profile-btn" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                    <div class="text-end d-none d-sm-block lh-sm">
                        <div class="fw-semibold small text-dark">{{ $currentUser?->name }}</div>
                        <div class="text-muted" style="font-size: 11px;">{{ $roleMeta['label'] }}</div>
                    </div>
                    <span class="ops-avatar">{{ $userInitial }}</span>
                </button>
                <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0 rounded-3 mt-2">
                    <li class="px-3 py-2 d-sm-none">
                        <div class="fw-semibold small">{{ $currentUser?->name }}</div>
                        <div class="text-muted" style="font-size: 11px;">{{ $roleMeta['label'] }}</div>
                    </li>
                    <li class="px-3 py-1">
                        <span class="badge {{ $roleMeta['badge'] }} small">{{ $roleMeta['label'] }}</span>
                    </li>
                    <li><hr class="dropdown-divider"></li>
                    <li>
                        <form action="{{ filament()->getLogoutUrl() }}" method="POST">
                            @csrf
                            <button type="submit" class="dropdown-item text-danger">
                                <i class="fa-solid fa-right-from-bracket me-2"></i>
                                <span>{{ __('Keluar') }}</span>
                            </button>
                        </form>
                    </li>
                </ul>
            </div>
        </div>
    </div>
</nav>
