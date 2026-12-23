@extends('layouts.tenantdashboard')
@section('title', __('Dashboard Kepala Operasional Outlet'))
@section('hide-default-header', true)

@section('tenant-dashboard-content')
    {{-- Unified Clean Header --}}
    <section class="ops-hero ops-hero--manager mb-4">
        <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3">
            <div>
                <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                    <span class="badge bg-success-subtle text-success rounded-pill px-3 py-1 fw-semibold">
                        <i class="fa-solid fa-user-tie me-1"></i>
                        {{ __('Kepala Operasional Outlet') }}
                    </span>
                    @if ($todayClosing)
                        <span class="badge bg-light text-success border border-success-subtle rounded-pill px-3 py-1 fw-semibold">
                            <i class="fa-solid fa-lock me-1"></i>
                            {{ __('Sudah Closing Hari Ini') }}
                        </span>
                    @else
                        <span class="badge bg-warning-subtle text-warning-emphasis rounded-pill px-3 py-1 fw-semibold">
                            <i class="fa-solid fa-circle-dot me-1"></i>
                            {{ __('Operasional Berjalan') }}
                        </span>
                    @endif
                </div>
                <h3 class="fw-bold mb-1 text-dark">{{ $outlet->name }}</h3>
                <p class="mb-0 text-muted small">
                    {{ __('Halo, :name', ['name' => auth()->user()?->name]) }}
                    @if ($outlet->canteen)
                        · {{ $outlet->canteen->name }}
                    @endif
                    · {{ \Illuminate\Support\Carbon::parse($today)->translatedFormat('d F Y') }}
                </p>
                <div class="d-flex flex-wrap gap-2 mt-3">
                    <a href="{{ route('tenant.products') }}" class="btn btn-sm btn-outline-secondary rounded-3 px-3 fw-semibold">
                        <i class="fa-solid fa-cubes-stacked me-1"></i>
                        {{ __('Stok Produk') }}
                    </a>
                    <a href="{{ route('tenant.sales') }}" class="btn btn-sm btn-success rounded-3 px-3 fw-semibold">
                        <i class="fa-solid fa-clipboard-check me-1"></i>
                        {{ $todayClosing ? __('Laporan Penjualan') : __('Verifikasi & Closing') }}
                    </a>
                </div>
            </div>

            <div class="ops-hero-metric text-lg-end">
                <div class="small text-muted fw-medium mb-1">{{ __('Omzet Selesai Hari Ini') }}</div>
                <div class="fs-3 fw-bold text-success" style="font-variant-numeric: tabular-nums;">
                    Rp {{ number_format($totalRevenueToday, 0, ',', '.') }}
                </div>
                <div class="text-muted mt-1" style="font-size: 11px;">
                    {{ __(':completed transaksi selesai · rata-rata Rp :avg', [
                        'completed' => $completedToday,
                        'avg' => number_format($averageSales, 0, ',', '.'),
                    ]) }}
                </div>
            </div>
        </div>
    </section>

    {{-- KPI Row --}}
    <div class="row row-cols-2 row-cols-lg-4 g-3 mb-4">
        <div class="col">
            <div class="ops-kpi-card d-flex align-items-start gap-3">
                <span class="ops-kpi-icon bg-warning-subtle text-warning-emphasis">
                    <i class="fa-solid fa-hourglass-half"></i>
                </span>
                <div>
                    <div class="ops-kpi-label">{{ __('Pesanan Aktif') }}</div>
                    <div class="ops-kpi-value">{{ $pendingToday }}</div>
                    <div class="ops-kpi-meta">{{ __('Perlu ditindaklanjuti') }}</div>
                </div>
            </div>
        </div>

        <div class="col">
            <div class="ops-kpi-card d-flex align-items-start gap-3">
                <span class="ops-kpi-icon bg-success-subtle text-success">
                    <i class="fa-solid fa-receipt"></i>
                </span>
                <div>
                    <div class="ops-kpi-label">{{ __('Transaksi Selesai') }}</div>
                    <div class="ops-kpi-value">{{ $completedToday }}</div>
                    <div class="ops-kpi-meta">{{ __('Hari ini') }}</div>
                </div>
            </div>
        </div>

        <div class="col">
            <div class="ops-kpi-card d-flex align-items-start gap-3">
                <span class="ops-kpi-icon bg-primary-subtle text-primary">
                    <i class="fa-solid fa-chart-simple"></i>
                </span>
                <div>
                    <div class="ops-kpi-label">{{ __('Rata-rata Order') }}</div>
                    <div class="ops-kpi-value fs-4">Rp {{ number_format($averageSales, 0, ',', '.') }}</div>
                    <div class="ops-kpi-meta">{{ __('Per transaksi selesai') }}</div>
                </div>
            </div>
        </div>

        <div class="col">
            <div class="ops-kpi-card d-flex align-items-start gap-3">
                <span class="ops-kpi-icon bg-info-subtle text-info-emphasis">
                    <i class="fa-solid fa-boxes-stacked"></i>
                </span>
                <div>
                    <div class="ops-kpi-label">{{ __('Produk Aktif') }}</div>
                    <div class="ops-kpi-value">{{ $availableProducts }}<span class="fs-6 text-muted fw-normal">/{{ $totalProducts }}</span></div>
                    <div class="ops-kpi-meta">
                        @if ($unavailableProducts > 0)
                            <span class="text-danger">{{ __(':count produk nonaktif', ['count' => $unavailableProducts]) }}</span>
                        @else
                            {{ __('Semua produk tersedia') }}
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        {{-- Left Column: Pipeline + Active Orders --}}
        <div class="col-lg-8">
            <section class="ops-section-card p-3 p-md-4 mb-4">
                <div class="mb-3">
                    <h5 class="ops-section-title">{{ __('Alur Pesanan Hari Ini') }}</h5>
                    <p class="ops-section-subtitle">{{ __('Pantau posisi seluruh pesanan masuk dari awal hingga selesai.') }}</p>
                </div>

                <div class="row row-cols-2 row-cols-sm-4 g-2 text-center">
                    <div class="col">
                        <div class="ops-pipeline-step">
                            <div class="small text-muted mb-1">
                                <span class="ops-pipeline-dot bg-warning"></span>{{ __('Menunggu') }}
                            </div>
                            <div class="fs-3 fw-bold text-dark" style="font-variant-numeric: tabular-nums;">{{ (int) ($counts->waiting ?? 0) }}</div>
                        </div>
                    </div>
                    <div class="col">
                        <div class="ops-pipeline-step">
                            <div class="small text-muted mb-1">
                                <span class="ops-pipeline-dot bg-danger"></span>{{ __('Diproses') }}
                            </div>
                            <div class="fs-3 fw-bold text-dark" style="font-variant-numeric: tabular-nums;">{{ (int) ($counts->processing ?? 0) }}</div>
                        </div>
                    </div>
                    <div class="col">
                        <div class="ops-pipeline-step">
                            <div class="small text-muted mb-1">
                                <span class="ops-pipeline-dot bg-info"></span>{{ __('Siap Diambil') }}
                            </div>
                            <div class="fs-3 fw-bold text-dark" style="font-variant-numeric: tabular-nums;">{{ (int) ($counts->ready ?? 0) }}</div>
                        </div>
                    </div>
                    <div class="col">
                        <div class="ops-pipeline-step">
                            <div class="small text-muted mb-1">
                                <span class="ops-pipeline-dot bg-success"></span>{{ __('Selesai') }}
                            </div>
                            <div class="fs-3 fw-bold text-success" style="font-variant-numeric: tabular-nums;">{{ $completedToday }}</div>
                        </div>
                    </div>
                </div>
            </section>

            <section class="ops-section-card p-3 p-md-4">
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                    <div>
                        <h5 class="ops-section-title">{{ __('Pesanan Perlu Ditindaklanjuti') }}</h5>
                        <p class="ops-section-subtitle">{{ __('Antrian pesanan aktif terbaru di outlet Anda.') }}</p>
                    </div>
                    <a href="{{ route('tenant.sales', ['filter' => 'pending']) }}" class="btn btn-sm btn-light border rounded-pill px-3">
                        {{ __('Lihat Semua') }}
                        <i class="fa-solid fa-chevron-right ms-1" style="font-size: 10px;"></i>
                    </a>
                </div>

                @if ($activeOrders->isNotEmpty())
                    <div class="d-flex flex-column gap-2">
                        @foreach ($activeOrders as $order)
                            @php
                                $badge = match ($order->status) {
                                    'ready' => ['class' => 'bg-info-subtle text-info-emphasis', 'label' => __('Siap Diambil')],
                                    'preparing' => ['class' => 'bg-danger-subtle text-danger', 'label' => __('Sedang Diproses')],
                                    default => ['class' => 'bg-warning-subtle text-warning-emphasis', 'label' => __('Menunggu')],
                                };
                            @endphp
                            <div class="ops-list-item d-flex justify-content-between align-items-center flex-wrap gap-2">
                                <div>
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="fw-semibold text-dark">{{ $order->order_number }}</span>
                                        <span class="badge bg-light text-success border font-monospace" style="font-size: 11px;">
                                            {{ $order->pickup_code }}
                                        </span>
                                    </div>
                                    <div class="text-muted small mt-1">
                                        {{ $order->order?->customer_name ?? '—' }} · {{ $order->items->sum('quantity') }} {{ __('item') }} · {{ $order->created_at?->format('H:i') }}
                                    </div>
                                </div>
                                <div class="text-end">
                                    <span class="badge {{ $badge['class'] }} mb-1 d-inline-block">{{ $badge['label'] }}</span>
                                    <div class="fw-bold small text-dark" style="font-variant-numeric: tabular-nums;">
                                        Rp {{ number_format((float) $order->subtotal, 0, ',', '.') }}
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="ops-empty-state">
                        <div class="fs-2 text-success mb-2"><i class="fa-solid fa-circle-check"></i></div>
                        <h6 class="m-0 fw-semibold">{{ __('Semua pesanan sudah beres') }}</h6>
                        <p class="text-muted small mb-0 mt-1">{{ __('Tidak ada antrian pesanan aktif saat ini.') }}</p>
                    </div>
                @endif
            </section>
        </div>

        {{-- Right Column: Closing + Quick Actions --}}
        <div class="col-lg-4">
            <section class="ops-section-card p-3 p-md-4 mb-4">
                <div class="mb-3">
                    <h5 class="ops-section-title">{{ __('Status Closing Harian') }}</h5>
                    <p class="ops-section-subtitle">{{ __('Pastikan seluruh pesanan selesai sebelum tutup buku.') }}</p>
                </div>

                @if ($todayClosing)
                    <div class="p-3 rounded-3 bg-success-subtle text-success mb-3">
                        <div class="fw-semibold mb-1"><i class="fa-solid fa-lock me-1"></i>{{ __('Penjualan Sudah Ditutup') }}</div>
                        <div class="small">
                            {{ __('Oleh :name pukul :time', [
                                'name' => $todayClosing->closedBy?->name ?? '—',
                                'time' => $todayClosing->closed_at?->format('H:i') ?? '—',
                            ]) }}
                        </div>
                    </div>
                @elseif ($pendingToday > 0)
                    <div class="p-3 rounded-3 bg-warning-subtle text-warning-emphasis mb-3">
                        <div class="fw-semibold mb-1"><i class="fa-solid fa-triangle-exclamation me-1"></i>{{ __('Belum Siap Closing') }}</div>
                        <div class="small">{{ __('Selesaikan :count pesanan aktif terlebih dahulu sebelum menutup penjualan.', ['count' => $pendingToday]) }}</div>
                    </div>
                @else
                    <div class="p-3 rounded-3 bg-primary-subtle text-primary mb-3">
                        <div class="fw-semibold mb-1"><i class="fa-solid fa-clipboard-check me-1"></i>{{ __('Siap Diverifikasi') }}</div>
                        <div class="small">{{ __('Tidak ada pesanan tertunda. Anda dapat menutup penjualan hari ini.') }}</div>
                    </div>
                @endif

                <a href="{{ route('tenant.sales') }}" class="btn btn-success w-100 rounded-3 fw-semibold">
                    <i class="fa-solid fa-shop-lock me-1"></i>
                    <span>{{ $todayClosing ? __('Lihat Laporan Penjualan') : __('Buka Verifikasi & Closing') }}</span>
                </a>
            </section>

            <section class="ops-section-card p-3 p-md-4">
                <h5 class="ops-section-title mb-3">{{ __('Aksi Cepat') }}</h5>
                <div class="d-flex flex-column gap-2">
                    <a href="{{ route('tenant.products') }}" class="ops-quick-link">
                        <span><i class="fa-solid fa-cubes-stacked text-primary me-2"></i>{{ __('Atur Ketersediaan Produk') }}</span>
                        <i class="fa-solid fa-chevron-right text-muted small"></i>
                    </a>
                    <a href="{{ route('tenant.products', ['status' => 'unavailable']) }}" class="ops-quick-link">
                        <span><i class="fa-solid fa-ban text-danger me-2"></i>{{ __('Produk Nonaktif') }}</span>
                        <span class="badge bg-danger-subtle text-danger rounded-pill">{{ $unavailableProducts }}</span>
                    </a>
                    <a href="{{ route('tenant.sales', ['date' => $today]) }}" class="ops-quick-link">
                        <span><i class="fa-solid fa-file-invoice-dollar text-success me-2"></i>{{ __('Riwayat Transaksi Hari Ini') }}</span>
                        <i class="fa-solid fa-chevron-right text-muted small"></i>
                    </a>
                </div>
            </section>
        </div>
    </div>
@endsection
