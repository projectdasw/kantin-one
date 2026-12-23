@extends('layouts.tenantdashboard')
@section('title', __('Dashboard Kepala Tenant'))
@section('hide-default-header', true)

@section('tenant-dashboard-content')
    @php
        $maxOutletRevenue = max((float) $outletSummaries->max('revenue_today'), 1);
        $maxWeeklyRevenue = max((float) $last7Days->max('revenue'), 1);
        $weeklyTotal = (float) $last7Days->sum('revenue');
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
                    {{ __('Halo, :name — pantau pendapatan, performa setiap outlet, dan ketersediaan menu Anda.', ['name' => auth()->user()?->name]) }}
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
        {{-- Left Column: 7-Day Trend + Outlet Table --}}
        <div class="col-lg-8">
            {{-- Tren Pendapatan 7 Hari --}}
            <section class="ops-section-card p-3 p-md-4 mb-4">
                <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2 mb-3">
                    <div>
                        <h5 class="ops-section-title">{{ __('Tren Pendapatan 7 Hari Terakhir') }}</h5>
                        <p class="ops-section-subtitle">{{ __('Total omzet selesai gabungan seluruh outlet Anda.') }}</p>
                    </div>
                    <div class="text-sm-end">
                        <span class="small text-muted d-block">{{ __('Total 7 Hari') }}</span>
                        <strong class="text-dark" style="font-variant-numeric: tabular-nums;">
                            Rp {{ number_format($weeklyTotal, 0, ',', '.') }}
                        </strong>
                    </div>
                </div>

                <div class="row g-2 align-items-end text-center pt-2" style="min-height: 150px;">
                    @foreach ($last7Days as $day)
                        @php
                            $barHeight = $day['revenue'] > 0
                                ? max(10, round(($day['revenue'] / $maxWeeklyRevenue) * 100))
                                : 4;
                        @endphp
                        <div class="col">
                            <div
                                class="d-flex flex-column align-items-center justify-content-end h-100"
                                title="{{ $day['label'] }} {{ $day['day_num'] }} — Rp {{ number_format($day['revenue'], 0, ',', '.') }} ({{ $day['orders'] }} {{ __('transaksi') }})"
                            >
                                <div class="text-muted mb-1" style="font-size: 10px; font-variant-numeric: tabular-nums;">
                                    {{ $day['revenue'] > 0 ? number_format($day['revenue'] / 1000, 0, ',', '.') . 'k' : '—' }}
                                </div>
                                <div class="w-100 d-flex justify-content-center align-items-end" style="height: 88px;">
                                    <div
                                        class="rounded-top-2 w-75"
                                        style="height: {{ $barHeight }}%; max-width: 40px; background: {{ $day['is_today'] ? 'linear-gradient(180deg, #2563eb, #1d4ed8)' : ($day['revenue'] > 0 ? '#93c5fd' : '#e2e8f0') }}; transition: height 0.25s ease;"
                                    ></div>
                                </div>
                                <div class="mt-2 lh-sm">
                                    <div class="small {{ $day['is_today'] ? 'fw-bold text-primary' : 'fw-medium text-dark' }}" style="font-size: 11px;">
                                        {{ $day['is_today'] ? __('Hari ini') : $day['label'] }}
                                    </div>
                                    <div class="text-muted" style="font-size: 10px;">{{ $day['day_num'] }}</div>
                                </div>
                            </div>
                        </div>
                    @endforeach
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

        {{-- Right Column: Pesanan Terbaru + Produk Nonaktif --}}
        <div class="col-lg-4">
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
