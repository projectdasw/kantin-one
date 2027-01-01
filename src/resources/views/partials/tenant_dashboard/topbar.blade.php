@php
    $currentUser = auth()->user();
    $isTenant = (bool) $currentUser?->isTenant();
    $isCanteenManager = (bool) $currentUser?->isCanteenManager();
    $isManager = (bool) $currentUser?->isOutletManager();

    $entityName = match (true) {
        $isTenant => $currentUser?->tenant?->name ?? __('Tenant'),
        $isCanteenManager => $currentUser?->canteen?->name ?? __('Kantin'),
        default => $currentUser?->outlet?->name ?? __('Outlet'),
    };

    $roleLabel = match (true) {
        $isTenant => __('Kepala Tenant'),
        $isCanteenManager => __('Manager Kantin'),
        $isManager => __('Kepala Operasional Outlet'),
        default => __('Pegawai Outlet'),
    };

    $roleBadgeClass = match (true) {
        $isTenant => 'bg-primary-subtle text-primary',
        $isCanteenManager => 'bg-success-subtle text-success',
        $isManager => 'bg-success-subtle text-success',
        default => 'bg-warning-subtle text-warning-emphasis',
    };

    $avatarStyle = match (true) {
        $isTenant => '',
        $isCanteenManager => 'background: linear-gradient(135deg, #0d9488, #14b8a6);',
        $isManager => 'background: linear-gradient(135deg, #059669, #10b981);',
        default => 'background: linear-gradient(135deg, #d97706, #f59e0b);',
    };

    $defaultPageTitle = match (true) {
        $isTenant => __('Dashboard Kepala Tenant'),
        $isCanteenManager => __('Dashboard Manager Kantin'),
        $isManager => __('Dashboard Operasional Outlet'),
        default => __('Dashboard Pegawai Outlet'),
    };

    $userInitial = mb_strtoupper(mb_substr(trim($currentUser?->name ?? 'U'), 0, 1));
@endphp

<header class="ops-topbar px-3 px-md-4">
    <div class="d-flex align-items-center justify-content-between h-100 gap-2">
        {{-- Left: Mobile Sidebar Toggle + Page Context --}}
        <div class="d-flex align-items-center gap-2 min-w-0">
            <button
                type="button"
                class="btn btn-sm btn-light border d-lg-none px-2 py-1"
                data-bs-toggle="offcanvas"
                data-bs-target="#tenantSidebarOffcanvas"
                aria-controls="tenantSidebarOffcanvas"
                aria-label="{{ __('Buka menu') }}"
            >
                <i class="fa-solid fa-bars"></i>
            </button>

            <div class="lh-sm min-w-0">
                <div class="fw-semibold text-dark text-truncate" style="font-size: 0.95rem;">
                    @yield('title', $defaultPageTitle)
                </div>
                <div class="text-muted text-truncate d-none d-sm-block" style="font-size: 11px;">
                    {{ $entityName }} · {{ $roleLabel }}
                </div>
            </div>
        </div>

        {{-- Right: Language Switcher + Profile Dropdown --}}
        <div class="d-flex align-items-center gap-2 flex-shrink-0">
            <div class="ops-lang-pill" role="group" aria-label="{{ __('Pilih bahasa') }}">
                <a href="{{ route('locale.switch', 'id') }}" class="ops-lang-btn {{ app()->getLocale() === 'id' ? 'active' : '' }}">ID</a>
                <a href="{{ route('locale.switch', 'en') }}" class="ops-lang-btn {{ app()->getLocale() === 'en' ? 'active' : '' }}">EN</a>
            </div>

            <div class="dropdown">
                <button class="ops-profile-btn" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                    <div class="text-end d-none d-sm-block lh-sm">
                        <div class="fw-semibold small text-dark">{{ $currentUser?->name }}</div>
                        <div class="text-muted" style="font-size: 11px;">{{ $roleLabel }}</div>
                    </div>
                    <span class="ops-avatar" @if ($avatarStyle !== '') style="{{ $avatarStyle }}" @endif>{{ $userInitial }}</span>
                    <i class="fa-solid fa-chevron-down text-muted d-none d-sm-inline" style="font-size: 10px;"></i>
                </button>
                <ul class="dropdown-menu dropdown-menu-end shadow-sm border rounded-3 mt-2" style="min-width: 220px;">
                    <li class="px-3 py-2">
                        <div class="fw-semibold small text-dark">{{ $currentUser?->name }}</div>
                        @if ($currentUser?->email)
                            <div class="text-muted small text-truncate">{{ $currentUser->email }}</div>
                        @endif
                        <span class="badge {{ $roleBadgeClass }} mt-1" style="font-size: 10px;">
                            {{ $roleLabel }}
                        </span>
                    </li>
                    <li><hr class="dropdown-divider my-1"></li>
                    @if ($isTenant)
                        <li>
                            <a href="{{ route('tenant.outlets') }}" class="dropdown-item small">
                                <i class="fa-solid fa-store text-muted me-2"></i>{{ __('Daftar Outlet') }}
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('tenant.staff') }}" class="dropdown-item small">
                                <i class="fa-solid fa-users text-muted me-2"></i>{{ __('Pegawai & Staf') }}
                            </a>
                        </li>
                    @elseif ($isCanteenManager)
                        <li>
                            <a href="{{ route('canteen_manager.outlets') }}" class="dropdown-item small">
                                <i class="fa-solid fa-store text-muted me-2"></i>{{ __('Daftar Outlet') }}
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('canteen_manager.orders') }}" class="dropdown-item small">
                                <i class="fa-solid fa-receipt text-muted me-2"></i>{{ __('Monitoring Pesanan') }}
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('canteen_manager.tables') }}" class="dropdown-item small">
                                <i class="fa-solid fa-chair text-muted me-2"></i>{{ __('Manajemen Meja') }}
                            </a>
                        </li>
                    @elseif ($isManager)
                        <li>
                            <a href="{{ route('outlet_manager.orders') }}" class="dropdown-item small">
                                <i class="fa-solid fa-bell-concierge text-muted me-2"></i>{{ __('Antrian Pesanan') }}
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('outlet_manager.staff') }}" class="dropdown-item small">
                                <i class="fa-solid fa-users text-muted me-2"></i>{{ __('Pegawai Outlet') }}
                            </a>
                        </li>
                    @else
                        <li>
                            <a href="{{ route('dashboard.employee') }}" class="dropdown-item small">
                                <i class="fa-solid fa-bell-concierge text-muted me-2"></i>{{ __('Antrian Pesanan') }}
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('tenant.products') }}" class="dropdown-item small">
                                <i class="fa-solid fa-cubes-stacked text-muted me-2"></i>{{ __('Stok Produk') }}
                            </a>
                        </li>
                    @endif
                    <li><hr class="dropdown-divider my-1"></li>
                    <li>
                        <form action="{{ filament()->getLogoutUrl() }}" method="POST">
                            @csrf
                            <button type="submit" class="dropdown-item small text-danger">
                                <i class="fa-solid fa-right-from-bracket me-2"></i>
                                <span>{{ __('Keluar') }}</span>
                            </button>
                        </form>
                    </li>
                </ul>
            </div>
        </div>
    </div>
</header>
