@php
    $currentUser = auth()->user();
    $displayEntity = $currentUser?->outlet?->name
        ?? $currentUser?->tenant?->name
        ?? __('Pengelola Kantin');
@endphp

<div class="d-flex flex-row justify-content-around align-items-center p-3">
    <div class="d-flex flex-row align-items-center">
        <span class="text-bg-success bg-gradient p-2 fs-5 rounded-3">
            <i class="fa-solid fa-utensils"></i>
        </span>
        <div class="ms-3">
            <h6 class="m-0" style="font-weight: 800;">
                Kantin<span class="text-success">.ONE</span>
            </h6>
            <span class="text-muted" style="font-size: 11px;">{{ $displayEntity }}</span>
        </div>
    </div>
    <ul class="nav nav-pills gap-1">
        <li class="nav-item">
            <a class="nav-link {{ request()->routeIs('dashboard.canteen_manager') ? 'active' : '' }}" href="{{ route('dashboard.canteen_manager') }}">
                <i class="fa-solid fa-house"></i>
                <span>{{ __('Beranda') }}</span>
            </a>
        </li>
    </ul>
    <div class="d-flex align-items-center gap-2">
        <div class="btn-group btn-group-sm" role="group" aria-label="{{ __('Pilih bahasa') }}">
            <a href="{{ route('locale.switch', 'id') }}" class="btn {{ app()->getLocale() === 'id' ? 'btn-success' : 'btn-outline-secondary' }}">ID</a>
            <a href="{{ route('locale.switch', 'en') }}" class="btn {{ app()->getLocale() === 'en' ? 'btn-success' : 'btn-outline-secondary' }}">EN</a>
        </div>
        <div class="dropstart">
            <ul class="dropdown-menu">
                <li><hr class="dropdown-divider"></li>
                <li>
                    <form action="{{ filament()->getLogoutUrl() }}" method="POST">
                        @csrf

                        <button type="submit" class="dropdown-item text-danger">
                            <i class="fa-solid fa-right-from-bracket me-1"></i>
                            <span>{{ __('Keluar') }}</span>
                        </button>
                    </form>
                </li>
            </ul>
            <button class="btn btn-sm btn-outline-success bg-gradient d-flex justify-content-center align-items-center p-1"
                data-bs-toggle="dropdown" aria-expanded="false">
                <i class="fa-solid fa-chevron-left"></i>
                <div class="mx-3 text-end">
                    <h6 class="fw-bold m-0">{{ $currentUser?->name }}</h6>
                    <span class="small" style="font-size: 12px;">
                        {{ $displayEntity }}
                    </span>
                </div>
                <div class="fs-6 text-bg-primary bg-gradient px-3 py-2 rounded-circle border border-1 border-light">
                    {{ strtoupper(substr($currentUser?->name ?? 'U', 0, 1)) }}
                </div>
            </button>
        </div>
    </div>
</div>
