@extends('layouts.tenantdashboard')
@section('title', __('Penjualan & Closing'))
@section('hide-default-header', true)

@section('tenant-dashboard-content')
    @php
        $role = auth()->user()?->role ?? '';
        $homeRoute = match ($role) {
            'tenant' => route('dashboard.tenant'),
            'outlet_manager', 'canteen_manager' => route('dashboard.outlet_manager'),
            'tenant_employee' => route('dashboard.employee'),
            default => route('dashboard.tenant'),
        };
        $heroClass = match ($role) {
            'tenant' => 'ops-hero--tenant',
            'outlet_manager', 'canteen_manager' => 'ops-hero--manager',
            'tenant_employee' => 'ops-hero--employee',
            default => 'ops-hero--manager',
        };
        $hasActiveFilter = $search !== '' || $selectedOutletId !== '' || $filter !== 'all';
        $formattedDate = \Illuminate\Support\Carbon::parse($selectedDate)->translatedFormat('l, d F Y');
    @endphp

    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show rounded-4 border-0 shadow-sm mb-3" role="alert">
            <i class="fa-solid fa-circle-check me-2"></i>
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if (session('warning'))
        <div class="alert alert-warning alert-dismissible fade show rounded-4 border-0 shadow-sm mb-3" role="alert">
            <i class="fa-solid fa-triangle-exclamation me-2"></i>
            {{ session('warning') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if (session('error'))
        <div class="alert alert-danger alert-dismissible fade show rounded-4 border-0 shadow-sm mb-3" role="alert">
            <i class="fa-solid fa-circle-xmark me-2"></i>
            {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger rounded-4 border-0 shadow-sm mb-3" role="alert">
            <ul class="mb-0 ps-3 small">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    {{-- Unified Clean Header --}}
    <section class="ops-hero {{ $heroClass }} mb-4">
        <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3">
            <div>
                <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                    <span class="badge bg-success-subtle text-success rounded-pill px-3 py-1 fw-semibold">
                        <i class="fa-solid fa-chart-line me-1"></i>
                        {{ __('Penjualan & Closing') }}
                    </span>
                    @if ($allOutletsClosed)
                        <span class="badge bg-light text-success border border-success-subtle rounded-pill px-3 py-1 fw-semibold">
                            <i class="fa-solid fa-lock me-1"></i>
                            {{ __('Sudah Ditutup') }}
                        </span>
                    @elseif ($pendingOrders > 0)
                        <span class="badge bg-warning-subtle text-warning-emphasis rounded-pill px-3 py-1 fw-semibold">
                            <i class="fa-solid fa-clock me-1"></i>
                            {{ __(':count pesanan belum selesai', ['count' => $pendingOrders]) }}
                        </span>
                    @else
                        <span class="badge bg-primary-subtle text-primary rounded-pill px-3 py-1 fw-semibold">
                            <i class="fa-solid fa-clipboard-check me-1"></i>
                            {{ __('Siap Diverifikasi') }}
                        </span>
                    @endif
                </div>

                <h3 class="fw-bold mb-1 text-dark">{{ __('Laporan Penjualan Harian') }}</h3>
                <p class="mb-0 text-muted small">
                    <i class="fa-regular fa-calendar me-1"></i>
                    {{ $formattedDate }}
                </p>

                <div class="d-flex flex-wrap gap-2 mt-3">
                    <a href="{{ $homeRoute }}" class="btn btn-sm btn-outline-secondary rounded-3 px-3 fw-semibold">
                        <i class="fa-solid fa-arrow-left me-1"></i>
                        {{ __('Kembali ke Dashboard') }}
                    </a>
                    @if (! $allOutletsClosed)
                        <a href="#closing-section" class="btn btn-sm btn-success rounded-3 px-3 fw-semibold">
                            <i class="fa-solid fa-shop-lock me-1"></i>
                            {{ __('Verifikasi & Closing') }}
                        </a>
                    @endif
                </div>
            </div>

            <div class="ops-hero-metric text-lg-end">
                <div class="small text-muted fw-medium mb-1">{{ __('Total Penjualan Selesai') }}</div>
                <div class="fs-2 fw-bold text-success" style="font-variant-numeric: tabular-nums;">
                    Rp {{ number_format($totalSales, 0, ',', '.') }}
                </div>
                <div class="text-muted mt-1" style="font-size: 11px;">
                    {{ __(':completed transaksi selesai · rata-rata Rp :avg', [
                        'completed' => $completedOrders,
                        'avg' => number_format($averageSales, 0, ',', '.'),
                    ]) }}
                </div>
            </div>
        </div>
    </section>

    {{-- KPI Row --}}
    <div class="row row-cols-1 row-cols-sm-3 g-3 mb-4">
        <div class="col">
            <div class="ops-kpi-card d-flex align-items-center gap-3">
                <span class="ops-kpi-icon bg-success-subtle text-success">
                    <i class="fa-solid fa-receipt"></i>
                </span>
                <div>
                    <div class="ops-kpi-label">{{ __('Transaksi Selesai') }}</div>
                    <div class="ops-kpi-value">{{ $completedOrders }}</div>
                    <div class="ops-kpi-meta">{{ __('Sudah lunas dan diambil') }}</div>
                </div>
            </div>
        </div>

        <div class="col">
            <div class="ops-kpi-card d-flex align-items-center gap-3">
                <span class="ops-kpi-icon bg-warning-subtle text-warning-emphasis">
                    <i class="fa-solid fa-clock"></i>
                </span>
                <div>
                    <div class="ops-kpi-label">{{ __('Pesanan Belum Selesai') }}</div>
                    <div class="ops-kpi-value {{ $pendingOrders > 0 ? 'text-warning-emphasis' : '' }}">{{ $pendingOrders }}</div>
                    <div class="ops-kpi-meta">{{ __('Harus selesai sebelum closing') }}</div>
                </div>
            </div>
        </div>

        <div class="col">
            <div class="ops-kpi-card d-flex align-items-center gap-3">
                <span class="ops-kpi-icon bg-primary-subtle text-primary">
                    <i class="fa-solid fa-chart-simple"></i>
                </span>
                <div>
                    <div class="ops-kpi-label">{{ __('Rata-rata Transaksi') }}</div>
                    <div class="ops-kpi-value fs-4">Rp {{ number_format($averageSales, 0, ',', '.') }}</div>
                    <div class="ops-kpi-meta">{{ __('Per transaksi selesai') }}</div>
                </div>
            </div>
        </div>
    </div>

    {{-- Transactions Section --}}
    <section class="ops-section-card p-3 p-md-4 mb-4">
        <div class="mb-3">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-3">
                <div>
                    <h5 class="ops-section-title">{{ __('Daftar Transaksi') }}</h5>
                    <p class="ops-section-subtitle">{{ __('Periksa seluruh transaksi lunas pada periode yang dipilih.') }}</p>
                </div>

                {{-- Quick Status Filter Pills --}}
                <div class="d-flex flex-wrap gap-1 ops-filter-bar">
                    <a
                        href="{{ route('tenant.sales', array_filter(['date' => $selectedDate, 'outlet_id' => $selectedOutletId, 'search' => $search, 'filter' => 'all'])) }}"
                        class="btn btn-sm {{ $filter === 'all' ? 'btn-dark' : 'btn-light border text-muted' }}"
                    >{{ __('Semua') }}</a>
                    <a
                        href="{{ route('tenant.sales', array_filter(['date' => $selectedDate, 'outlet_id' => $selectedOutletId, 'search' => $search, 'filter' => 'completed'])) }}"
                        class="btn btn-sm {{ $filter === 'completed' ? 'btn-success' : 'btn-light border text-muted' }}"
                    >{{ __('Selesai') }}</a>
                    <a
                        href="{{ route('tenant.sales', array_filter(['date' => $selectedDate, 'outlet_id' => $selectedOutletId, 'search' => $search, 'filter' => 'pending'])) }}"
                        class="btn btn-sm {{ $filter === 'pending' ? 'btn-warning text-dark' : 'btn-light border text-muted' }}"
                    >{{ __('Belum Selesai') }}</a>
                </div>
            </div>

            <form method="GET" action="{{ route('tenant.sales') }}" class="row g-2 align-items-center bg-light-subtle border rounded-3 p-2">
                <input type="hidden" name="filter" value="{{ $filter }}">

                <div class="col-6 col-md-3 col-xl-2">
                    <input
                        type="date"
                        name="date"
                        value="{{ $selectedDate }}"
                        class="form-control form-control-sm"
                        onchange="this.form.submit()"
                    >
                </div>

                @if ($outlets->count() > 1)
                    <div class="col-6 col-md-3 col-xl-3">
                        <select name="outlet_id" class="form-select form-select-sm" onchange="this.form.submit()">
                            <option value="">{{ __('Semua Outlet') }}</option>
                            @foreach ($outlets as $outlet)
                                <option value="{{ $outlet->id }}" @selected($selectedOutletId === $outlet->id)>
                                    {{ $outlet->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                @endif

                <div class="col-12 col-md">
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-white border-end-0 text-muted">
                            <i class="fa-solid fa-magnifying-glass"></i>
                        </span>
                        <input
                            type="search"
                            name="search"
                            value="{{ $search }}"
                            class="form-control border-start-0"
                            placeholder="{{ __('Cari kode pesanan atau nama pelanggan...') }}"
                        >
                    </div>
                </div>

                <div class="col-auto d-flex gap-1">
                    <button type="submit" class="btn btn-sm btn-success px-3">{{ __('Filter') }}</button>
                    @if ($hasActiveFilter)
                        <a href="{{ route('tenant.sales', ['date' => $selectedDate]) }}" class="btn btn-sm btn-outline-secondary" title="{{ __('Reset') }}">
                            <i class="fa-solid fa-rotate-left"></i>
                        </a>
                    @endif
                </div>
            </form>
        </div>

        @if ($transactions->count() > 0)
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>{{ __('No. Pesanan') }}</th>
                            @if ($outlets->count() > 1)
                                <th>{{ __('Outlet') }}</th>
                            @endif
                            <th>{{ __('Pelanggan') }}</th>
                            <th>{{ __('Waktu') }}</th>
                            <th class="text-center">{{ __('Item') }}</th>
                            <th class="text-end">{{ __('Total') }}</th>
                            <th class="text-center">{{ __('Status') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($transactions as $trx)
                            @php
                                $statusBadge = match ($trx->status) {
                                    'completed' => ['class' => 'bg-success-subtle text-success', 'label' => __('Selesai')],
                                    'ready' => ['class' => 'bg-info-subtle text-info-emphasis', 'label' => __('Siap Diambil')],
                                    'preparing' => ['class' => 'bg-danger-subtle text-danger', 'label' => __('Diproses')],
                                    default => ['class' => 'bg-warning-subtle text-warning-emphasis', 'label' => __('Menunggu')],
                                };
                            @endphp
                            <tr>
                                <td>
                                    <div class="fw-semibold text-dark">{{ $trx->order_number }}</div>
                                    <div class="text-muted" style="font-size: 11px;">
                                        {{ __('Kode Ambil') }}: <span class="font-monospace">{{ $trx->pickup_code }}</span>
                                    </div>
                                </td>
                                @if ($outlets->count() > 1)
                                    <td class="small fw-medium text-dark">{{ $trx->outlet?->name ?? '—' }}</td>
                                @endif
                                <td>{{ $trx->order?->customer_name ?? '—' }}</td>
                                <td class="small text-muted">{{ $trx->created_at?->format('H:i') }}</td>
                                <td class="text-center">{{ $trx->items->sum('quantity') }}</td>
                                <td class="text-end fw-semibold text-dark" style="font-variant-numeric: tabular-nums;">
                                    Rp {{ number_format((float) $trx->subtotal, 0, ',', '.') }}
                                </td>
                                <td class="text-center">
                                    <span class="badge {{ $statusBadge['class'] }} rounded-pill px-2 py-1">{{ $statusBadge['label'] }}</span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="d-flex flex-column flex-sm-row justify-content-between align-items-center gap-2 mt-3 pt-2 border-top">
                <span class="small text-muted">
                    {{ __('Menampilkan :from–:to dari :total transaksi', [
                        'from' => $transactions->firstItem(),
                        'to' => $transactions->lastItem(),
                        'total' => $transactions->total(),
                    ]) }}
                </span>
                <div>
                    {{ $transactions->links('pagination::bootstrap-5') }}
                </div>
            </div>
        @else
            <div class="ops-empty-state">
                <div class="display-6 text-secondary mb-2">
                    <i class="fa-solid fa-receipt"></i>
                </div>
                <h6 class="m-0 fw-semibold text-dark">{{ __('Tidak ada transaksi ditemukan') }}</h6>
                <p class="text-muted small mb-0 mt-1">{{ __('Belum ada transaksi lunas yang sesuai dengan tanggal atau filter yang dipilih.') }}</p>
            </div>
        @endif
    </section>

    {{-- Verification & Closing Card --}}
    <section id="closing-section" class="ops-section-card p-3 p-md-4">
        <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2 mb-3">
            <div class="d-flex align-items-center gap-3">
                <span class="ops-kpi-icon {{ $allOutletsClosed ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger' }}">
                    <i class="fa-solid {{ $allOutletsClosed ? 'fa-circle-check' : 'fa-shop-lock' }}"></i>
                </span>
                <div>
                    <h5 class="ops-section-title">{{ __('Verifikasi & Tutup Penjualan') }}</h5>
                    <p class="ops-section-subtitle">{{ __('Pastikan seluruh pesanan telah selesai dan total omzet sudah sesuai sebelum closing.') }}</p>
                </div>
            </div>
            @if ($allOutletsClosed)
                <span class="badge bg-success-subtle text-success rounded-pill px-3 py-2 fw-semibold">
                    <i class="fa-solid fa-lock me-1"></i>
                    {{ __('Sudah Ditutup') }}
                </span>
            @endif
        </div>

        <div class="row g-3 mb-3">
            <div class="col-md-6">
                <div class="p-3 rounded-3 bg-light border d-flex justify-content-between align-items-center">
                    <span class="small text-muted fw-medium">{{ __('Total Transaksi Selesai') }}</span>
                    <strong class="fs-5 text-dark" style="font-variant-numeric: tabular-nums;">{{ $completedOrders }} {{ __('Transaksi') }}</strong>
                </div>
            </div>
            <div class="col-md-6">
                <div class="p-3 rounded-3 bg-success-subtle border border-success-subtle d-flex justify-content-between align-items-center">
                    <span class="small text-success fw-medium">{{ __('Total Penjualan Terverifikasi') }}</span>
                    <strong class="fs-5 text-success" style="font-variant-numeric: tabular-nums;">Rp {{ number_format($totalSales, 0, ',', '.') }}</strong>
                </div>
            </div>
        </div>

        @if ($closings->isNotEmpty())
            <div class="mb-3">
                <div class="small fw-semibold text-muted mb-2">{{ __('Riwayat Penutupan Periode Ini') }}</div>
                <div class="d-flex flex-column gap-2">
                    @foreach ($closings as $closing)
                        <div class="ops-list-item d-flex justify-content-between align-items-center flex-wrap gap-2 py-2">
                            <div>
                                <strong class="text-dark small">{{ $closing->outlet?->name ?? __('Outlet') }}</strong>
                                <span class="text-muted ms-2" style="font-size: 11px;">
                                    {{ __('Ditutup oleh :name pada :time', [
                                        'name' => $closing->closedBy?->name ?? '—',
                                        'time' => $closing->closed_at?->format('d/m/Y H:i') ?? '—',
                                    ]) }}
                                </span>
                                @if ($closing->notes)
                                    <div class="text-muted fst-italic small mt-1">{{ $closing->notes }}</div>
                                @endif
                            </div>
                            <span class="badge bg-success-subtle text-success rounded-pill px-3 py-1" style="font-variant-numeric: tabular-nums;">
                                {{ $closing->completed_orders }} {{ __('Transaksi') }} · Rp {{ number_format((float) $closing->total_sales, 0, ',', '.') }}
                            </span>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        @if ($allOutletsClosed)
            <div class="p-3 rounded-3 bg-success-subtle text-success text-center small fw-medium">
                <i class="fa-solid fa-lock me-1"></i>
                {{ __('Penjualan harian pada periode ini sudah diverifikasi dan ditutup.') }}
            </div>
        @else
            @if ($pendingOrders > 0)
                <div class="p-3 rounded-3 bg-warning-subtle text-warning-emphasis text-center small fw-medium mb-3">
                    <i class="fa-solid fa-circle-exclamation me-1"></i>
                    {{ __('Tidak dapat melakukan closing karena masih terdapat :count pesanan belum selesai pada periode ini.', ['count' => $pendingOrders]) }}
                </div>
            @endif

            <form method="POST" action="{{ route('tenant.sales.close') }}" class="border-top pt-3">
                @csrf
                <input type="hidden" name="closing_date" value="{{ $selectedDate }}">
                @if ($selectedOutletId !== '')
                    <input type="hidden" name="outlet_id" value="{{ $selectedOutletId }}">
                @endif

                <div class="mb-3">
                    <label for="closingNotes" class="form-label small fw-semibold text-dark">
                        {{ __('Catatan Penutupan (Opsional)') }}
                    </label>
                    <textarea
                        id="closingNotes"
                        name="notes"
                        rows="2"
                        class="form-control form-control-sm rounded-3"
                        placeholder="{{ __('Tambahkan catatan jika diperlukan...') }}"
                        @disabled($pendingOrders > 0)
                    >{{ old('notes') }}</textarea>
                </div>

                <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
                    <div class="form-check form-switch m-0">
                        <input
                            class="form-check-input"
                            type="checkbox"
                            role="switch"
                            id="confirmVerification"
                            name="confirm_verification"
                            value="1"
                            @disabled($pendingOrders > 0)
                        >
                        <label class="form-check-label small fw-medium text-dark" for="confirmVerification">
                            {{ __('Saya telah memeriksa dan memastikan bahwa total penjualan outlet sudah sesuai.') }}
                        </label>
                    </div>

                    <button
                        type="submit"
                        class="btn btn-success rounded-3 px-4 fw-semibold flex-shrink-0"
                        id="closeSalesSubmit"
                        @disabled($pendingOrders > 0)
                    >
                        <i class="fa-solid fa-shop-lock me-1"></i>
                        <span>{{ __('Verifikasi & Tutup Penjualan') }}</span>
                    </button>
                </div>
            </form>
        @endif
    </section>
@endsection
