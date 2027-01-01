@extends('layouts.tenantdashboard')
@section('title', __('Dashboard Kepala Operasional Kantin'))
@section('hide-default-header', true)

@section('tenant-dashboard-content')
    @php
        $locationParts = collect([$canteen->building?->name, $canteen->floor?->name])->filter()->implode(' · ');
        $statusLabels = [
            'pending' => ['label' => __('Menunggu'), 'class' => 'bg-warning-subtle text-warning-emphasis'],
            'preparing' => ['label' => __('Diproses'), 'class' => 'bg-primary-subtle text-primary'],
            'ready' => ['label' => __('Siap Diambil'), 'class' => 'bg-info-subtle text-info-emphasis'],
            'completed' => ['label' => __('Selesai'), 'class' => 'bg-success-subtle text-success'],
            'cancelled' => ['label' => __('Dibatalkan'), 'class' => 'bg-danger-subtle text-danger'],
        ];
        $maxTrendRevenue = max((float) $trendMaxRevenue, 1);
    @endphp

    {{-- Unified Clean Header --}}
    <section class="ops-hero ops-hero--canteen mb-4">
        <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3">
            <div>
                <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                    <span class="badge bg-success-subtle text-success rounded-pill px-3 py-1 fw-semibold">
                        <i class="fa-solid fa-utensils me-1"></i>
                        {{ __('Kepala Operasional Kantin') }}
                    </span>
                    @if ($canteen->code)
                        <span class="badge bg-light text-secondary border rounded-pill px-3 py-1 fw-semibold font-monospace" style="font-size: 11px;">
                            {{ $canteen->code }}
                        </span>
                    @endif
                    <span class="text-muted small">
                        <i class="fa-regular fa-calendar me-1"></i>
                        {{ \Illuminate\Support\Carbon::parse($today)->translatedFormat('l, d F Y') }}
                    </span>
                </div>
                <h3 class="fw-bold mb-1 text-dark">{{ $canteen->name }}</h3>
                <p class="mb-0 text-muted small">
                    {{ __('Halo, :name', ['name' => auth()->user()?->name]) }}
                    @if ($locationParts !== '')
                        · <i class="fa-solid fa-location-dot me-1"></i>{{ $locationParts }}
                    @endif
                    — {{ __('pantau seluruh outlet, pesanan lintas outlet, dan ketersediaan meja di kantin ini.') }}
                </p>
                <div class="d-flex flex-wrap gap-2 mt-3">
                    <a href="{{ route('canteen_manager.outlets') }}" class="btn btn-sm btn-outline-secondary rounded-3 px-3 fw-semibold">
                        <i class="fa-solid fa-store me-1"></i>
                        {{ __('Daftar Outlet') }}
                    </a>
                    <a href="{{ route('canteen_manager.tables') }}" class="btn btn-sm btn-outline-secondary rounded-3 px-3 fw-semibold">
                        <i class="fa-solid fa-chair me-1"></i>
                        {{ __('Manajemen Meja') }}
                    </a>
                    <a href="{{ route('canteen_manager.orders') }}" class="btn btn-sm btn-success rounded-3 px-3 fw-semibold">
                        <i class="fa-solid fa-receipt me-1"></i>
                        {{ __('Monitoring Pesanan') }}
                    </a>
                </div>
            </div>

            <div class="ops-hero-metric text-lg-end">
                <div class="small text-muted fw-medium mb-1">{{ __('Omzet Kantin Hari Ini') }}</div>
                <div class="fs-3 fw-bold text-success" style="font-variant-numeric: tabular-nums;">
                    Rp {{ number_format($revenueToday, 0, ',', '.') }}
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
                        <span class="text-muted">{{ __(':completed pesanan selesai dari :count outlet', ['completed' => $completedOrdersToday, 'count' => $outletCount]) }}</span>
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
                    <div class="ops-kpi-label">{{ __('Outlet Aktif') }}</div>
                    <div class="ops-kpi-value">{{ $activeOutletCount }}<span class="fs-6 text-muted fw-normal">/{{ $outletCount }}</span></div>
                    <div class="ops-kpi-meta">{{ __('Beroperasi di kantin ini') }}</div>
                </div>
            </div>
        </div>

        <div class="col">
            <div class="ops-kpi-card d-flex align-items-start gap-3">
                <span class="ops-kpi-icon bg-info-subtle text-info-emphasis">
                    <i class="fa-solid fa-chair"></i>
                </span>
                <div>
                    <div class="ops-kpi-label">{{ __('Meja Aktif') }}</div>
                    <div class="ops-kpi-value">{{ $activeTableCount }}<span class="fs-6 text-muted fw-normal">/{{ $tableCount }}</span></div>
                    <div class="ops-kpi-meta">{{ __('Siap digunakan pelanggan') }}</div>
                </div>
            </div>
        </div>

        <div class="col">
            <div class="ops-kpi-card d-flex align-items-start gap-3">
                <span class="ops-kpi-icon bg-warning-subtle text-warning-emphasis">
                    <i class="fa-solid fa-bell-concierge"></i>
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
    </div>

    <div class="row g-4 mb-4">
        {{-- Left Column: 7-Day Revenue Trend --}}
        <div class="col-lg-7">
            <section class="ops-section-card p-3 p-md-4 h-100">
                <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
                    <div>
                        <h5 class="ops-section-title">{{ __('Tren Omzet 7 Hari Terakhir') }}</h5>
                        <p class="ops-section-subtitle">
                            {{ __('Total :total dari :orders pesanan selesai & lunas.', [
                                'total' => 'Rp '.number_format($trendTotalRevenue, 0, ',', '.'),
                                'orders' => $trendTotalOrders,
                            ]) }}
                        </p>
                    </div>
                </div>

                <div class="d-flex align-items-end justify-content-between gap-2 pt-3 px-1" style="height: 230px;">
                    @foreach ($trendPoints as $point)
                        @php
                            $barHeight = $point['revenue'] > 0
                                ? max(10, (int) round(($point['revenue'] / $maxTrendRevenue) * 150))
                                : 5;
                        @endphp
                        <div
                            class="d-flex flex-column align-items-center flex-fill h-100 justify-content-end"
                            title="{{ $point['full_label'] }}: Rp {{ number_format($point['revenue'], 0, ',', '.') }} ({{ $point['orders'] }} {{ __('pesanan') }})"
                        >
                            <div class="text-muted mb-1 fw-medium" style="font-size: 10px; font-variant-numeric: tabular-nums;">
                                @if ($point['revenue'] > 0)
                                    {{ number_format($point['revenue'] / 1000, 0, ',', '.') }}k
                                @else
                                    0
                                @endif
                            </div>
                            <div
                                class="w-100 rounded-top"
                                style="max-width: 46px; height: {{ $barHeight }}px; background: {{ $point['is_current'] ? 'linear-gradient(180deg, #14b8a6, #0d9488)' : '#e2e8f0' }}; transition: height .2s ease;"
                            ></div>
                            <div class="fw-semibold mt-2 {{ $point['is_current'] ? 'text-success' : 'text-dark' }}" style="font-size: 11px;">
                                {{ $point['label'] }}
                            </div>
                            <div class="text-muted" style="font-size: 10px;">{{ $point['sublabel'] }}</div>
                        </div>
                    @endforeach
                </div>
            </section>
        </div>

        {{-- Right Column: Outlet Snapshot --}}
        <div class="col-lg-5">
            <section class="ops-section-card p-3 p-md-4 h-100">
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                    <div>
                        <h5 class="ops-section-title">{{ __('Ringkasan Outlet') }}</h5>
                        <p class="ops-section-subtitle">{{ __('Status operasional & omzet hari ini.') }}</p>
                    </div>
                    <a href="{{ route('canteen_manager.outlets') }}" class="btn btn-sm btn-light border rounded-pill px-3">
                        {{ __('Lihat Semua') }}
                        <i class="fa-solid fa-chevron-right ms-1" style="font-size: 10px;"></i>
                    </a>
                </div>

                @if ($outlets->isEmpty())
                    <div class="ops-empty-state py-4">
                        <div class="fs-2 text-muted opacity-50 mb-2"><i class="fa-solid fa-store-slash"></i></div>
                        <h6 class="m-0 fw-semibold">{{ __('Belum ada outlet') }}</h6>
                        <p class="text-muted small mb-0 mt-1">{{ __('Belum ada outlet terdaftar di kantin ini.') }}</p>
                    </div>
                @else
                    <div class="d-flex flex-column gap-2">
                        @foreach ($outlets->take(5) as $outlet)
                            @php
                                $stat = $todayStatsByOutlet->get($outlet->id);
                                $closing = $closingsByOutlet->get($outlet->id);
                            @endphp
                            <div class="ops-list-item d-flex align-items-center justify-content-between gap-2">
                                <div class="min-w-0">
                                    <div class="fw-semibold small text-dark text-truncate">{{ $outlet->name }}</div>
                                    <div class="text-muted text-truncate" style="font-size: 11px;">
                                        {{ $outlet->tenant?->name ?? __('Tenant') }} · {{ $outlet->staff_count }} {{ __('pegawai') }}
                                    </div>
                                </div>
                                <div class="text-end flex-shrink-0">
                                    <div class="fw-bold small text-dark" style="font-variant-numeric: tabular-nums;">
                                        Rp {{ number_format((float) ($stat->revenue_today ?? 0), 0, ',', '.') }}
                                    </div>
                                    <div class="mt-1">
                                        @if (! $outlet->is_active)
                                            <span class="badge bg-secondary-subtle text-secondary rounded-pill" style="font-size: 10px;">{{ __('Nonaktif') }}</span>
                                        @elseif ($closing)
                                            <span class="badge bg-dark-subtle text-dark rounded-pill" style="font-size: 10px;">
                                                <i class="fa-solid fa-lock me-1"></i>{{ __('Closing') }}
                                            </span>
                                        @else
                                            <span class="badge bg-success-subtle text-success rounded-pill" style="font-size: 10px;">{{ __('Buka') }}</span>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @endif
            </section>
        </div>
    </div>

    {{-- Recent Orders Table --}}
    <section class="ops-section-card p-3 p-md-4">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
            <div>
                <h5 class="ops-section-title">{{ __('Pesanan Terbaru Lintas Outlet') }}</h5>
                <p class="ops-section-subtitle">{{ __('Transaksi lunas terakhir di :name.', ['name' => $canteen->name]) }}</p>
            </div>
            <a href="{{ route('canteen_manager.orders') }}" class="btn btn-sm btn-light border rounded-pill px-3">
                {{ __('Pantau Semua') }}
                <i class="fa-solid fa-chevron-right ms-1" style="font-size: 10px;"></i>
            </a>
        </div>

        @if ($recentOrders->isEmpty())
            <div class="ops-empty-state">
                <div class="fs-2 text-muted opacity-50 mb-2"><i class="fa-solid fa-receipt"></i></div>
                <h6 class="m-0 fw-semibold">{{ __('Belum ada pesanan') }}</h6>
                <p class="text-muted small mb-0 mt-1">{{ __('Belum ada pesanan lunas di kantin ini.') }}</p>
            </div>
        @else
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead class="table-light">
                        <tr>
                            <th>{{ __('No. Pesanan') }}</th>
                            <th>{{ __('Outlet') }}</th>
                            <th>{{ __('Pelanggan') }}</th>
                            <th>{{ __('Layanan / Meja') }}</th>
                            <th class="text-end">{{ __('Total') }}</th>
                            <th class="text-center">{{ __('Status') }}</th>
                            <th class="text-end">{{ __('Waktu') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($recentOrders as $tenantOrder)
                            @php
                                $order = $tenantOrder->order;
                                $badge = $statusLabels[$tenantOrder->status] ?? ['label' => ucfirst($tenantOrder->status), 'class' => 'bg-secondary-subtle text-secondary'];
                            @endphp
                            <tr>
                                <td>
                                    <div class="fw-semibold text-dark">{{ $tenantOrder->order_number ?? $order?->order_number }}</div>
                                    @if ($tenantOrder->pickup_code)
                                        <span class="badge bg-light text-success border font-monospace mt-1" style="font-size: 10px;">
                                            {{ $tenantOrder->pickup_code }}
                                        </span>
                                    @endif
                                </td>
                                <td>
                                    <div class="fw-medium text-dark">{{ $tenantOrder->outlet?->name ?? '—' }}</div>
                                    <div class="text-muted" style="font-size: 11px;">{{ $tenantOrder->outlet?->tenant?->name ?? '' }}</div>
                                </td>
                                <td>{{ $order?->customer_name ?? __('Pelanggan') }}</td>
                                <td>
                                    @if ($order?->table_name || $order?->table?->name)
                                        <span><i class="fa-solid fa-chair text-muted me-1"></i>{{ $order->table_name ?? $order->table?->name }}</span>
                                    @else
                                        <span class="text-muted">{{ ucfirst(str_replace('_', ' ', $order?->service_type ?? 'takeaway')) }}</span>
                                    @endif
                                </td>
                                <td class="text-end fw-semibold" style="font-variant-numeric: tabular-nums;">
                                    Rp {{ number_format((float) $tenantOrder->subtotal, 0, ',', '.') }}
                                </td>
                                <td class="text-center">
                                    <span class="badge {{ $badge['class'] }} rounded-pill px-2 py-1">{{ $badge['label'] }}</span>
                                </td>
                                <td class="text-end text-muted">{{ $tenantOrder->created_at?->format('d/m H:i') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
@endsection
