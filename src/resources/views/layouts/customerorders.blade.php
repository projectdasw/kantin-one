@extends('layouts.app')

@push('styles')
    <style>
        :root {
            --cust-bg: #f5f7fb;
            --cust-surface: #ffffff;
            --cust-border: #e6ebf2;
            --cust-border-strong: #cfd8e3;
            --cust-text: #0f172a;
            --cust-muted: #64748b;
            --cust-shadow-sm: 0 1px 2px rgba(15, 23, 42, 0.04), 0 4px 14px rgba(15, 23, 42, 0.04);
            --cust-shadow-md: 0 8px 24px rgba(15, 23, 42, 0.08);
        }

        .cust-shell {
            min-height: 100vh;
            background: var(--cust-bg);
            color: var(--cust-text);
            padding-bottom: 4rem;
        }

        .cust-navbar-wrap {
            position: sticky;
            top: 0;
            z-index: 1030;
            background: rgba(255, 255, 255, 0.94);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            border-bottom: 1px solid var(--cust-border);
        }

        .cust-brand-badge {
            width: 38px;
            height: 38px;
            border-radius: 12px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, #2563eb, #1d4ed8);
            color: #fff;
            font-size: 0.95rem;
            box-shadow: 0 4px 10px rgba(37, 99, 235, 0.25);
            flex-shrink: 0;
        }

        .cust-nav-link {
            color: #475569;
            font-weight: 500;
            font-size: 0.875rem;
            border-radius: 10px;
            padding: 0.45rem 0.85rem;
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            text-decoration: none;
            transition: all 0.15s ease;
        }

        .cust-nav-link:hover {
            background: #f1f5f9;
            color: var(--cust-text);
        }

        .cust-nav-link.active {
            background: #eff6ff;
            color: #1d4ed8;
            font-weight: 600;
        }

        .cust-service-btn {
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            padding: 0.42rem 0.85rem;
            border-radius: 999px;
            border: 1px solid var(--cust-border-strong);
            background: #fff;
            color: var(--cust-text);
            font-size: 0.8rem;
            font-weight: 600;
            text-decoration: none;
            transition: all 0.15s ease;
            white-space: nowrap;
        }

        .cust-service-btn:hover {
            background: #eff6ff;
            border-color: #93c5fd;
            color: #1d4ed8;
        }

        .cust-bottom-nav {
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            z-index: 1040;
            background: rgba(255, 255, 255, 0.96);
            backdrop-filter: blur(14px);
            -webkit-backdrop-filter: blur(14px);
            border-top: 1px solid var(--cust-border);
            box-shadow: 0 -6px 24px rgba(15, 23, 42, 0.08);
            padding: 0.4rem 0.5rem calc(0.45rem + env(safe-area-inset-bottom, 0px));
        }

        .cust-bottom-nav-item {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 0.2rem;
            padding: 0.4rem 0.25rem;
            border-radius: 12px;
            color: #64748b;
            font-size: 0.7rem;
            font-weight: 500;
            text-decoration: none;
            position: relative;
            transition: all 0.15s ease;
        }

        .cust-bottom-nav-item i {
            font-size: 1.05rem;
        }

        .cust-bottom-nav-item.active {
            color: #1d4ed8;
            background: #eff6ff;
            font-weight: 600;
        }

        .cust-bottom-nav-badge {
            position: absolute;
            top: 2px;
            right: calc(50% - 20px);
            min-width: 18px;
            height: 18px;
            padding: 0 5px;
            border-radius: 999px;
            background: #2563eb;
            color: #fff;
            font-size: 10px;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            line-height: 1;
            box-shadow: 0 2px 6px rgba(37, 99, 235, 0.35);
        }

        .cust-card {
            background: var(--cust-surface);
            border: 1px solid var(--cust-border);
            border-radius: 18px;
            box-shadow: var(--cust-shadow-sm);
        }

        .cust-empty {
            background: #f8fafc;
            border: 1px dashed #cbd5e1;
            border-radius: 16px;
            padding: 2.5rem 1.25rem;
            text-align: center;
        }

        .cust-qty-box {
            display: inline-flex;
            align-items: center;
            gap: 0.65rem;
            background: #f8fafc;
            border: 1px solid var(--cust-border);
            border-radius: 999px;
            padding: 0.2rem 0.35rem;
        }

        .cust-qty-btn {
            width: 30px;
            height: 30px;
            border-radius: 999px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 0;
            font-size: 0.78rem;
        }

        .cust-search-wrap {
            position: relative;
        }

        .cust-search-input {
            height: 46px;
            border-radius: 999px;
            border: 1px solid var(--cust-border);
            background: #fff;
            padding-left: 2.85rem;
            padding-right: 2.6rem;
            font-size: 0.92rem;
            box-shadow: 0 2px 10px rgba(15, 23, 42, 0.06);
            transition: border-color 0.16s ease, box-shadow 0.16s ease;
        }

        .cust-search-input:focus {
            border-color: #2563eb;
            box-shadow: 0 0 0 4px rgba(37, 99, 235, 0.12);
        }

        .cust-search-icon {
            position: absolute;
            left: 1.1rem;
            top: 50%;
            transform: translateY(-50%);
            color: #475569;
            pointer-events: none;
            font-size: 0.95rem;
        }

        .cust-search-clear {
            position: absolute;
            right: 0.55rem;
            top: 50%;
            transform: translateY(-50%);
            width: 30px;
            height: 30px;
            border: 0;
            border-radius: 999px;
            background: #f1f5f9;
            color: #475569;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 0.8rem;
        }

        .cust-search-clear:hover {
            background: #e2e8f0;
            color: #0f172a;
        }

        .cust-promo-banner {
            border-radius: 18px;
            background: linear-gradient(125deg, #2563eb 0%, #1d4ed8 58%, #0f172a 100%);
            color: #fff;
            padding: 1rem 1.15rem;
            box-shadow: 0 10px 24px rgba(37, 99, 235, 0.2);
            position: relative;
            overflow: hidden;
        }

        .cust-promo-banner::after {
            content: '';
            position: absolute;
            width: 140px;
            height: 140px;
            right: -32px;
            top: -42px;
            border-radius: 999px;
            background: rgba(255, 255, 255, 0.1);
            pointer-events: none;
        }

        .cust-promo-icon {
            width: 48px;
            height: 48px;
            border-radius: 15px;
            background: rgba(255, 255, 255, 0.18);
            backdrop-filter: blur(6px);
            -webkit-backdrop-filter: blur(6px);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1.3rem;
            flex-shrink: 0;
        }

        .cust-chips-scroll {
            display: flex;
            gap: 0.5rem;
            overflow-x: auto;
            padding-bottom: 0.25rem;
            scrollbar-width: none;
            -webkit-overflow-scrolling: touch;
        }

        .cust-chips-scroll::-webkit-scrollbar {
            display: none;
        }

        .cust-chip {
            flex: 0 0 auto;
            border-radius: 999px;
            font-size: 0.8rem;
            font-weight: 600;
            padding: 0.42rem 0.95rem;
            border: 1px solid var(--cust-border-strong);
            background: #fff;
            color: #334155;
            transition: all 0.15s ease;
        }

        .cust-chip.active {
            background: #0f172a;
            border-color: #0f172a;
            color: #fff;
        }

        .cust-section-title {
            font-size: 1.05rem;
            font-weight: 800;
            letter-spacing: -0.02em;
            color: #0f172a;
            margin: 0;
        }

        .cust-carousel {
            display: flex;
            gap: 0.85rem;
            overflow-x: auto;
            padding: 0.2rem 0.1rem 0.6rem;
            scroll-snap-type: x mandatory;
            scrollbar-width: none;
            -webkit-overflow-scrolling: touch;
        }

        .cust-carousel::-webkit-scrollbar {
            display: none;
        }

        .cust-featured-card {
            appearance: none;
            flex: 0 0 185px;
            scroll-snap-align: start;
            background: #fff;
            border: 1px solid var(--cust-border);
            border-radius: 16px;
            overflow: hidden;
            text-align: left;
            padding: 0;
            cursor: pointer;
            box-shadow: 0 2px 8px rgba(15, 23, 42, 0.05);
            transition: transform 0.18s ease, box-shadow 0.18s ease, border-color 0.18s ease;
        }

        .cust-featured-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 22px rgba(15, 23, 42, 0.1);
            border-color: #93c5fd;
        }

        .cust-featured-media {
            position: relative;
            width: 100%;
            height: 118px;
            background: #e2e8f0;
            overflow: hidden;
        }

        .cust-featured-media img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
            transition: transform 0.3s ease;
        }

        .cust-featured-card:hover .cust-featured-media img {
            transform: scale(1.05);
        }

        .cust-merchant-row {
            appearance: none;
            width: 100%;
            display: flex;
            align-items: stretch;
            gap: 0.85rem;
            background: #fff;
            border: 1px solid var(--cust-border);
            border-radius: 16px;
            padding: 0.75rem;
            text-align: left;
            cursor: pointer;
            box-shadow: 0 1px 4px rgba(15, 23, 42, 0.04);
            transition: transform 0.15s ease, box-shadow 0.15s ease, border-color 0.15s ease;
        }

        .cust-merchant-row:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(15, 23, 42, 0.08);
            border-color: #93c5fd;
        }

        .cust-merchant-row:focus-visible,
        .cust-featured-card:focus-visible {
            outline: none;
            border-color: #2563eb;
            box-shadow: 0 0 0 3px rgba(37, 99, 235, 0.18);
        }

        .cust-merchant-thumb {
            position: relative;
            width: 96px;
            height: 96px;
            border-radius: 14px;
            overflow: hidden;
            background: #e2e8f0;
            flex-shrink: 0;
        }

        .cust-merchant-thumb img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
            transition: transform 0.3s ease;
        }

        .cust-merchant-row:hover .cust-merchant-thumb img {
            transform: scale(1.05);
        }

        .cust-status-pill {
            display: inline-flex;
            align-items: center;
            gap: 0.3rem;
            padding: 0.2rem 0.55rem;
            border-radius: 999px;
            background: rgba(255, 255, 255, 0.94);
            color: #047857;
            font-size: 0.68rem;
            font-weight: 700;
            box-shadow: 0 2px 6px rgba(15, 23, 42, 0.14);
        }

        .cust-status-dot {
            width: 6px;
            height: 6px;
            border-radius: 999px;
            background: #10b981;
        }

        .cust-empty-icon {
            width: 64px;
            height: 64px;
            border-radius: 20px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background: #eff6ff;
            color: #2563eb;
            font-size: 1.5rem;
            margin-bottom: 0.9rem;
        }

        .cust-outlet-header-card {
            background: #fff;
            border: 1px solid var(--cust-border);
            border-radius: 18px;
            padding: 1rem;
            box-shadow: 0 2px 10px rgba(15, 23, 42, 0.04);
        }

        .cust-outlet-header-thumb {
            width: 60px;
            height: 60px;
            border-radius: 16px;
            object-fit: cover;
            background: #eef2f6;
            flex-shrink: 0;
        }

        .cust-product-row {
            background: #fff;
            border: 1px solid var(--cust-border);
            border-radius: 16px;
            padding: 0.85rem;
            display: flex;
            align-items: stretch;
            justify-content: space-between;
            gap: 0.85rem;
            height: 100%;
            box-shadow: 0 1px 4px rgba(15, 23, 42, 0.04);
            transition: transform 0.15s ease, box-shadow 0.15s ease, border-color 0.15s ease;
        }

        .cust-product-row:hover {
            transform: translateY(-1px);
            box-shadow: 0 8px 20px rgba(15, 23, 42, 0.07);
            border-color: #bfdbfe;
        }

        .cust-product-right {
            width: 104px;
            flex-shrink: 0;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: space-between;
            gap: 0.45rem;
        }

        .cust-product-thumb-wrap {
            position: relative;
            width: 104px;
            height: 92px;
            border-radius: 14px;
            overflow: hidden;
            background: #e2e8f0;
        }

        .cust-product-thumb-wrap img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
        }

        .cust-product-qty {
            width: 100%;
            justify-content: space-between;
            gap: 0.25rem;
            padding: 0.18rem;
            background: #fff;
            border: 1px solid var(--cust-border-strong);
            box-shadow: 0 2px 6px rgba(15, 23, 42, 0.05);
        }

        .cust-product-qty .cust-qty-btn {
            width: 26px;
            height: 26px;
            font-size: 0.7rem;
        }

        .cust-filter-select {
            height: 36px;
            border-radius: 999px;
            font-size: 0.8rem;
            font-weight: 600;
            color: #334155;
            border-color: var(--cust-border-strong);
            background-color: #fff;
            padding-left: 0.9rem;
            padding-right: 2rem;
        }

        .cust-floating-cart {
            position: sticky;
            bottom: 16px;
            z-index: 25;
            background: linear-gradient(135deg, #2563eb 0%, #1d4ed8 100%);
            color: #fff;
            border-radius: 16px;
            padding: 0.85rem 1rem;
            text-decoration: none;
            box-shadow: 0 12px 28px rgba(37, 99, 235, 0.32);
            transition: transform 0.15s ease, box-shadow 0.15s ease;
        }

        .cust-floating-cart:hover {
            color: #fff;
            transform: translateY(-2px);
            box-shadow: 0 14px 32px rgba(37, 99, 235, 0.38);
        }

        @media (min-width: 768px) {
            .cust-merchant-thumb {
                width: 108px;
                height: 108px;
            }
        }

        @media (max-width: 767.98px) {
            .cust-shell {
                padding-bottom: calc(5.5rem + env(safe-area-inset-bottom, 0px));
            }

            .cust-floating-cart {
                bottom: calc(4.9rem + env(safe-area-inset-bottom, 0px));
            }
        }
    </style>
@endpush

@section('content')
    @php
        $bottomNavCartCount = collect(session('customer_cart', []))->sum(function ($tenantCart) {
            return collect($tenantCart['items'] ?? [])->sum(fn ($item) => (int) ($item['quantity'] ?? 0));
        });
    @endphp

    <div class="cust-shell">
        <div class="cust-navbar-wrap">
            @include('partials.customer.navbar')
        </div>

        <main class="container px-3 px-md-4 pt-4">
            @yield('customer-content')
        </main>

        {{-- Fixed Mobile Bottom Navigation (outside backdrop-filter container) --}}
        <nav class="cust-bottom-nav d-md-none" aria-label="{{ __('Navigasi utama pelanggan') }}">
            <div class="container-fluid px-1">
                <div class="row g-1 text-center">
                    <div class="col-3">
                        <a href="{{ route('customer.tenants') }}" class="cust-bottom-nav-item {{ request()->routeIs('customer.index', 'customer.tenants', 'customer.products') ? 'active' : '' }}">
                            <i class="fa-solid fa-house"></i>
                            <span>{{ __('Pesan') }}</span>
                        </a>
                    </div>
                    <div class="col-3">
                        <a href="{{ route('customer.cart') }}" class="cust-bottom-nav-item {{ request()->routeIs('customer.cart', 'customer.checkout') ? 'active' : '' }}">
                            <i class="fa-solid fa-basket-shopping"></i>
                            <span class="cust-bottom-nav-badge" data-navbar-cart-count>{{ $bottomNavCartCount }}</span>
                            <span>{{ __('Keranjang') }}</span>
                        </a>
                    </div>
                    <div class="col-3">
                        <a href="{{ route('customer.history') }}" class="cust-bottom-nav-item {{ request()->routeIs('customer.history', 'customer.history.search') ? 'active' : '' }}">
                            <i class="fa-solid fa-clock-rotate-left"></i>
                            <span>{{ __('History') }}</span>
                        </a>
                    </div>
                    <div class="col-3">
                        <a href="{{ route('customer.status') }}" class="cust-bottom-nav-item {{ request()->routeIs('customer.status') ? 'active' : '' }}">
                            <i class="fa-solid fa-location-crosshairs"></i>
                            <span>{{ __('Lacak') }}</span>
                        </a>
                    </div>
                </div>
            </div>
        </nav>
    </div>
@endsection
