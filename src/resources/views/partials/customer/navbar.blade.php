@php
    $cartItemsCount = collect(session('customer_cart', []))->sum(function ($tenantCart) {
        return collect($tenantCart['items'] ?? [])->sum(fn ($item) => (int) ($item['quantity'] ?? 0));
    });

    $navService = $customerService ?? session('customer_service');
    $navServiceType = $navService['service_type'] ?? null;
    $navTable = $selectedTable ?? null;

    if (! $navTable && $navServiceType === 'dine_in') {
        $navTableId = $navService['table_id'] ?? session('customer_table_id');
        if ($navTableId) {
            $navTable = \App\Models\Table::query()
                ->with(['canteen'])
                ->find($navTableId);
        }
    }

    $navBrandTitle = match ($navServiceType) {
        'dine_in' => $navTable
            ? ($navTable->name ?: __('Meja') . ' ' . $navTable->table_number)
            : __('Dine In'),
        'take_away' => __('Take Away'),
        'after_activity' => __('Pesanan Terjadwal'),
        default => 'Kantin.ONE',
    };

    $navBrandSubtitle = match ($navServiceType) {
        'dine_in' => __('Dine In') . ($navTable?->canteen?->name ? ' · ' . $navTable->canteen->name : ''),
        'take_away' => __('Pengambilan di Outlet'),
        'after_activity' => __('Sesuai Jadwal Pengambilan'),
        default => __('Pemesanan Kantin Digital'),
    };
@endphp

<nav class="container px-3 px-md-4 py-2">
    <div class="d-flex justify-content-between align-items-center gap-2 gap-md-3">
        {{-- Brand: Logo + Nama Meja & Jenis Layanan --}}
        <a href="{{ route('customer.index') }}" class="d-flex align-items-center text-decoration-none text-dark gap-2 min-w-0">
            <span class="cust-brand-badge">
                <i class="fa-solid fa-utensils"></i>
            </span>
            <div class="lh-sm min-w-0">
                <div class="fw-bold text-truncate" style="font-size: 1rem;">
                    @if ($navBrandTitle === 'Kantin.ONE')
                        Kantin<span class="text-primary">.ONE</span>
                    @else
                        {{ $navBrandTitle }}
                    @endif
                </div>
                <span class="text-muted d-block text-truncate" style="font-size: 11px;">
                    {{ $navBrandSubtitle }}
                </span>
            </div>
        </a>

        {{-- Desktop Navigation Links --}}
        <div class="d-none d-md-flex align-items-center gap-1 justify-content-center">
            <a href="{{ route('customer.tenants') }}" class="cust-nav-link {{ request()->routeIs('customer.index', 'customer.tenants', 'customer.products') ? 'active' : '' }}">
                <i class="fa-solid fa-house"></i>
                <span>{{ __('Pesan') }}</span>
            </a>
            <a href="{{ route('customer.cart') }}" class="cust-nav-link {{ request()->routeIs('customer.cart', 'customer.checkout') ? 'active' : '' }}">
                <i class="fa-solid fa-basket-shopping"></i>
                <span>{{ __('Keranjang') }}</span>
                <span class="badge rounded-pill {{ request()->routeIs('customer.cart', 'customer.checkout') ? 'bg-primary text-white' : 'bg-primary-subtle text-primary' }} px-2 py-1" style="font-size: 10px;" data-navbar-cart-count>
                    {{ $cartItemsCount }}
                </span>
            </a>
            <a href="{{ route('customer.history') }}" class="cust-nav-link {{ request()->routeIs('customer.history', 'customer.history.search') ? 'active' : '' }}">
                <i class="fa-solid fa-clock-rotate-left"></i>
                <span>{{ __('History') }}</span>
            </a>
            <a href="{{ route('customer.status') }}" class="cust-nav-link {{ request()->routeIs('customer.status') ? 'active' : '' }}">
                <i class="fa-solid fa-location-crosshairs"></i>
                <span>{{ __('Lacak') }}</span>
            </a>
        </div>

        {{-- Right: Language Switcher + Ubah Layanan Button --}}
        <div class="d-flex align-items-center gap-2 flex-shrink-0">
            <div class="btn-group btn-group-sm" role="group" aria-label="{{ __('Pilih bahasa') }}">
                <a href="{{ route('locale.switch', 'id') }}" class="btn {{ app()->getLocale() === 'id' ? 'btn-primary' : 'btn-light border text-muted' }} px-2 fw-semibold" style="font-size: 11px;">ID</a>
                <a href="{{ route('locale.switch', 'en') }}" class="btn {{ app()->getLocale() === 'en' ? 'btn-primary' : 'btn-light border text-muted' }} px-2 fw-semibold" style="font-size: 11px;">EN</a>
            </div>

            <a href="{{ route('customer.index') }}" class="cust-service-btn">
                <i class="fa-solid fa-arrows-rotate text-primary"></i>
                <span class="d-none d-sm-inline">{{ __('Ubah Layanan') }}</span>
            </a>
        </div>
    </div>
</nav>
