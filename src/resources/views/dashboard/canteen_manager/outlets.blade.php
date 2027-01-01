@extends('layouts.tenantdashboard')
@section('title', __('Daftar Outlet Kantin'))
@section('hide-default-header', true)

@section('tenant-dashboard-content')
    <section class="ops-hero ops-hero--canteen mb-4">
        <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
            <div>
                <div class="d-flex align-items-center gap-2 mb-2">
                    <span class="badge bg-success-subtle text-success rounded-pill px-3 py-1 fw-semibold">
                        <i class="fa-solid fa-store me-1"></i>
                        {{ __('Operasional Kantin') }}
                    </span>
                </div>
                <h3 class="fw-bold mb-1 text-dark">{{ __('Daftar Outlet') }}</h3>
                <p class="text-muted small mb-0">
                    {{ __('Seluruh outlet yang beroperasi di :name', ['name' => $canteen->name]) }}
                </p>
            </div>
            <a href="{{ route('dashboard.canteen_manager') }}" class="btn btn-sm btn-outline-secondary rounded-3 px-3 align-self-start">
                <i class="fa-solid fa-arrow-left me-1"></i>{{ __('Kembali ke Ringkasan') }}
            </a>
        </div>
    </section>

    {{-- Filter Bar --}}
    <section class="ops-section-card p-3 p-md-4 mb-4">
        <form method="GET" action="{{ route('canteen_manager.outlets') }}" class="row g-2 align-items-end">
            <div class="col-md-5">
                <label class="form-label small fw-medium mb-1">{{ __('Cari Outlet / Tenant') }}</label>
                <input
                    type="text"
                    name="search"
                    value="{{ $search }}"
                    class="form-control form-control-sm"
                    placeholder="{{ __('Nama outlet, kode, atau nama tenant...') }}"
                >
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-medium mb-1">{{ __('Status Outlet') }}</label>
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
                <a href="{{ route('canteen_manager.outlets') }}" class="btn btn-sm btn-outline-secondary rounded-3 px-3">
                    {{ __('Reset') }}
                </a>
            </div>
        </form>
    </section>

    {{-- Table --}}
    <section class="ops-section-card p-3 p-md-4">
        @if ($outlets->isEmpty())
            <div class="ops-empty-state">
                <div class="fs-2 text-muted opacity-50 mb-2"><i class="fa-solid fa-store-slash"></i></div>
                <h6 class="m-0 fw-semibold">{{ __('Tidak ada outlet ditemukan') }}</h6>
                <p class="text-muted small mb-0 mt-1">{{ __('Tidak ada outlet yang cocok dengan filter saat ini.') }}</p>
            </div>
        @else
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead class="table-light">
                        <tr>
                            <th>{{ __('Outlet') }}</th>
                            <th>{{ __('Tenant') }}</th>
                            <th class="text-center">{{ __('Pegawai Aktif') }}</th>
                            <th class="text-center">{{ __('Menu Tersedia') }}</th>
                            <th class="text-center">{{ __('Pesanan Hari Ini') }}</th>
                            <th class="text-end">{{ __('Omzet Hari Ini') }}</th>
                            <th class="text-center">{{ __('Status') }}</th>
                            <th class="text-end">{{ __('Aksi') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($outlets as $outlet)
                            @php
                                $stat = $todayStats->get($outlet->id);
                                $closing = $closings->get($outlet->id);
                                $activeCount = (int) ($stat->active_count ?? 0);
                                $completedCount = (int) ($stat->completed_count ?? 0);
                                $revenueToday = (float) ($stat->revenue_today ?? 0);

                                $payload = [
                                    'name' => $outlet->name,
                                    'code' => $outlet->code,
                                    'tenant_name' => $outlet->tenant?->name ?? '—',
                                    'location' => $outlet->location ?? '—',
                                    'phone' => $outlet->phone ?? '—',
                                    'email' => $outlet->email ?? '—',
                                    'description' => $outlet->description ?? '—',
                                    'is_active' => (bool) $outlet->is_active,
                                    'staff_count' => (int) $outlet->staff_count,
                                    'available_products_count' => (int) $outlet->available_products_count,
                                    'total_products_count' => (int) $outlet->total_products_count,
                                    'active_orders' => $activeCount,
                                    'completed_orders' => $completedCount,
                                    'revenue_today' => 'Rp '.number_format($revenueToday, 0, ',', '.'),
                                    'closing_status' => $closing ? __('Sudah Closing') : __('Belum Closing'),
                                ];
                            @endphp
                            <tr>
                                <td>
                                    <div class="fw-semibold text-dark">{{ $outlet->name }}</div>
                                    <div class="text-muted font-monospace" style="font-size: 11px;">{{ $outlet->code }}</div>
                                </td>
                                <td>{{ $outlet->tenant?->name ?? '—' }}</td>
                                <td class="text-center">{{ $outlet->staff_count }}</td>
                                <td class="text-center">{{ $outlet->available_products_count }} / {{ $outlet->total_products_count }}</td>
                                <td class="text-center">
                                    <span class="fw-semibold">{{ $activeCount + $completedCount }}</span>
                                    <span class="text-muted d-block" style="font-size: 11px;">
                                        {{ $activeCount }} {{ __('aktif') }}
                                    </span>
                                </td>
                                <td class="text-end fw-semibold" style="font-variant-numeric: tabular-nums;">
                                    Rp {{ number_format($revenueToday, 0, ',', '.') }}
                                </td>
                                <td class="text-center">
                                    @if (! $outlet->is_active)
                                        <span class="badge bg-secondary-subtle text-secondary rounded-pill px-2">{{ __('Nonaktif') }}</span>
                                    @elseif ($closing)
                                        <span class="badge bg-dark-subtle text-dark rounded-pill px-2">{{ __('Sudah Closing') }}</span>
                                    @else
                                        <span class="badge bg-success-subtle text-success rounded-pill px-2">{{ __('Aktif / Buka') }}</span>
                                    @endif
                                </td>
                                <td class="text-end">
                                    <button
                                        type="button"
                                        class="btn btn-sm btn-outline-primary rounded-3"
                                        data-bs-toggle="modal"
                                        data-bs-target="#outletDetailModal"
                                        data-outlet='@json($payload)'
                                    >
                                        <i class="fa-solid fa-eye me-1"></i>{{ __('Detail') }}
                                    </button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    {{-- Outlet Detail Modal --}}
    <div class="modal fade" id="outletDetailModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow">
                <div class="modal-header border-bottom">
                    <div>
                        <h5 class="modal-title fw-bold mb-0" id="modalOutletName">—</h5>
                        <div class="text-muted small font-monospace" id="modalOutletCode">—</div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Tutup') }}"></button>
                </div>
                <div class="modal-body small">
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <div class="p-2 rounded bg-light border">
                                <div class="text-muted" style="font-size: 11px;">{{ __('Omzet Hari Ini') }}</div>
                                <div class="fw-bold text-success" id="modalOutletRevenue">—</div>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="p-2 rounded bg-light border">
                                <div class="text-muted" style="font-size: 11px;">{{ __('Status Closing') }}</div>
                                <div class="fw-bold" id="modalOutletClosing">—</div>
                            </div>
                        </div>
                    </div>
                    <dl class="row mb-0 g-2">
                        <dt class="col-4 text-muted">{{ __('Tenant') }}</dt>
                        <dd class="col-8 mb-0" id="modalOutletTenant">—</dd>
                        <dt class="col-4 text-muted">{{ __('Lokasi Stand') }}</dt>
                        <dd class="col-8 mb-0" id="modalOutletLocation">—</dd>
                        <dt class="col-4 text-muted">{{ __('Telepon') }}</dt>
                        <dd class="col-8 mb-0" id="modalOutletPhone">—</dd>
                        <dt class="col-4 text-muted">{{ __('Email') }}</dt>
                        <dd class="col-8 mb-0" id="modalOutletEmail">—</dd>
                        <dt class="col-4 text-muted">{{ __('Pegawai Aktif') }}</dt>
                        <dd class="col-8 mb-0" id="modalOutletStaff">—</dd>
                        <dt class="col-4 text-muted">{{ __('Menu Tersedia') }}</dt>
                        <dd class="col-8 mb-0" id="modalOutletMenu">—</dd>
                        <dt class="col-4 text-muted">{{ __('Pesanan Hari Ini') }}</dt>
                        <dd class="col-8 mb-0" id="modalOutletOrders">—</dd>
                        <dt class="col-4 text-muted">{{ __('Deskripsi') }}</dt>
                        <dd class="col-8 mb-0" id="modalOutletDesc">—</dd>
                    </dl>
                </div>
                <div class="modal-footer border-top">
                    <button type="button" class="btn btn-sm btn-secondary rounded-3" data-bs-dismiss="modal">{{ __('Tutup') }}</button>
                </div>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const modal = document.getElementById('outletDetailModal');
            if (!modal) return;
            modal.addEventListener('show.bs.modal', (event) => {
                const trigger = event.relatedTarget;
                if (!trigger) return;
                const data = JSON.parse(trigger.getAttribute('data-outlet') || '{}');
                document.getElementById('modalOutletName').textContent = data.name || '—';
                document.getElementById('modalOutletCode').textContent = data.code || '—';
                document.getElementById('modalOutletRevenue').textContent = data.revenue_today || '—';
                document.getElementById('modalOutletClosing').textContent = data.closing_status || '—';
                document.getElementById('modalOutletTenant').textContent = data.tenant_name || '—';
                document.getElementById('modalOutletLocation').textContent = data.location || '—';
                document.getElementById('modalOutletPhone').textContent = data.phone || '—';
                document.getElementById('modalOutletEmail').textContent = data.email || '—';
                document.getElementById('modalOutletStaff').textContent = `${data.staff_count ?? 0} orang`;
                document.getElementById('modalOutletMenu').textContent = `${data.available_products_count ?? 0} / ${data.total_products_count ?? 0}`;
                document.getElementById('modalOutletOrders').textContent = `${data.active_orders ?? 0} aktif · ${data.completed_orders ?? 0} selesai`;
                document.getElementById('modalOutletDesc').textContent = data.description || '—';
            });
        });
    </script>
@endsection
