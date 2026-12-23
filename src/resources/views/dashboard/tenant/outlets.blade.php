@extends('layouts.tenantdashboard')
@section('title', __('Daftar Outlet'))
@section('hide-default-header', true)

@section('tenant-dashboard-content')
    <section class="ops-hero ops-hero--tenant mb-4">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
            <div>
                <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                    <span class="badge bg-primary-subtle text-primary rounded-pill px-3 py-1 fw-semibold">
                        <i class="fa-solid fa-store me-1"></i>
                        {{ __('Monitoring Outlet') }}
                    </span>
                    <span class="text-muted small">
                        <i class="fa-regular fa-calendar me-1"></i>
                        {{ \Illuminate\Support\Carbon::parse($today)->translatedFormat('d F Y') }}
                    </span>
                </div>
                <h3 class="fw-bold mb-1 text-dark">{{ __('Daftar Outlet') }}</h3>
                <p class="mb-0 text-muted small">
                    {{ __('Pantau seluruh outlet milik :name beserta staf, menu, omzet, dan status closing.', ['name' => $tenant?->name ?? __('Tenant')]) }}
                </p>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <a href="{{ route('dashboard.tenant') }}" class="btn btn-sm btn-outline-secondary rounded-3 px-3 py-2 fw-semibold">
                    <i class="fa-solid fa-arrow-left me-1"></i>
                    {{ __('Kembali ke Ringkasan') }}
                </a>
            </div>
        </div>
    </section>

    <section class="ops-section-card p-3 p-md-4">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
            <div>
                <h5 class="ops-section-title">{{ __('Semua Outlet') }} ({{ $outlets->count() }})</h5>
                <p class="ops-section-subtitle">{{ __('Data operasional per hari ini') }} · {{ \Illuminate\Support\Carbon::parse($today)->translatedFormat('d F Y') }}</p>
            </div>

            <form method="GET" action="{{ route('tenant.outlets') }}" class="d-flex flex-wrap gap-2">
                <div class="input-group input-group-sm" style="width: 220px;">
                    <span class="input-group-text bg-white border-end-0 text-muted"><i class="fa-solid fa-magnifying-glass"></i></span>
                    <input type="search" name="search" value="{{ $search }}" class="form-control border-start-0" placeholder="{{ __('Cari nama / kode outlet...') }}">
                </div>
                <select name="status" class="form-select form-select-sm" style="width: 140px;" onchange="this.form.submit()">
                    <option value="all" @selected($status === 'all')>{{ __('Semua Status') }}</option>
                    <option value="active" @selected($status === 'active')>{{ __('Aktif') }}</option>
                    <option value="inactive" @selected($status === 'inactive')>{{ __('Nonaktif') }}</option>
                </select>
                <button type="submit" class="btn btn-sm btn-primary">{{ __('Filter') }}</button>
                @if ($search !== '' || $status !== 'all')
                    <a href="{{ route('tenant.outlets') }}" class="btn btn-sm btn-outline-secondary">{{ __('Reset') }}</a>
                @endif
            </form>
        </div>

        @if ($outlets->isNotEmpty())
            <div class="row row-cols-1 row-cols-md-2 row-cols-xl-3 g-3">
                @foreach ($outlets as $outlet)
                    @php
                        $stat = $todayStats->get($outlet->id);
                        $closing = $closings->get($outlet->id);
                    @endphp
                    <div class="col">
                        <div class="border rounded-4 p-3 h-100 d-flex flex-column bg-white">
                            <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                <div class="min-w-0">
                                    <div class="fw-bold text-dark text-truncate">{{ $outlet->name }}</div>
                                    <div class="text-muted small">{{ $outlet->code }}</div>
                                </div>
                                <span class="badge {{ $outlet->is_active ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' }} rounded-pill flex-shrink-0">
                                    {{ $outlet->is_active ? __('Aktif') : __('Nonaktif') }}
                                </span>
                            </div>

                            <div class="small text-muted mb-3">
                                <i class="fa-solid fa-location-dot me-1"></i>
                                {{ $outlet->canteen?->name ?? __('Belum ditempatkan di kantin') }}
                            </div>

                            <div class="row g-2 text-center mb-3">
                                <div class="col-4">
                                    <div class="bg-light rounded-3 py-2 px-1">
                                        <div class="fw-bold text-dark">{{ $outlet->staff_count }}</div>
                                        <div class="text-muted" style="font-size: 11px;">{{ __('Staf Aktif') }}</div>
                                    </div>
                                </div>
                                <div class="col-4">
                                    <div class="bg-light rounded-3 py-2 px-1">
                                        <div class="fw-bold text-dark">{{ $outlet->available_products_count }}/{{ $outlet->total_products_count }}</div>
                                        <div class="text-muted" style="font-size: 11px;">{{ __('Menu') }}</div>
                                    </div>
                                </div>
                                <div class="col-4">
                                    <div class="bg-light rounded-3 py-2 px-1">
                                        <div class="fw-bold text-dark">{{ (int) ($stat->active_count ?? 0) }}</div>
                                        <div class="text-muted" style="font-size: 11px;">{{ __('Antrian') }}</div>
                                    </div>
                                </div>
                            </div>

                            <div class="d-flex justify-content-between align-items-center py-2 border-top border-bottom mb-3 small">
                                <span class="text-muted">{{ __('Omzet Hari Ini') }}</span>
                                <strong class="text-success" style="font-variant-numeric: tabular-nums;">
                                    Rp {{ number_format((float) ($stat->revenue_today ?? 0), 0, ',', '.') }}
                                </strong>
                            </div>

                            <div class="d-flex justify-content-between align-items-center mb-3 small">
                                <span class="text-muted">{{ __('Status Closing') }}</span>
                                @if ($closing)
                                    <span class="badge bg-success-subtle text-success rounded-pill"><i class="fa-solid fa-lock me-1"></i>{{ __('Sudah Tutup') }}</span>
                                @else
                                    <span class="badge bg-light text-muted border rounded-pill">{{ __('Belum Tutup') }}</span>
                                @endif
                            </div>

                            <div class="d-flex gap-2 mt-auto">
                                <a href="{{ route('tenant.staff', ['outlet_id' => $outlet->id]) }}" class="btn btn-sm btn-light border flex-fill">
                                    <i class="fa-solid fa-users me-1"></i>{{ __('Staf') }}
                                </a>
                                <a href="{{ route('tenant.products', ['outlet_id' => $outlet->id]) }}" class="btn btn-sm btn-light border flex-fill">
                                    <i class="fa-solid fa-cubes-stacked me-1"></i>{{ __('Produk') }}
                                </a>
                                <a href="{{ route('tenant.sales', ['outlet_id' => $outlet->id, 'date' => $today]) }}" class="btn btn-sm btn-outline-success flex-fill">
                                    <i class="fa-solid fa-chart-line me-1"></i>{{ __('Omzet') }}
                                </a>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @else
            <div class="ops-empty-state">
                <div class="display-6 text-secondary mb-2"><i class="fa-solid fa-store-slash"></i></div>
                <h6 class="m-0 fw-semibold">{{ __('Tidak ada outlet ditemukan') }}</h6>
                <p class="text-muted small mb-0 mt-1">{{ __('Coba ubah filter pencarian Anda.') }}</p>
            </div>
        @endif
    </section>
@endsection
