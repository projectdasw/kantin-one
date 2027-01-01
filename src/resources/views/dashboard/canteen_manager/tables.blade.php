@extends('layouts.tenantdashboard')
@section('title', __('Manajemen Meja Kantin'))
@section('hide-default-header', true)

@section('tenant-dashboard-content')
    <section class="ops-hero ops-hero--canteen mb-4">
        <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
            <div>
                <div class="d-flex align-items-center gap-2 mb-2">
                    <span class="badge bg-success-subtle text-success rounded-pill px-3 py-1 fw-semibold">
                        <i class="fa-solid fa-chair me-1"></i>
                        {{ __('Operasional Kantin') }}
                    </span>
                </div>
                <h3 class="fw-bold mb-1 text-dark">{{ __('Manajemen Meja') }}</h3>
                <p class="text-muted small mb-0">
                    {{ __('Kelola ketersediaan meja di :name', ['name' => $canteen->name]) }}
                </p>
            </div>
            <a href="{{ route('dashboard.canteen_manager') }}" class="btn btn-sm btn-outline-secondary rounded-3 px-3 align-self-start">
                <i class="fa-solid fa-arrow-left me-1"></i>{{ __('Kembali ke Ringkasan') }}
            </a>
        </div>
    </section>

    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show py-2 small mb-4" role="alert">
            <i class="fa-solid fa-circle-check me-1"></i>{{ session('success') }}
            <button type="button" class="btn-close py-2" data-bs-dismiss="alert" aria-label="{{ __('Tutup') }}"></button>
        </div>
    @endif

    {{-- Summary KPIs --}}
    <div class="row row-cols-2 row-cols-md-4 g-3 mb-4">
        <div class="col">
            <div class="ops-kpi-card d-flex align-items-start gap-3">
                <span class="ops-kpi-icon bg-primary-subtle text-primary">
                    <i class="fa-solid fa-chair"></i>
                </span>
                <div>
                    <div class="ops-kpi-label">{{ __('Total Meja') }}</div>
                    <div class="ops-kpi-value">{{ $totalTablesCount }}</div>
                </div>
            </div>
        </div>
        <div class="col">
            <div class="ops-kpi-card d-flex align-items-start gap-3">
                <span class="ops-kpi-icon bg-success-subtle text-success">
                    <i class="fa-solid fa-circle-check"></i>
                </span>
                <div>
                    <div class="ops-kpi-label">{{ __('Meja Aktif') }}</div>
                    <div class="ops-kpi-value text-success">{{ $activeTablesCount }}</div>
                </div>
            </div>
        </div>
        <div class="col">
            <div class="ops-kpi-card d-flex align-items-start gap-3">
                <span class="ops-kpi-icon bg-secondary-subtle text-secondary">
                    <i class="fa-solid fa-ban"></i>
                </span>
                <div>
                    <div class="ops-kpi-label">{{ __('Meja Nonaktif') }}</div>
                    <div class="ops-kpi-value text-secondary">{{ $inactiveTablesCount }}</div>
                </div>
            </div>
        </div>
        <div class="col">
            <div class="ops-kpi-card d-flex align-items-start gap-3">
                <span class="ops-kpi-icon bg-info-subtle text-info-emphasis">
                    <i class="fa-solid fa-users"></i>
                </span>
                <div>
                    <div class="ops-kpi-label">{{ __('Kapasitas Aktif') }}</div>
                    <div class="ops-kpi-value">{{ $totalCapacity }}</div>
                    <div class="ops-kpi-meta">{{ __('kursi tersedia') }}</div>
                </div>
            </div>
        </div>
    </div>

    {{-- Filter Bar --}}
    <section class="ops-section-card p-3 p-md-4 mb-4">
        <form method="GET" action="{{ route('canteen_manager.tables') }}" class="row g-2 align-items-end">
            <div class="col-md-5">
                <label class="form-label small fw-medium mb-1">{{ __('Cari Meja') }}</label>
                <input
                    type="text"
                    name="search"
                    value="{{ $search }}"
                    class="form-control form-control-sm"
                    placeholder="{{ __('Nama atau nomor meja...') }}"
                >
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-medium mb-1">{{ __('Status') }}</label>
                <select name="status" class="form-select form-select-sm">
                    <option value="all" @selected($status === 'all')>{{ __('Semua Status') }}</option>
                    <option value="active" @selected($status === 'active')>{{ __('Aktif') }}</option>
                    <option value="inactive" @selected($status === 'inactive')>{{ __('Nonaktif') }}</option>
                </select>
            </div>
            <div class="col-md-4 d-flex gap-2">
                <button type="submit" class="btn btn-sm btn-success rounded-3 px-3 fw-semibold">
                    <i class="fa-solid fa-magnifying-glass me-1"></i>{{ __('Filter') }}
                </button>
                <a href="{{ route('canteen_manager.tables') }}" class="btn btn-sm btn-outline-secondary rounded-3 px-3">
                    {{ __('Reset') }}
                </a>
            </div>
        </form>
    </section>

    {{-- Tables List --}}
    <section class="ops-section-card p-3 p-md-4">
        @if ($tables->isEmpty())
            <div class="ops-empty-state">
                <div class="fs-2 text-muted opacity-50 mb-2"><i class="fa-solid fa-chair"></i></div>
                <h6 class="m-0 fw-semibold">{{ __('Tidak ada meja ditemukan') }}</h6>
                <p class="text-muted small mb-0 mt-1">{{ __('Belum ada meja yang cocok dengan filter di kantin ini.') }}</p>
            </div>
        @else
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead class="table-light">
                        <tr>
                            <th>{{ __('Nomor') }}</th>
                            <th>{{ __('Nama Meja') }}</th>
                            <th>{{ __('Lantai') }}</th>
                            <th class="text-center">{{ __('Kapasitas') }}</th>
                            <th class="text-center">{{ __('Pesanan Hari Ini') }}</th>
                            <th class="text-center">{{ __('Status') }}</th>
                            <th class="text-end">{{ __('Aksi') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($tables as $table)
                            @php
                                $usage = (int) ($todayUsage[$table->id] ?? 0);
                            @endphp
                            <tr>
                                <td class="fw-semibold font-monospace">{{ $table->table_number }}</td>
                                <td class="fw-medium">{{ $table->name }}</td>
                                <td class="text-muted">{{ $table->floor?->name ?? $canteen->floor?->name ?? '—' }}</td>
                                <td class="text-center">{{ $table->capacity }} {{ __('kursi') }}</td>
                                <td class="text-center">{{ $usage }}</td>
                                <td class="text-center">
                                    @if ($table->is_active)
                                        <span class="badge bg-success-subtle text-success rounded-pill px-2">{{ __('Aktif') }}</span>
                                    @else
                                        <span class="badge bg-secondary-subtle text-secondary rounded-pill px-2">{{ __('Nonaktif') }}</span>
                                    @endif
                                </td>
                                <td class="text-end">
                                    <form method="POST" action="{{ route('canteen_manager.tables.toggle-status', $table) }}" class="d-inline">
                                        @csrf
                                        @if ($table->is_active)
                                            <button type="submit" class="btn btn-sm btn-outline-danger rounded-3">
                                                <i class="fa-solid fa-ban me-1"></i>{{ __('Nonaktifkan') }}
                                            </button>
                                        @else
                                            <button type="submit" class="btn btn-sm btn-outline-success rounded-3">
                                                <i class="fa-solid fa-check me-1"></i>{{ __('Aktifkan') }}
                                            </button>
                                        @endif
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>
@endsection
