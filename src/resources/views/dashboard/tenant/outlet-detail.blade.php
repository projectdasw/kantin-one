@extends('layouts.tenantdashboard')
@section('title', __('Detail Outlet') . ' — ' . $outlet->name)
@section('hide-default-header', true)

@section('tenant-dashboard-content')
    @php
        $revenueToday = (float) ($todayStats->revenue_today ?? 0);
        $activeOrders = (int) ($todayStats->active_count ?? 0);
        $completedOrders = (int) ($todayStats->completed_count ?? 0);
        $activeStaffCount = $staff->where('is_active', true)->count();
        $availabilityPercent = $totalProducts > 0
            ? round(($availableProducts / $totalProducts) * 100)
            : 0;
    @endphp

    {{-- Header with Breadcrumb Flow --}}
    <section class="ops-hero ops-hero--tenant mb-4">
        <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3">
            <div>
                <nav aria-label="breadcrumb" class="mb-2">
                    <ol class="breadcrumb small mb-0">
                        <li class="breadcrumb-item">
                            <a href="{{ route('dashboard.tenant') }}" class="text-decoration-none">{{ __('Ringkasan') }}</a>
                        </li>
                        <li class="breadcrumb-item">
                            <a href="{{ route('tenant.outlets') }}" class="text-decoration-none">{{ __('Daftar Outlet') }}</a>
                        </li>
                        <li class="breadcrumb-item active" aria-current="page">{{ $outlet->name }}</li>
                    </ol>
                </nav>

                <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                    <h3 class="fw-bold mb-0 text-dark">{{ $outlet->name }}</h3>
                    <span class="badge {{ $outlet->is_active ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' }} rounded-pill px-3 py-1 fw-semibold">
                        {{ $outlet->is_active ? __('Aktif') : __('Nonaktif') }}
                    </span>
                    <span class="badge bg-light text-dark border rounded-pill px-2 py-1 font-monospace" style="font-size: 11px;">
                        {{ $outlet->code }}
                    </span>
                </div>

                <p class="mb-0 text-muted small">
                    <i class="fa-solid fa-location-dot text-primary me-1"></i>
                    {{ $outlet->canteen?->name ?? __('Belum ditempatkan di kantin') }}
                    @if ($outlet->description)
                        · {{ $outlet->description }}
                    @endif
                </p>
            </div>

            <div class="d-flex flex-wrap gap-2">
                <a href="{{ route('tenant.outlets') }}" class="btn btn-sm btn-outline-secondary rounded-3 px-3 py-2 fw-semibold">
                    <i class="fa-solid fa-arrow-left me-1"></i>
                    {{ __('Kembali ke Daftar Outlet') }}
                </a>
                <a href="{{ route('tenant.products', ['outlet_id' => $outlet->id]) }}" class="btn btn-sm btn-outline-primary rounded-3 px-3 py-2 fw-semibold">
                    <i class="fa-solid fa-cubes-stacked me-1"></i>
                    {{ __('Kelola Produk') }}
                </a>
                <a href="{{ route('tenant.sales', ['outlet_id' => $outlet->id, 'date' => $today]) }}" class="btn btn-sm btn-primary rounded-3 px-3 py-2 fw-semibold">
                    <i class="fa-solid fa-chart-line me-1"></i>
                    {{ __('Penjualan & Closing') }}
                </a>
            </div>
        </div>
    </section>

    {{-- KPI Row --}}
    <div class="row row-cols-2 row-cols-lg-4 g-3 mb-4">
        <div class="col">
            <div class="ops-kpi-card d-flex align-items-start gap-3">
                <span class="ops-kpi-icon bg-success-subtle text-success">
                    <i class="fa-solid fa-wallet"></i>
                </span>
                <div>
                    <div class="ops-kpi-label">{{ __('Omzet Hari Ini') }}</div>
                    <div class="ops-kpi-value fs-5" style="font-variant-numeric: tabular-nums;">
                        Rp {{ number_format($revenueToday, 0, ',', '.') }}
                    </div>
                    <div class="ops-kpi-meta">{{ __(':completed transaksi selesai', ['completed' => $completedOrders]) }}</div>
                </div>
            </div>
        </div>

        <div class="col">
            <div class="ops-kpi-card d-flex align-items-start gap-3">
                <span class="ops-kpi-icon bg-primary-subtle text-primary">
                    <i class="fa-solid fa-calendar-days"></i>
                </span>
                <div>
                    <div class="ops-kpi-label">{{ __('Saldo Bulan Ini') }}</div>
                    <div class="ops-kpi-value fs-5" style="font-variant-numeric: tabular-nums;">
                        Rp {{ number_format($monthRevenue, 0, ',', '.') }}
                    </div>
                    <div class="ops-kpi-meta">{{ __('Tahun ini: Rp :amount', ['amount' => number_format($yearRevenue, 0, ',', '.')]) }}</div>
                </div>
            </div>
        </div>

        <div class="col">
            <div class="ops-kpi-card d-flex align-items-start gap-3">
                <span class="ops-kpi-icon bg-warning-subtle text-warning-emphasis">
                    <i class="fa-solid fa-clock"></i>
                </span>
                <div>
                    <div class="ops-kpi-label">{{ __('Antrian Aktif') }}</div>
                    <div class="ops-kpi-value">{{ $activeOrders }}</div>
                    <div class="ops-kpi-meta">{{ __('Sedang berjalan hari ini') }}</div>
                </div>
            </div>
        </div>

        <div class="col">
            <div class="ops-kpi-card d-flex align-items-start gap-3">
                <span class="ops-kpi-icon bg-info-subtle text-info-emphasis">
                    <i class="fa-solid fa-users"></i>
                </span>
                <div>
                    <div class="ops-kpi-label">{{ __('Staf Aktif') }}</div>
                    <div class="ops-kpi-value">{{ $activeStaffCount }}<span class="fs-6 text-muted fw-normal">/{{ $staff->count() }}</span></div>
                    <div class="ops-kpi-meta">{{ __('Kepala & pegawai outlet') }}</div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        {{-- Left Column: Closing Status + Recent Orders --}}
        <div class="col-lg-8">
            {{-- Status Closing Hari Ini --}}
            <section class="ops-section-card p-3 p-md-4 mb-4">
                <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-3">
                    <div>
                        <h5 class="ops-section-title">{{ __('Status Closing Harian') }}</h5>
                        <p class="ops-section-subtitle mb-0">
                            {{ \Illuminate\Support\Carbon::parse($today)->translatedFormat('l, d F Y') }}
                        </p>
                    </div>
                    @if ($todayClosing)
                        <span class="badge bg-success-subtle text-success rounded-pill px-3 py-2 fw-semibold">
                            <i class="fa-solid fa-lock me-1"></i>
                            {{ __('Sudah Tutup') }}
                        </span>
                    @else
                        <span class="badge bg-warning-subtle text-warning-emphasis rounded-pill px-3 py-2 fw-semibold">
                            <i class="fa-solid fa-clock me-1"></i>
                            {{ __('Belum Tutup') }}
                        </span>
                    @endif
                </div>

                <hr class="my-3 opacity-10">

                @if ($todayClosing)
                    <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2 small">
                        <span class="text-muted">
                            {{ __('Ditutup oleh :name pada :time', [
                                'name' => $todayClosing->closedBy?->name ?? '—',
                                'time' => $todayClosing->closed_at?->format('d/m/Y H:i') ?? '—',
                            ]) }}
                        </span>
                        <strong class="text-success" style="font-variant-numeric: tabular-nums;">
                            Rp {{ number_format((float) $todayClosing->total_sales, 0, ',', '.') }}
                        </strong>
                    </div>
                    @if ($todayClosing->notes)
                        <div class="bg-light rounded-3 p-2 px-3 small text-muted mt-2">
                            <i class="fa-regular fa-note-sticky me-1"></i>{{ $todayClosing->notes }}
                        </div>
                    @endif
                @else
                    <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2">
                        <p class="small text-muted mb-0">
                            @if ($activeOrders > 0)
                                {{ __('Selesaikan :count pesanan aktif terlebih dahulu sebelum menutup penjualan.', ['count' => $activeOrders]) }}
                            @else
                                {{ __('Tidak ada pesanan tertunda. Anda dapat menutup penjualan hari ini.') }}
                            @endif
                        </p>
                        <a href="{{ route('tenant.sales', ['outlet_id' => $outlet->id, 'date' => $today]) }}" class="btn btn-sm btn-outline-success rounded-3 px-3 fw-semibold flex-shrink-0">
                            {{ __('Buka Verifikasi & Closing') }}
                        </a>
                    </div>
                @endif
            </section>

            {{-- Pesanan Terbaru Outlet --}}
            <section class="ops-section-card p-3 p-md-4">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div>
                        <h5 class="ops-section-title">{{ __('Pesanan Terbaru Outlet') }}</h5>
                        <p class="ops-section-subtitle mb-0">{{ __('Hanya menampilkan transaksi yang telah dibayar (lunas).') }}</p>
                    </div>
                    <a href="{{ route('tenant.orders.history', ['outlet_id' => $outlet->id]) }}" class="btn btn-sm btn-light border rounded-pill px-3" style="font-size: 11px;">
                        {{ __('Lihat Semua') }}
                    </a>
                </div>

                @if ($recentOrders->isNotEmpty())
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>{{ __('No. Pesanan') }}</th>
                                    <th>{{ __('Pelanggan') }}</th>
                                    <th class="text-center">{{ __('Item') }}</th>
                                    <th class="text-end">{{ __('Subtotal') }}</th>
                                    <th class="text-center">{{ __('Status') }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($recentOrders as $order)
                                    @php
                                        $badge = match ($order->status) {
                                            'completed' => ['class' => 'bg-success-subtle text-success', 'label' => __('Selesai')],
                                            'ready' => ['class' => 'bg-info-subtle text-info-emphasis', 'label' => __('Siap Diambil')],
                                            'preparing' => ['class' => 'bg-danger-subtle text-danger', 'label' => __('Diproses')],
                                            default => ['class' => 'bg-warning-subtle text-warning-emphasis', 'label' => __('Menunggu')],
                                        };
                                    @endphp
                                    <tr>
                                        <td>
                                            <div class="fw-semibold small text-dark font-monospace">{{ $order->order_number }}</div>
                                            <div class="text-muted" style="font-size: 11px;">{{ $order->created_at?->format('d/m/Y H:i') }}</div>
                                        </td>
                                        <td class="small">{{ $order->order?->customer_name ?? '—' }}</td>
                                        <td class="text-center small">{{ $order->items->sum('quantity') }}</td>
                                        <td class="text-end fw-semibold small" style="font-variant-numeric: tabular-nums;">
                                            Rp {{ number_format((float) $order->subtotal, 0, ',', '.') }}
                                        </td>
                                        <td class="text-center">
                                            <span class="badge {{ $badge['class'] }} rounded-pill" style="font-size: 10px;">{{ $badge['label'] }}</span>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <div class="ops-empty-state">
                        <div class="display-6 text-secondary mb-2"><i class="fa-solid fa-receipt"></i></div>
                        <h6 class="m-0 fw-semibold">{{ __('Belum ada pesanan terbaru') }}</h6>
                        <p class="text-muted small mb-0 mt-1">{{ __('Transaksi lunas pada outlet ini akan tampil di sini.') }}</p>
                    </div>
                @endif
            </section>
        </div>

        {{-- Right Column: Staff + Menu Availability + Staff Activity --}}
        <div class="col-lg-4">
            {{-- Ketersediaan Menu --}}
            <section class="ops-section-card p-3 p-md-4 mb-4">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <div>
                        <h5 class="ops-section-title">{{ __('Ketersediaan Menu') }}</h5>
                        <p class="ops-section-subtitle mb-0">{{ __(':avail dari :total produk sedang tersedia', ['avail' => $availableProducts, 'total' => $totalProducts]) }}</p>
                    </div>
                    <strong class="text-primary">{{ $availabilityPercent }}%</strong>
                </div>

                <div class="ops-progress mb-3">
                    <span style="width: {{ $availabilityPercent }}%;"></span>
                </div>

                @if ($unavailableProducts > 0)
                    <div class="small fw-semibold text-danger mb-2">
                        <i class="fa-solid fa-triangle-exclamation me-1"></i>
                        {{ __(':count produk nonaktif / habis', ['count' => $unavailableProducts]) }}
                    </div>
                    <div class="d-flex flex-column gap-2 mb-3">
                        @foreach ($unavailableProductsList as $product)
                            <div class="ops-list-item py-2 d-flex justify-content-between align-items-center gap-2">
                                <span class="small text-dark text-truncate">{{ $product->name }}</span>
                                <span class="badge bg-danger-subtle text-danger flex-shrink-0" style="font-size: 10px;">{{ __('Habis') }}</span>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="p-2 px-3 rounded-3 bg-success-subtle text-success small mb-3">
                        <i class="fa-solid fa-circle-check me-1"></i>
                        {{ __('Semua produk tersedia') }}
                    </div>
                @endif

                <a href="{{ route('tenant.products', ['outlet_id' => $outlet->id]) }}" class="btn btn-sm btn-outline-primary w-100 rounded-3 fw-semibold">
                    {{ __('Kelola Produk Outlet') }}
                </a>
            </section>

            {{-- Daftar Staf Outlet --}}
            <section class="ops-section-card p-3 p-md-4 mb-4">
                <div class="d-flex justify-content-between align-items-center mb-3">
                    <div>
                        <h5 class="ops-section-title">{{ __('Staf Outlet') }}</h5>
                        <p class="ops-section-subtitle mb-0">{{ __(':count orang ditugaskan', ['count' => $staff->count()]) }}</p>
                    </div>
                    <a href="{{ route('tenant.staff', ['outlet_id' => $outlet->id]) }}" class="btn btn-sm btn-light border rounded-pill px-2" style="font-size: 11px;">
                        {{ __('Lihat') }}
                    </a>
                </div>

                @if ($staff->isNotEmpty())
                    <div class="d-flex flex-column gap-2">
                        @foreach ($staff as $member)
                            @php
                                $isManager = in_array($member->role, ['outlet_manager', 'canteen_manager'], true);
                                $initials = mb_strtoupper(mb_substr(trim($member->name ?? 'P'), 0, 1));
                            @endphp
                            <div class="ops-list-item d-flex align-items-center justify-content-between gap-2 py-2">
                                <div class="d-flex align-items-center gap-2 min-w-0">
                                    <span class="rounded-circle d-inline-flex align-items-center justify-content-center fw-bold small flex-shrink-0 {{ $isManager ? 'bg-success-subtle text-success' : 'bg-warning-subtle text-warning-emphasis' }}" style="width: 32px; height: 32px;">
                                        {{ $initials }}
                                    </span>
                                    <div class="min-w-0">
                                        <div class="fw-semibold small text-dark text-truncate">{{ $member->name }}</div>
                                        <div class="text-muted" style="font-size: 10px;">
                                            {{ $isManager ? __('Kepala Operasional') : __('Pegawai Outlet') }}
                                        </div>
                                    </div>
                                </div>
                                <span class="badge {{ $member->is_active ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger' }} rounded-pill flex-shrink-0" style="font-size: 10px;">
                                    {{ $member->is_active ? __('Aktif') : __('Nonaktif') }}
                                </span>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="ops-empty-state py-3">
                        <p class="text-muted small mb-0">{{ __('Belum ada staf yang ditugaskan ke outlet ini.') }}</p>
                    </div>
                @endif
            </section>

            {{-- Aktivitas Pegawai Outlet --}}
            <section class="ops-section-card p-3 p-md-4">
                <div class="mb-3">
                    <h5 class="ops-section-title">{{ __('Aktivitas Pegawai') }}</h5>
                    <p class="ops-section-subtitle mb-0">{{ __('Log aktivitas terbaru staf pada outlet ini.') }}</p>
                </div>

                @if ($staffActivities->isNotEmpty())
                    <div class="d-flex flex-column gap-2">
                        @foreach ($staffActivities as $log)
                            <div class="ops-list-item py-2">
                                <div class="d-flex justify-content-between align-items-center gap-2">
                                    <span class="fw-semibold small text-dark text-truncate">{{ $log->user?->name ?? __('Pegawai') }}</span>
                                    <span class="text-muted flex-shrink-0" style="font-size: 10px;">{{ $log->created_at?->diffForHumans() }}</span>
                                </div>
                                <div class="text-muted mt-1" style="font-size: 11px;">
                                    {{ $log->description ?: $log->activity }}
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="ops-empty-state py-3">
                        <p class="text-muted small mb-0">{{ __('Belum ada aktivitas pegawai tercatat.') }}</p>
                    </div>
                @endif
            </section>
        </div>
    </div>
@endsection
