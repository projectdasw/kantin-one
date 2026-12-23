@php
    $cartItemsCount = collect(session('customer_cart', []))->sum(function ($tenantCart) {
        return collect($tenantCart['items'] ?? [])->sum(fn ($item) => (int) ($item['quantity'] ?? 0));
    });
@endphp

<nav class="container px-3 px-md-4 py-2">
    <div class="d-flex flex-wrap flex-md-nowrap justify-content-between align-items-center gap-2 gap-md-3">
        {{-- Brand --}}
        <a href="{{ route('customer.index') }}" class="d-flex align-items-center text-decoration-none text-dark gap-2 flex-shrink-0 order-1">
            <span class="cust-brand-badge">
                <i class="fa-solid fa-utensils"></i>
            </span>
            <div class="lh-sm">
                <div class="fw-bold fs-5">
                    Kantin<span class="text-primary">.ONE</span>
                </div>
                <span class="text-muted d-none d-sm-block" style="font-size: 11px;">
                    {{ __('Pemesanan Kantin Digital') }}
                </span>
            </div>
        </a>

        {{-- Navigation Links --}}
        <div class="d-flex align-items-center gap-1 flex-grow-1 flex-md-grow-0 justify-content-center order-3 order-md-2 pt-1 pt-md-0" style="min-width: 0;">
            <a href="{{ route('customer.index') }}" class="cust-nav-link {{ request()->routeIs('customer.index', 'customer.tenants', 'customer.products') ? 'active' : '' }}">
                <i class="fa-solid fa-house"></i>
                <span>{{ __('Pesan') }}</span>
            </a>
            <a href="{{ route('customer.history') }}" class="cust-nav-link {{ request()->routeIs('customer.history', 'customer.history.search') ? 'active' : '' }}">
                <i class="fa-solid fa-clock-rotate-left"></i>
                <span>{{ __('Riwayat') }}</span>
            </a>
            <a href="{{ route('customer.status') }}" class="cust-nav-link {{ request()->routeIs('customer.status') ? 'active' : '' }}">
                <i class="fa-solid fa-location-crosshairs"></i>
                <span>{{ __('Lacak') }}</span>
            </a>
        </div>

        {{-- Right: Language Switcher + Cart Button --}}
        <div class="d-flex align-items-center gap-2 flex-shrink-0 order-2 order-md-3">
            <div class="btn-group btn-group-sm" role="group" aria-label="{{ __('Pilih bahasa') }}">
                <a href="{{ route('locale.switch', 'id') }}" class="btn {{ app()->getLocale() === 'id' ? 'btn-primary' : 'btn-light border text-muted' }} px-2 fw-semibold" style="font-size: 11px;">ID</a>
                <a href="{{ route('locale.switch', 'en') }}" class="btn {{ app()->getLocale() === 'en' ? 'btn-primary' : 'btn-light border text-muted' }} px-2 fw-semibold" style="font-size: 11px;">EN</a>
            </div>

            <a href="{{ route('customer.cart') }}" class="cust-cart-btn">
                <i class="fa-solid fa-basket-shopping"></i>
                <span class="d-none d-sm-inline">{{ __('Keranjang') }}</span>
                <span class="badge rounded-pill bg-white text-primary px-2 py-1" style="font-size: 11px;" data-navbar-cart-count>
                    {{ $cartItemsCount }}
                </span>
            </a>
        </div>
    </div>
</nav>
