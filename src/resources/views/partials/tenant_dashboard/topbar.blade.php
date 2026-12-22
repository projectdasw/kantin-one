@php
    $currentUser = auth()->user();
    $tenantName = $currentUser?->tenant?->name ?? __('Tenant');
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
                    @yield('title', __('Dashboard Kepala Tenant'))
                </div>
                <div class="text-muted text-truncate d-none d-sm-block" style="font-size: 11px;">
                    {{ $tenantName }} · {{ __('Kepala Tenant') }}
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
                        <div class="text-muted" style="font-size: 11px;">{{ __('Kepala Tenant') }}</div>
                    </div>
                    <span class="ops-avatar">{{ $userInitial }}</span>
                    <i class="fa-solid fa-chevron-down text-muted d-none d-sm-inline" style="font-size: 10px;"></i>
                </button>
                <ul class="dropdown-menu dropdown-menu-end shadow-sm border rounded-3 mt-2" style="min-width: 220px;">
                    <li class="px-3 py-2">
                        <div class="fw-semibold small text-dark">{{ $currentUser?->name }}</div>
                        @if ($currentUser?->email)
                            <div class="text-muted small text-truncate">{{ $currentUser->email }}</div>
                        @endif
                        <span class="badge bg-primary-subtle text-primary mt-1" style="font-size: 10px;">
                            {{ __('Kepala Tenant') }}
                        </span>
                    </li>
                    <li><hr class="dropdown-divider my-1"></li>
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
