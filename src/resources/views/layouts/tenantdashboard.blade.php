@extends('layouts.app')

@push('styles')
    <style>
        :root {
            --ops-bg: #f6f8fb;
            --ops-surface: #ffffff;
            --ops-border: #e6ebf2;
            --ops-border-strong: #d5dce6;
            --ops-text: #0f172a;
            --ops-text-muted: #64748b;
            --ops-sidebar-width: 260px;
            --ops-topbar-height: 62px;
            --ops-shadow-sm: 0 1px 2px rgba(15, 23, 42, 0.04), 0 4px 12px rgba(15, 23, 42, 0.03);
            --ops-shadow-md: 0 4px 6px rgba(15, 23, 42, 0.04), 0 12px 24px rgba(15, 23, 42, 0.06);
        }

        .ops-shell {
            min-height: 100vh;
            background: var(--ops-bg);
            color: var(--ops-text);
            padding-bottom: 3.5rem;
            font-family: 'Instrument Sans', 'Inter', system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif;
        }

        /* Sidebar Shell (Kepala Tenant) */
        .ops-sidebar-layout {
            display: flex;
            min-height: 100vh;
            background: var(--ops-bg);
            color: var(--ops-text);
            font-family: 'Instrument Sans', 'Inter', system-ui, -apple-system, 'Segoe UI', Roboto, sans-serif;
        }

        .ops-sidebar {
            width: var(--ops-sidebar-width);
            flex-shrink: 0;
            background: var(--ops-surface);
            border-right: 1px solid var(--ops-border);
            position: sticky;
            top: 0;
            height: 100vh;
            z-index: 1020;
        }

        .ops-sidebar-group-label {
            font-size: 0.68rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            color: #94a3b8;
            padding: 0 0.75rem;
            margin-bottom: 0.35rem;
        }

        .ops-sidebar-link {
            display: flex;
            align-items: center;
            gap: 0.7rem;
            padding: 0.55rem 0.75rem;
            border-radius: 10px;
            color: #475569;
            text-decoration: none;
            font-size: 0.875rem;
            font-weight: 500;
            margin-bottom: 0.15rem;
            transition: all 0.15s ease;
        }

        .ops-sidebar-link i {
            width: 18px;
            text-align: center;
            color: #64748b;
            font-size: 0.9rem;
        }

        .ops-sidebar-link:hover {
            background: #f1f5f9;
            color: var(--ops-text);
        }

        .ops-sidebar-link:hover i {
            color: var(--ops-text);
        }

        .ops-sidebar-link.active {
            background: #eff6ff;
            color: #1d4ed8;
            font-weight: 600;
        }

        .ops-sidebar-link.active i {
            color: #2563eb;
        }

        .ops-sidebar-link.active--green {
            background: #ecfdf5;
            color: #047857;
            font-weight: 600;
        }

        .ops-sidebar-link.active--green i {
            color: #059669;
        }

        .ops-sidebar-link.active--amber {
            background: #fffbeb;
            color: #b45309;
            font-weight: 600;
        }

        .ops-sidebar-link.active--amber i {
            color: #d97706;
        }

        .ops-main-area {
            flex: 1;
            min-width: 0;
            display: flex;
            flex-direction: column;
            min-height: 100vh;
        }

        .ops-topbar {
            height: var(--ops-topbar-height);
            position: sticky;
            top: 0;
            z-index: 1015;
            background: rgba(255, 255, 255, 0.92);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            border-bottom: 1px solid var(--ops-border);
        }

        .ops-lang-pill {
            display: inline-flex;
            align-items: center;
            background: #f1f5f9;
            border: 1px solid var(--ops-border);
            border-radius: 999px;
            padding: 2px;
        }

        .ops-lang-btn {
            font-size: 0.72rem;
            font-weight: 600;
            color: #64748b;
            text-decoration: none;
            padding: 0.22rem 0.6rem;
            border-radius: 999px;
            transition: all 0.15s ease;
        }

        .ops-lang-btn:hover {
            color: var(--ops-text);
        }

        .ops-lang-btn.active {
            background: #ffffff;
            color: #15803d;
            box-shadow: 0 1px 2px rgba(15, 23, 42, 0.08);
        }

        /* Legacy top navbar (Outlet Manager & Employee) */
        .ops-navbar-wrap {
            position: sticky;
            top: 0;
            z-index: 1030;
            background: rgba(255, 255, 255, 0.92);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            border-bottom: 1px solid var(--ops-border);
        }

        .ops-brand-icon {
            width: 38px;
            height: 38px;
            border-radius: 10px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background: linear-gradient(135deg, #16a34a, #15803d);
            color: #fff;
            font-size: 0.95rem;
            box-shadow: 0 2px 8px rgba(22, 163, 74, 0.28);
        }

        .ops-nav .nav-link {
            color: #475569;
            font-weight: 500;
            font-size: 0.875rem;
            border-radius: 10px;
            padding: 0.45rem 0.85rem;
            display: inline-flex;
            align-items: center;
            gap: 0.45rem;
            transition: all 0.15s ease;
        }

        .ops-nav .nav-link:hover {
            background: #f1f5f9;
            color: var(--ops-text);
        }

        .ops-nav .nav-link.active {
            background: #ecfdf5;
            color: #15803d;
            font-weight: 600;
        }

        .ops-profile-btn {
            border: 1px solid var(--ops-border);
            background: #fff;
            border-radius: 999px;
            padding: 0.22rem 0.65rem 0.22rem 0.85rem;
            display: inline-flex;
            align-items: center;
            gap: 0.55rem;
            transition: all 0.15s ease;
        }

        .ops-profile-btn:hover {
            border-color: var(--ops-border-strong);
            background: #f8fafc;
        }

        .ops-avatar {
            width: 32px;
            height: 32px;
            border-radius: 999px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            font-size: 0.8rem;
            color: #fff;
            background: linear-gradient(135deg, #2563eb, #1d4ed8);
        }

        /* Default page header (for subpages like Products / Sales) */
        .ops-page-header {
            background: var(--ops-surface);
            border: 1px solid var(--ops-border);
            border-radius: 16px;
            padding: 1.15rem 1.4rem;
            box-shadow: var(--ops-shadow-sm);
        }

        .ops-page-icon {
            width: 44px;
            height: 44px;
            border-radius: 12px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background: #eff6ff;
            color: #2563eb;
            font-size: 1.1rem;
            flex-shrink: 0;
        }

        /* Unified Hero Card */
        .ops-hero {
            background: var(--ops-surface);
            border: 1px solid var(--ops-border);
            border-radius: 18px;
            padding: 1.5rem 1.75rem;
            box-shadow: var(--ops-shadow-sm);
            position: relative;
            overflow: hidden;
        }

        .ops-hero::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: var(--ops-hero-accent, #2563eb);
        }

        .ops-hero--tenant {
            --ops-hero-accent: linear-gradient(90deg, #2563eb, #3b82f6);
            background: linear-gradient(135deg, #ffffff 0%, #f8fbff 100%);
        }

        .ops-hero--manager {
            --ops-hero-accent: linear-gradient(90deg, #059669, #10b981);
            background: linear-gradient(135deg, #ffffff 0%, #f4fcf8 100%);
        }

        .ops-hero--canteen {
            --ops-hero-accent: linear-gradient(90deg, #0d9488, #14b8a6);
            background: linear-gradient(135deg, #ffffff 0%, #f0fdfa 100%);
        }

        .ops-hero--employee {
            --ops-hero-accent: linear-gradient(90deg, #d97706, #f59e0b);
            background: linear-gradient(135deg, #ffffff 0%, #fffbf2 100%);
        }

        .ops-hero-metric {
            background: #f8fafc;
            border: 1px solid var(--ops-border);
            border-radius: 14px;
            padding: 0.9rem 1.25rem;
            min-width: 210px;
        }

        /* KPI Cards */
        .ops-kpi-card {
            background: var(--ops-surface);
            border: 1px solid var(--ops-border);
            border-radius: 16px;
            padding: 1.15rem 1.25rem;
            box-shadow: var(--ops-shadow-sm);
            transition: transform 0.16s ease, box-shadow 0.16s ease, border-color 0.16s ease;
            height: 100%;
        }

        .ops-kpi-card:hover {
            transform: translateY(-2px);
            box-shadow: var(--ops-shadow-md);
            border-color: var(--ops-border-strong);
        }

        .ops-kpi-icon {
            width: 42px;
            height: 42px;
            border-radius: 12px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1.05rem;
            flex-shrink: 0;
        }

        .ops-kpi-label {
            font-size: 0.8rem;
            font-weight: 500;
            color: var(--ops-text-muted);
            margin-bottom: 0.25rem;
        }

        .ops-kpi-value {
            font-size: 1.6rem;
            font-weight: 700;
            line-height: 1.15;
            letter-spacing: -0.02em;
            font-variant-numeric: tabular-nums;
            color: var(--ops-text);
        }

        .ops-kpi-meta {
            font-size: 0.72rem;
            color: var(--ops-text-muted);
            margin-top: 0.25rem;
        }

        /* Legacy compatibility alias */
        .ops-stat-card {
            background: var(--ops-surface);
            border: 1px solid var(--ops-border);
            border-radius: 16px;
            overflow: hidden;
            box-shadow: var(--ops-shadow-sm);
        }

        .ops-stat-icon {
            width: 42px;
            height: 42px;
            border-radius: 12px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1.05rem;
            flex-shrink: 0;
        }

        /* Section Cards */
        .ops-section-card {
            background: var(--ops-surface);
            border: 1px solid var(--ops-border);
            border-radius: 16px;
            box-shadow: var(--ops-shadow-sm);
        }

        .ops-section-title {
            font-size: 1rem;
            font-weight: 700;
            color: var(--ops-text);
            margin: 0;
        }

        .ops-section-subtitle {
            font-size: 0.8rem;
            color: var(--ops-text-muted);
            margin: 0.15rem 0 0;
        }

        /* Pipeline Step Cards */
        .ops-pipeline-step {
            border: 1px solid var(--ops-border);
            border-radius: 14px;
            padding: 1rem 0.75rem;
            background: #fafbfd;
            transition: all 0.15s ease;
        }

        .ops-pipeline-step:hover {
            background: #fff;
            border-color: var(--ops-border-strong);
        }

        .ops-pipeline-dot {
            width: 10px;
            height: 10px;
            border-radius: 999px;
            display: inline-block;
            margin-right: 0.35rem;
        }

        /* List Items */
        .ops-list-item {
            border: 1px solid var(--ops-border);
            border-radius: 12px;
            padding: 0.85rem 1rem;
            background: #fff;
            transition: border-color 0.15s ease, background-color 0.15s ease;
        }

        .ops-list-item:hover {
            border-color: var(--ops-border-strong);
            background: #fafbfd;
        }

        /* Filter pills */
        .ops-filter-bar .btn {
            border-radius: 999px;
            font-weight: 600;
            font-size: 0.8rem;
            padding: 0.4rem 0.95rem;
            border-width: 1px;
        }

        /* Empty state */
        .ops-empty-state {
            background: #f8fafc;
            border: 1px dashed #cbd5e1;
            border-radius: 14px;
            padding: 2.5rem 1.25rem;
            text-align: center;
        }

        /* Order Queue Cards */
        .ops-order-card {
            background: var(--ops-surface);
            border: 1px solid var(--ops-border);
            border-top-width: 4px;
            border-radius: 16px;
            box-shadow: var(--ops-shadow-sm);
            transition: transform 0.16s ease, box-shadow 0.16s ease, border-color 0.16s ease;
            overflow: hidden;
        }

        .ops-order-card:hover {
            transform: translateY(-2px);
            box-shadow: var(--ops-shadow-md);
        }

        .ops-order-card--pending { border-top-color: #f59e0b; }
        .ops-order-card--preparing { border-top-color: #ef4444; }
        .ops-order-card--ready { border-top-color: #06b6d4; }
        .ops-order-card--completed { border-top-color: #22c55e; }

        .ops-pickup-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            background: #ecfdf5;
            color: #047857;
            border: 1px solid #a7f3d0;
            border-radius: 10px;
            padding: 0.3rem 0.65rem;
            font-size: 1.05rem;
            font-weight: 800;
            letter-spacing: 0.04em;
            font-variant-numeric: tabular-nums;
        }

        .ops-order-items {
            background: #f8fafc;
            border: 1px solid #eef2f6;
            border-radius: 12px;
            padding: 0.65rem 0.8rem;
        }

        /* Tables */
        .ops-shell .table thead th,
        .ops-sidebar-layout .table thead th {
            font-size: 0.72rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.04em;
            color: var(--ops-text-muted);
            background: #f8fafc;
            border-bottom: 1px solid var(--ops-border);
            padding: 0.75rem 0.85rem;
        }

        .ops-shell .table thead th:first-child,
        .ops-sidebar-layout .table thead th:first-child {
            border-top-left-radius: 10px;
        }

        .ops-shell .table thead th:last-child,
        .ops-sidebar-layout .table thead th:last-child {
            border-top-right-radius: 10px;
        }

        .ops-shell .table tbody td,
        .ops-sidebar-layout .table tbody td {
            padding: 0.85rem;
            border-bottom-color: #f1f5f9;
        }

        .ops-shell .table tbody tr:last-child td,
        .ops-sidebar-layout .table tbody tr:last-child td {
            border-bottom: none;
        }

        /* Clickable quick actions */
        .ops-quick-link {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0.75rem 0.9rem;
            border: 1px solid var(--ops-border);
            border-radius: 12px;
            color: var(--ops-text);
            text-decoration: none;
            font-weight: 500;
            font-size: 0.875rem;
            background: #fff;
            transition: all 0.15s ease;
        }

        .ops-quick-link:hover {
            border-color: var(--ops-border-strong);
            background: #f8fafc;
            color: var(--ops-text);
            transform: translateX(2px);
        }

        /* Progress bar */
        .ops-progress {
            height: 6px;
            background: #eef2f6;
            border-radius: 999px;
            overflow: hidden;
        }

        .ops-progress > span {
            display: block;
            height: 100%;
            border-radius: 999px;
            background: #2563eb;
        }

        @media (max-width: 767.98px) {
            .ops-hero {
                padding: 1.2rem;
            }

            .ops-hero-metric {
                min-width: 0;
                width: 100%;
            }
        }
    </style>
@endpush

@section('content')
    @php
        $kantinOrdersI18n = [
            'locale' => app()->getLocale() === 'en' ? 'en-US' : 'id-ID',
            'csrfMissing' => __('Token keamanan tidak ditemukan. Silakan muat ulang halaman.'),
            'updateFailed' => __('Gagal memperbarui status pesanan.'),
            'loading' => __('Memuat pesanan...'),
            'fetchFailed' => __('Gagal mengambil data pesanan.'),
            'loadError' => __('Gagal memuat pesanan. Silakan coba kembali.'),
            'empty' => __('Belum ada pesanan masuk'),
            'orderedAt' => __('Dipesan:'),
            'serviceLabel' => __('Layanan:'),
            'pickupSchedule' => __('Jadwal Pengambilan:'),
            'productList' => __('Daftar Produk'),
            'subtotal' => __('Subtotal'),
            'customerNotes' => __('Catatan Pelanggan'),
            'tenantNotes' => __('Catatan untuk Tenant'),
            'serviceTypes' => [
                'dine_in' => __('Makan di Tempat'),
                'take_away' => __('Bawa Pulang'),
                'after_activity' => __('Setelah Kegiatan'),
            ],
            'status' => [
                'pending' => [
                    'label' => __('Menunggu Konfirmasi'),
                    'button' => __('Terima Pesanan'),
                ],
                'preparing' => [
                    'label' => __('Sedang Diproses'),
                    'button' => __('Siap Diambil'),
                ],
                'ready' => [
                    'label' => __('Siap Diambil'),
                    'button' => __('Selesaikan Pesanan'),
                ],
                'completed' => [
                    'label' => __('Selesai'),
                    'button' => null,
                ],
            ],
        ];
    @endphp
    <script>
        window.KantinOrdersI18n = @json($kantinOrdersI18n);
    </script>

    @if (auth()->user()?->isOperationalUser())
        <div class="ops-sidebar-layout">
            {{-- Desktop Sidebar --}}
            <aside class="ops-sidebar d-none d-lg-block">
                @include('partials.tenant_dashboard.sidebar')
            </aside>

            {{-- Mobile Offcanvas Sidebar --}}
            <div class="offcanvas offcanvas-start d-lg-none" tabindex="-1" id="tenantSidebarOffcanvas" aria-label="{{ __('Menu Navigasi') }}" style="width: 260px;">
                <div class="offcanvas-body p-0">
                    @include('partials.tenant_dashboard.sidebar')
                </div>
            </div>

            {{-- Main Content Area --}}
            <div class="ops-main-area">
                @include('partials.tenant_dashboard.topbar')

                <main class="container-fluid px-3 px-md-4 py-4 flex-grow-1" style="max-width: 1400px;">
                    @if (! View::hasSection('hide-default-header'))
                        <div class="ops-page-header d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
                            <div class="d-flex align-items-center gap-3">
                                <span class="ops-page-icon">
                                    <i class="fa-solid fa-store"></i>
                                </span>
                                <div>
                                    <h4 class="m-0 fw-bold text-dark">@yield('page-title')</h4>
                                    <span class="text-muted small">@yield('page-description')</span>
                                </div>
                            </div>
                            <div class="d-flex flex-wrap gap-2">
                                @yield('buttonlist_dashboard')
                                @yield('buttonlist_products')
                                @yield('buttonlist_sales')
                            </div>
                        </div>
                    @endif

                    @yield('tenant-dashboard-content')
                </main>
            </div>
        </div>
    @else
        <div class="ops-shell">
            <div class="ops-navbar-wrap">
                @include('partials.tenant_dashboard.navbar')
            </div>

            <main class="container-xl px-3 px-md-4 pt-4">
                @if (! View::hasSection('hide-default-header'))
                    <div class="ops-page-header d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
                        <div class="d-flex align-items-center gap-3">
                            <span class="ops-page-icon">
                                <i class="fa-solid fa-store"></i>
                            </span>
                            <div>
                                <h4 class="m-0 fw-bold text-dark">@yield('page-title')</h4>
                                <span class="text-muted small">@yield('page-description')</span>
                            </div>
                        </div>
                        <div class="d-flex flex-wrap gap-2">
                            @yield('buttonlist_dashboard')
                            @yield('buttonlist_products')
                            @yield('buttonlist_sales')
                        </div>
                    </div>
                @endif

                @yield('tenant-dashboard-content')
            </main>
        </div>
    @endif
@endsection
