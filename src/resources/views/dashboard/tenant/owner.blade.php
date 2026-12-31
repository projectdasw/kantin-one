@extends('layouts.tenantdashboard')
@section('title', __('Dashboard Kepala Tenant'))
@section('hide-default-header', true)

@section('tenant-dashboard-content')
    @php
        $maxOutletRevenue = max((float) $outletSummaries->max('revenue_today'), 1);
        $maxTrendRevenue = max((float) $trendPoints->max('revenue'), 1);
        $isWideTrend = $trendPoints->count() > 10;

        $trendModeTitle = match ($trendMode) {
            'monthly' => __('Tren Saldo Penjualan Per Bulan (:year)', ['year' => $trendYear]),
            'yearly' => __('Tren Saldo Penjualan Per Tahun (5 Tahun Terakhir)'),
            default => __('Tren Pendapatan & Saldo Penjualan Harian'),
        };

        $trendPeriodTotalLabel = match ($trendMode) {
            'monthly' => __('Total Tahun :year', ['year' => $trendYear]),
            'yearly' => __('Total 5 Tahun'),
            default => __('Total Rentang Terpilih'),
        };

        $preset7Start = now()->subDays(6)->toDateString();
        $preset30Start = now()->subDays(29)->toDateString();
        $presetMonthStart = now()->startOfMonth()->toDateString();
        $presetToday = now()->toDateString();
    @endphp

    {{-- Unified Clean Header --}}
    <section class="ops-hero ops-hero--tenant mb-4">
        <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3">
            <div>
                <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                    <span class="badge bg-primary-subtle text-primary rounded-pill px-3 py-1 fw-semibold">
                        <i class="fa-solid fa-building me-1"></i>
                        {{ __('Kepala Tenant') }}
                    </span>
                    <span class="text-muted small">
                        <i class="fa-regular fa-calendar me-1"></i>
                        {{ \Illuminate\Support\Carbon::parse($today)->translatedFormat('l, d F Y') }}
                    </span>
                </div>
                <h3 class="fw-bold mb-1 text-dark">{{ $tenant?->name ?? __('Tenant') }}</h3>
                <p class="mb-0 text-muted small">
                    {{ __('Halo, :name — pantau pendapatan, performa setiap outlet, aktivitas pegawai, dan ketersediaan menu Anda.', ['name' => auth()->user()?->name]) }}
                </p>
                <div class="d-flex flex-wrap gap-2 mt-3">
                    <a href="{{ route('tenant.products') }}" class="btn btn-sm btn-outline-primary rounded-3 px-3 fw-semibold">
                        <i class="fa-solid fa-cubes-stacked me-1"></i>
                        {{ __('Kelola Produk') }}
                    </a>
                    <a href="{{ route('tenant.sales') }}" class="btn btn-sm btn-primary rounded-3 px-3 fw-semibold">
                        <i class="fa-solid fa-chart-line me-1"></i>
                        {{ __('Laporan Penjualan') }}
                    </a>
                </div>
            </div>

            <div class="ops-hero-metric text-lg-end">
                <div class="small text-muted fw-medium mb-1">{{ __('Total Pendapatan Hari Ini') }}</div>
                <div class="fs-3 fw-bold text-primary" style="font-variant-numeric: tabular-nums;">
                    Rp {{ number_format($totalRevenueToday, 0, ',', '.') }}
                </div>
                <div class="d-flex align-items-center justify-content-lg-end gap-2 mt-1" style="font-size: 11px;">
                    @if ($revenueDeltaPercent !== null)
                        <span class="badge {{ $revenueDeltaPercent >= 0 ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger' }} rounded-pill">
                            <i class="fa-solid {{ $revenueDeltaPercent >= 0 ? 'fa-arrow-trend-up' : 'fa-arrow-trend-down' }} me-1"></i>
                            {{ $revenueDeltaPercent >= 0 ? '+' : '' }}{{ $revenueDeltaPercent }}%
                        </span>
                        <span class="text-muted">{{ __('vs kemarin') }}</span>
                    @elseif ($revenueYesterday > 0)
                        <span class="text-muted">{{ __('Kemarin: Rp :amount', ['amount' => number_format($revenueYesterday, 0, ',', '.')]) }}</span>
                    @else
                        <span class="text-muted">{{ __(':completed transaksi selesai dari :count outlet', ['completed' => $completedOrdersToday, 'count' => $outletCount]) }}</span>
                    @endif
                </div>
            </div>
        </div>
    </section>

    {{-- KPI Row --}}
    <div class="row row-cols-2 row-cols-lg-4 g-3 mb-4">
        <div class="col">
            <div class="ops-kpi-card d-flex align-items-start gap-3">
                <span class="ops-kpi-icon bg-primary-subtle text-primary">
                    <i class="fa-solid fa-store"></i>
                </span>
                <div>
                    <div class="ops-kpi-label">{{ __('Outlet Dimiliki') }}</div>
                    <div class="ops-kpi-value">{{ $outletCount }}</div>
                    <div class="ops-kpi-meta">{{ __(':active aktif beroperasi', ['active' => $activeOutletCount]) }}</div>
                </div>
            </div>
        </div>

        <div class="col">
            <div class="ops-kpi-card d-flex align-items-start gap-3">
                <span class="ops-kpi-icon bg-warning-subtle text-warning-emphasis">
                    <i class="fa-solid fa-clock"></i>
                </span>
                <div>
                    <div class="ops-kpi-label">{{ __('Pesanan Aktif') }}</div>
                    <div class="ops-kpi-value">{{ $activeOrdersToday }}</div>
                    <div class="ops-kpi-meta">{{ __('Sedang berjalan hari ini') }}</div>
                </div>
            </div>
        </div>

        <div class="col">
            <div class="ops-kpi-card d-flex align-items-start gap-3">
                <span class="ops-kpi-icon bg-success-subtle text-success">
                    <i class="fa-solid fa-circle-check"></i>
                </span>
                <div>
                    <div class="ops-kpi-label">{{ __('Pesanan Selesai') }}</div>
                    <div class="ops-kpi-value">{{ $completedOrdersToday }}</div>
                    <div class="ops-kpi-meta">{{ __('Transaksi lunas hari ini') }}</div>
                </div>
            </div>
        </div>

        <div class="col">
            <div class="ops-kpi-card d-flex align-items-start gap-3">
                <span class="ops-kpi-icon bg-info-subtle text-info-emphasis">
                    <i class="fa-solid fa-bowl-food"></i>
                </span>
                <div>
                    <div class="ops-kpi-label">{{ __('Produk Tersedia') }}</div>
                    <div class="ops-kpi-value">{{ $availableProducts }}<span class="fs-6 text-muted fw-normal">/{{ $totalProducts }}</span></div>
                    <div class="ops-kpi-meta">
                        @if ($totalProducts - $availableProducts > 0)
                            <span class="text-danger">{{ __(':count nonaktif', ['count' => $totalProducts - $availableProducts]) }}</span>
                        @else
                            {{ __('Seluruh outlet tersedia') }}
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        {{-- Left Column: Revenue Trend & Sales Balance + Outlet Table --}}
        <div class="col-lg-8">
            {{-- Tren Pendapatan & Total Saldo Penjualan (Per Hari / Bulan / Tahun + Filter Kalender) --}}
            <section class="ops-section-card p-3 p-md-4 mb-4">
                <div class="d-flex flex-column flex-xl-row justify-content-between align-items-xl-center gap-3 mb-3">
                    <div>
                        <h5 class="ops-section-title">{{ $trendModeTitle }}</h5>
                        <p class="ops-section-subtitle mb-0">{{ __('Total saldo penjualan selesai & lunas gabungan seluruh outlet Anda.') }}</p>
                    </div>

                    {{-- Period Tabs: Per Hari | Per Bulan | Per Tahun --}}
                    <ul class="nav nav-pills gap-1 flex-shrink-0">
                        <li class="nav-item">
                            <a
                                href="{{ route('dashboard.tenant', ['trend_mode' => 'daily', 'trend_start' => $trendStart, 'trend_end' => $trendEnd]) }}"
                                class="btn btn-sm rounded-pill px-3 fw-semibold {{ $trendMode === 'daily' ? 'btn-primary' : 'btn-light border text-muted' }}"
                            >
                                {{ __('Per Hari') }}
                            </a>
                        </li>
                        <li class="nav-item">
                            <a
                                href="{{ route('dashboard.tenant', ['trend_mode' => 'monthly', 'trend_year' => $trendYear]) }}"
                                class="btn btn-sm rounded-pill px-3 fw-semibold {{ $trendMode === 'monthly' ? 'btn-primary' : 'btn-light border text-muted' }}"
                            >
                                {{ __('Per Bulan') }}
                            </a>
                        </li>
                        <li class="nav-item">
                            <a
                                href="{{ route('dashboard.tenant', ['trend_mode' => 'yearly']) }}"
                                class="btn btn-sm rounded-pill px-3 fw-semibold {{ $trendMode === 'yearly' ? 'btn-primary' : 'btn-light border text-muted' }}"
                            >
                                {{ __('Per Tahun') }}
                            </a>
                        </li>
                    </ul>
                </div>

                {{-- Ringkasan Total Saldo Penjualan (Hari Ini / Bulan Ini / Tahun Ini) --}}
                <div class="row g-2 mb-3">
                    <div class="col-12 col-sm-4">
                        <div class="p-3 rounded-3 border h-100 {{ $trendMode === 'daily' ? 'bg-primary-subtle bg-opacity-50 border-primary-subtle' : 'bg-light' }}">
                            <div class="text-muted" style="font-size: 11px;">
                                <i class="fa-solid fa-calendar-day me-1 text-primary"></i>{{ __('Saldo Hari Ini') }}
                            </div>
                            <div class="fw-bold text-dark mt-1" style="font-variant-numeric: tabular-nums;">
                                Rp {{ number_format($salesBalanceToday, 0, ',', '.') }}
                            </div>
                        </div>
                    </div>
                    <div class="col-12 col-sm-4">
                        <div class="p-3 rounded-3 border h-100 {{ $trendMode === 'monthly' ? 'bg-primary-subtle bg-opacity-50 border-primary-subtle' : 'bg-light' }}">
                            <div class="text-muted" style="font-size: 11px;">
                                <i class="fa-solid fa-calendar-days me-1 text-primary"></i>{{ __('Saldo Bulan Ini') }}
                            </div>
                            <div class="fw-bold text-dark mt-1" style="font-variant-numeric: tabular-nums;">
                                Rp {{ number_format($salesBalanceMonth, 0, ',', '.') }}
                            </div>
                        </div>
                    </div>
                    <div class="col-12 col-sm-4">
                        <div class="p-3 rounded-3 border h-100 {{ $trendMode === 'yearly' ? 'bg-primary-subtle bg-opacity-50 border-primary-subtle' : 'bg-light' }}">
                            <div class="text-muted" style="font-size: 11px;">
                                <i class="fa-solid fa-calendar me-1 text-primary"></i>{{ __('Saldo Tahun Ini') }}
                            </div>
                            <div class="fw-bold text-dark mt-1" style="font-variant-numeric: tabular-nums;">
                                Rp {{ number_format($salesBalanceYear, 0, ',', '.') }}
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Filter Kalender --}}
                <div class="bg-light border rounded-3 p-2 p-md-3 mb-3">
                    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2">
                        @if ($trendMode === 'daily')
                            <form method="GET" action="{{ route('dashboard.tenant') }}" class="d-flex flex-wrap align-items-center gap-2">
                                <input type="hidden" name="trend_mode" value="daily">
                                <div class="d-flex align-items-center gap-1">
                                    <label for="trend_start" class="small text-muted mb-0">{{ __('Dari') }}</label>
                                    <input
                                        type="date"
                                        id="trend_start"
                                        name="trend_start"
                                        value="{{ $trendStart }}"
                                        max="{{ $presetToday }}"
                                        class="form-control form-control-sm rounded-3"
                                        style="width: auto;"
                                    >
                                </div>
                                <div class="d-flex align-items-center gap-1">
                                    <label for="trend_end" class="small text-muted mb-0">{{ __('Sampai') }}</label>
                                    <input
                                        type="date"
                                        id="trend_end"
                                        name="trend_end"
                                        value="{{ $trendEnd }}"
                                        max="{{ $presetToday }}"
                                        class="form-control form-control-sm rounded-3"
                                        style="width: auto;"
                                    >
                                </div>
                                <button type="submit" class="btn btn-sm btn-primary rounded-3 px-3 fw-semibold">
                                    <i class="fa-solid fa-filter me-1"></i>{{ __('Terapkan') }}
                                </button>
                                <div class="d-flex flex-wrap gap-1">
                                    <a href="{{ route('dashboard.tenant', ['trend_mode' => 'daily', 'trend_start' => $preset7Start, 'trend_end' => $presetToday]) }}" class="btn btn-sm btn-outline-secondary rounded-pill px-2 py-0" style="font-size: 11px;">
                                        {{ __('7 Hari') }}
                                    </a>
                                    <a href="{{ route('dashboard.tenant', ['trend_mode' => 'daily', 'trend_start' => $preset30Start, 'trend_end' => $presetToday]) }}" class="btn btn-sm btn-outline-secondary rounded-pill px-2 py-0" style="font-size: 11px;">
                                        {{ __('30 Hari') }}
                                    </a>
                                    <a href="{{ route('dashboard.tenant', ['trend_mode' => 'daily', 'trend_start' => $presetMonthStart, 'trend_end' => $presetToday]) }}" class="btn btn-sm btn-outline-secondary rounded-pill px-2 py-0" style="font-size: 11px;">
                                        {{ __('Bulan Ini') }}
                                    </a>
                                </div>
                            </form>
                        @elseif ($trendMode === 'monthly')
                            <form method="GET" action="{{ route('dashboard.tenant') }}" class="d-flex align-items-center gap-2">
                                <input type="hidden" name="trend_mode" value="monthly">
                                <label for="trend_year" class="small text-muted mb-0">
                                    <i class="fa-regular fa-calendar me-1"></i>{{ __('Pilih Tahun') }}
                                </label>
                                <select id="trend_year" name="trend_year" class="form-select form-select-sm rounded-3" style="width: auto;" onchange="this.form.submit()">
                                    @foreach ($availableYears as $yearOption)
                                        <option value="{{ $yearOption }}" @selected($trendYear === $yearOption)>{{ $yearOption }}</option>
                                    @endforeach
                                </select>
                            </form>
                        @else
                            <div class="small text-muted">
                                <i class="fa-regular fa-calendar-check me-1 text-primary"></i>
                                {{ __('Menampilkan akumulasi saldo penjualan 5 tahun terakhir.') }}
                            </div>
                        @endif

                        <div class="text-md-end flex-shrink-0">
                            <span class="text-muted d-block" style="font-size: 11px;">
                                {{ $trendPeriodTotalLabel }} · {{ $trendTotalOrders }} {{ __('transaksi') }}
                            </span>
                            <strong class="text-primary" style="font-variant-numeric: tabular-nums;">
                                Rp {{ number_format($trendTotalRevenue, 0, ',', '.') }}
                            </strong>
                        </div>
                    </div>

                    @if ($trendRangeClamped)
                        <div class="text-warning-emphasis mt-2" style="font-size: 11px;">
                            <i class="fa-solid fa-circle-info me-1"></i>
                            {{ __('Rentang harian dibatasi maksimal 31 hari terakhir agar grafik tetap mudah dibaca.') }}
                        </div>
                    @endif
                </div>

                {{-- Bar Chart --}}
                <div class="{{ $isWideTrend ? 'overflow-x-auto pb-2' : '' }}">
                    <div
                        class="d-flex align-items-end text-center pt-2 gap-2"
                        style="min-height: 158px; {{ $isWideTrend ? 'min-width: ' . ($trendPoints->count() * 44) . 'px;' : '' }}"
                    >
                        @foreach ($trendPoints as $point)
                            @php
                                $barHeight = $point['revenue'] > 0
                                    ? max(10, round(($point['revenue'] / $maxTrendRevenue) * 100))
                                    : 4;
                                $shortAmount = match (true) {
                                    $point['revenue'] >= 1_000_000 => number_format($point['revenue'] / 1_000_000, 1, ',', '.') . 'jt',
                                    $point['revenue'] > 0 => number_format($point['revenue'] / 1_000, 0, ',', '.') . 'k',
                                    default => '—',
                                };
                            @endphp
                            <div
                                class="flex-fill d-flex flex-column align-items-center justify-content-end"
                                style="min-width: {{ $isWideTrend ? '36px' : '0' }};"
                                title="{{ $point['full_label'] }} — Rp {{ number_format($point['revenue'], 0, ',', '.') }} ({{ $point['orders'] }} {{ __('transaksi') }})"
                            >
                                <div class="text-muted mb-1 text-nowrap" style="font-size: 10px; font-variant-numeric: tabular-nums;">
                                    {{ $shortAmount }}
                                </div>
                                <div class="w-100 d-flex justify-content-center align-items-end" style="height: 92px;">
                                    <div
                                        class="rounded-top-2 w-75"
                                        style="height: {{ $barHeight }}%; max-width: 42px; background: {{ $point['is_current'] ? 'linear-gradient(180deg, #2563eb, #1d4ed8)' : ($point['revenue'] > 0 ? '#93c5fd' : '#e2e8f0') }}; transition: height 0.25s ease;"
                                    ></div>
                                </div>
                                <div class="mt-2 lh-sm">
                                    <div class="small text-nowrap {{ $point['is_current'] ? 'fw-bold text-primary' : 'fw-medium text-dark' }}" style="font-size: 11px;">
                                        {{ $point['label'] }}
                                    </div>
                                    <div class="text-muted text-nowrap" style="font-size: 10px;">{{ $point['sublabel'] }}</div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            </section>

            {{-- Performa Outlet --}}
            <section class="ops-section-card p-3 p-md-4">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div>
                        <h5 class="ops-section-title">{{ __('Performa Outlet Hari Ini') }}</h5>
                        <p class="ops-section-subtitle">{{ __('Bandingkan lokasi kantin, staf aktif, stok, omzet, dan status closing tiap outlet.') }}</p>
                    </div>
                </div>

                @if ($outletSummaries->isNotEmpty())
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>{{ __('Outlet') }}</th>
                                    <th class="text-center">{{ __('Aktif') }}</th>
                                    <th class="text-center">{{ __('Selesai') }}</th>
                                    <th class="text-end" style="min-width: 150px;">{{ __('Pendapatan') }}</th>
                                    <th class="text-center">{{ __('Closing') }}</th>
                                    <th class="text-end">{{ __('Aksi') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($outletSummaries as $summary)
                                    @php
                                        $outlet = $summary['outlet'];
                                        $closing = $summary['closing'];
                                        $barWidth = $summary['revenue_today'] > 0
                                            ? max(6, round(($summary['revenue_today'] / $maxOutletRevenue) * 100))
                                            : 0;
                                    @endphp
                                    <tr>
                                        <td>
                                            <div class="fw-semibold text-dark">{{ $outlet->name }}</div>
                                            <div class="d-flex align-items-center flex-wrap gap-2 mt-1">
                                                <span class="badge {{ $outlet->is_active ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' }}" style="font-size: 10px;">
                                                    {{ $outlet->is_active ? __('Aktif') : __('Nonaktif') }}
                                                </span>
                                                @if ($outlet->canteen)
                                                    <span class="text-muted" style="font-size: 11px;">
                                                        <i class="fa-solid fa-location-dot me-1"></i>{{ $outlet->canteen->name }}
                                                    </span>
                                                @endif
                                                <span class="text-muted" style="font-size: 11px;">
                                                    <i class="fa-solid fa-users me-1"></i>{{ $summary['staff_count'] }} {{ __('staf') }}
                                                </span>
                                                <span class="text-muted" style="font-size: 11px;">
                                                    {{ $summary['available_products'] }} {{ __('menu') }}
                                                    @if ($summary['unavailable_products'] > 0)
                                                        · <span class="text-danger">{{ $summary['unavailable_products'] }} {{ __('habis') }}</span>
                                                    @endif
                                                </span>
                                            </div>
                                        </td>
                                        <td class="text-center">
                                            <span class="badge {{ $summary['active_orders'] > 0 ? 'bg-warning-subtle text-warning-emphasis' : 'bg-light text-muted border' }} rounded-pill px-2">
                                                {{ $summary['active_orders'] }}
                                            </span>
                                        </td>
                                        <td class="text-center fw-semibold text-dark">{{ $summary['completed_today'] }}</td>
                                        <td class="text-end">
                                            <div class="fw-semibold text-dark" style="font-variant-numeric: tabular-nums;">
                                                Rp {{ number_format($summary['revenue_today'], 0, ',', '.') }}
                                            </div>
                                            <div class="ops-progress mt-1 ms-auto" style="max-width: 120px;">
                                                <span style="width: {{ $barWidth }}%;"></span>
                                            </div>
                                        </td>
                                        <td class="text-center">
                                            @if ($closing)
                                                <span class="badge bg-success-subtle text-success rounded-pill px-2 py-1">
                                                    <i class="fa-solid fa-lock me-1"></i>{{ __('Tutup') }}
                                                </span>
                                            @else
                                                <span class="badge bg-light text-muted border rounded-pill px-2 py-1">{{ __('Belum') }}</span>
                                            @endif
                                        </td>
                                        <td class="text-end">
                                            <div class="d-inline-flex gap-1">
                                                <a href="{{ route('tenant.products', ['outlet_id' => $outlet->id]) }}" class="btn btn-sm btn-light border" title="{{ __('Produk') }}">
                                                    <i class="fa-solid fa-cubes-stacked text-secondary"></i>
                                                </a>
                                                <a href="{{ route('tenant.sales', ['outlet_id' => $outlet->id, 'date' => $today]) }}" class="btn btn-sm btn-light border" title="{{ __('Penjualan') }}">
                                                    <i class="fa-solid fa-chart-line text-success"></i>
                                                </a>
                                            </div>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <div class="ops-empty-state">
                        <div class="display-6 text-secondary mb-2"><i class="fa-solid fa-store-slash"></i></div>
                        <h6 class="m-0 fw-semibold">{{ __('Belum ada outlet terdaftar') }}</h6>
                        <p class="text-muted small mb-0 mt-1">{{ __('Hubungi administrator untuk menambahkan outlet pada tenant Anda.') }}</p>
                    </div>
                @endif
            </section>
        </div>

        {{-- Right Column: Aktivitas Pegawai + Produk Nonaktif + Pesanan Terbaru --}}
        <div class="col-lg-4">
            {{-- Card Aktivitas Pegawai --}}
            <section class="ops-section-card p-3 p-md-4 mb-4">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div>
                        <h5 class="ops-section-title">{{ __('Aktivitas Pegawai') }}</h5>
                        <p class="ops-section-subtitle">{{ __('Log aktivitas terbaru staf di seluruh outlet Anda.') }}</p>
                    </div>
                    <a href="{{ route('tenant.staff') }}" class="btn btn-sm btn-light border rounded-pill px-2 flex-shrink-0" style="font-size: 11px;">
                        {{ __('Lihat Staf') }}
                    </a>
                </div>

                @if ($staffActivities->isNotEmpty())
                    <div class="d-flex flex-column gap-2">
                        @foreach ($staffActivities as $log)
                            @php
                                $actor = $log->user;
                                $actorInitial = mb_strtoupper(mb_substr(trim($actor?->name ?? 'P'), 0, 1));
                                $isManagerRole = in_array($actor?->role, ['outlet_manager', 'canteen_manager'], true);
                            @endphp
                            <div class="ops-list-item d-flex align-items-start gap-2">
                                <span
                                    class="rounded-circle d-inline-flex align-items-center justify-content-center fw-bold small flex-shrink-0 {{ $isManagerRole ? 'bg-success-subtle text-success' : 'bg-warning-subtle text-warning-emphasis' }}"
                                    style="width: 32px; height: 32px;"
                                >
                                    {{ $actorInitial }}
                                </span>
                                <div class="min-w-0 flex-grow-1">
                                    <div class="d-flex justify-content-between align-items-center gap-2">
                                        <span class="fw-semibold small text-dark text-truncate">{{ $actor?->name ?? __('Pegawai') }}</span>
                                        <span class="text-muted flex-shrink-0" style="font-size: 10px;">
                                            {{ $log->created_at?->diffForHumans() }}
                                        </span>
                                    </div>
                                    <div class="d-flex flex-wrap align-items-center gap-1 mt-1">
                                        <span class="badge {{ $isManagerRole ? 'bg-success-subtle text-success' : 'bg-warning-subtle text-warning-emphasis' }}" style="font-size: 10px;">
                                            {{ $isManagerRole ? __('Kepala Operasional') : __('Pegawai Outlet') }}
                                        </span>
                                        @if ($actor?->outlet)
                                            <span class="text-muted text-truncate" style="font-size: 10px;">
                                                {{ $actor->outlet->name }}
                                            </span>
                                        @endif
                                    </div>
                                    <div class="text-muted mt-1" style="font-size: 11px;">
                                        {{ $log->description ?: $log->activity }}
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="ops-empty-state py-4">
                        <div class="fs-2 text-secondary mb-2"><i class="fa-solid fa-user-clock"></i></div>
                        <p class="text-muted small mb-0">{{ __('Belum ada aktivitas pegawai tercatat.') }}</p>
                    </div>
                @endif
            </section>

            {{-- Produk Nonaktif --}}
            <section class="ops-section-card p-3 p-md-4 mb-4">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div>
                        <h5 class="ops-section-title">{{ __('Produk Sedang Nonaktif') }}</h5>
                        <p class="ops-section-subtitle">{{ __('Menu yang perlu dicek atau diaktifkan kembali.') }}</p>
                    </div>
                    <a href="{{ route('tenant.products', ['status' => 'unavailable']) }}" class="btn btn-sm btn-light border rounded-pill px-2" style="font-size: 11px;">
                        {{ __('Lihat') }}
                    </a>
                </div>

                @if ($unavailableProductsList->isNotEmpty())
                    <div class="d-flex flex-column gap-2">
                        @foreach ($unavailableProductsList as $product)
                            <div class="ops-list-item d-flex justify-content-between align-items-center gap-2 py-2">
                                <div class="min-w-0">
                                    <div class="fw-semibold small text-dark text-truncate">{{ $product->name }}</div>
                                    <div class="text-muted text-truncate" style="font-size: 11px;">
                                        {{ $product->outlet?->name ?? '—' }}
                                    </div>
                                </div>
                                <a
                                    href="{{ route('tenant.products', ['outlet_id' => $product->outlet_id, 'status' => 'unavailable']) }}"
                                    class="badge bg-danger-subtle text-danger text-decoration-none flex-shrink-0"
                                >
                                    {{ __('Nonaktif') }}
                                </a>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="p-3 rounded-3 bg-success-subtle text-success small text-center">
                        <i class="fa-solid fa-circle-check me-1"></i>
                        {{ __('Semua produk di seluruh outlet sedang tersedia.') }}
                    </div>
                @endif
            </section>

            {{-- Pesanan Terbaru --}}
            <section class="ops-section-card p-3 p-md-4">
                <div class="mb-3">
                    <h5 class="ops-section-title">{{ __('Pesanan Terbaru') }}</h5>
                    <p class="ops-section-subtitle">{{ __('Aktivitas terbaru lintas seluruh outlet.') }}</p>
                </div>

                @if ($recentOrders->isNotEmpty())
                    <div class="d-flex flex-column gap-2">
                        @foreach ($recentOrders as $order)
                            @php
                                $badge = match ($order->status) {
                                    'completed' => ['class' => 'bg-success-subtle text-success', 'label' => __('Selesai')],
                                    'ready' => ['class' => 'bg-info-subtle text-info-emphasis', 'label' => __('Siap Diambil')],
                                    'preparing' => ['class' => 'bg-danger-subtle text-danger', 'label' => __('Diproses')],
                                    default => ['class' => 'bg-warning-subtle text-warning-emphasis', 'label' => __('Menunggu')],
                                };
                            @endphp
                            <div class="ops-list-item">
                                <div class="d-flex justify-content-between align-items-start gap-2">
                                    <div class="min-w-0">
                                        <div class="fw-semibold small text-dark text-truncate">{{ $order->order_number }}</div>
                                        <div class="text-muted text-truncate" style="font-size: 11px;">
                                            {{ $order->outlet?->name ?? '—' }} · {{ $order->order?->customer_name ?? '—' }}
                                        </div>
                                    </div>
                                    <span class="badge {{ $badge['class'] }} flex-shrink-0" style="font-size: 10px;">{{ $badge['label'] }}</span>
                                </div>
                                <div class="d-flex justify-content-between align-items-center small mt-2 pt-2 border-top border-light-subtle">
                                    <span class="text-muted" style="font-size: 11px;">
                                        {{ $order->items->sum('quantity') }} {{ __('item') }} · {{ $order->created_at?->format('H:i') }}
                                    </span>
                                    <strong class="text-dark" style="font-variant-numeric: tabular-nums;">
                                        Rp {{ number_format((float) $order->subtotal, 0, ',', '.') }}
                                    </strong>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="ops-empty-state">
                        <div class="fs-2 text-secondary mb-2"><i class="fa-solid fa-receipt"></i></div>
                        <p class="text-muted small mb-0">{{ __('Belum ada pesanan terbaru hari ini.') }}</p>
                    </div>
                @endif
            </section>
        </div>
    </div>
@endsection
