@extends('layouts.tenantdashboard')
@section('title', __('Pegawai & Staf'))
@section('hide-default-header', true)

@section('tenant-dashboard-content')
    <section class="ops-hero ops-hero--tenant mb-4">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
            <div>
                <span class="badge bg-primary-subtle text-primary rounded-pill px-3 py-1 fw-semibold mb-2">
                    <i class="fa-solid fa-users me-1"></i>
                    {{ __('Monitoring Outlet') }}
                </span>
                <h3 class="fw-bold mb-1 text-dark">{{ __('Pegawai & Staf Outlet') }}</h3>
                <p class="mb-0 text-muted small">
                    {{ __('Pantau seluruh Kepala Operasional dan Pegawai yang bertugas di outlet milik Anda.') }}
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

    {{-- KPI Row --}}
    <div class="row row-cols-2 row-cols-lg-4 g-3 mb-4">
        <div class="col">
            <div class="ops-kpi-card d-flex align-items-center gap-3">
                <span class="ops-kpi-icon bg-primary-subtle text-primary">
                    <i class="fa-solid fa-users"></i>
                </span>
                <div>
                    <div class="ops-kpi-label">{{ __('Total Staf') }}</div>
                    <div class="ops-kpi-value">{{ $totalStaff }}</div>
                </div>
            </div>
        </div>

        <div class="col">
            <div class="ops-kpi-card d-flex align-items-center gap-3">
                <span class="ops-kpi-icon bg-success-subtle text-success">
                    <i class="fa-solid fa-user-tie"></i>
                </span>
                <div>
                    <div class="ops-kpi-label">{{ __('Kepala Operasional') }}</div>
                    <div class="ops-kpi-value">{{ $managerCount }}</div>
                </div>
            </div>
        </div>

        <div class="col">
            <div class="ops-kpi-card d-flex align-items-center gap-3">
                <span class="ops-kpi-icon bg-warning-subtle text-warning-emphasis">
                    <i class="fa-solid fa-kitchen-set"></i>
                </span>
                <div>
                    <div class="ops-kpi-label">{{ __('Pegawai Outlet') }}</div>
                    <div class="ops-kpi-value">{{ $employeeCount }}</div>
                </div>
            </div>
        </div>

        <div class="col">
            <div class="ops-kpi-card d-flex align-items-center gap-3">
                <span class="ops-kpi-icon bg-info-subtle text-info-emphasis">
                    <i class="fa-solid fa-circle-check"></i>
                </span>
                <div>
                    <div class="ops-kpi-label">{{ __('Akun Aktif') }}</div>
                    <div class="ops-kpi-value">{{ $activeStaff }}</div>
                </div>
            </div>
        </div>
    </div>

    <section class="ops-section-card p-3 p-md-4">
        <div class="d-flex flex-column flex-xl-row justify-content-between align-items-xl-center gap-3 mb-3">
            <div>
                <h5 class="ops-section-title">{{ __('Daftar Pegawai & Staf') }}</h5>
                <p class="ops-section-subtitle">{{ __('Filter berdasarkan outlet, peran, atau status akun.') }}</p>
            </div>

            <form method="GET" action="{{ route('tenant.staff') }}" class="d-flex flex-wrap gap-2">
                <div class="input-group input-group-sm" style="width: 210px;">
                    <span class="input-group-text bg-white border-end-0 text-muted"><i class="fa-solid fa-magnifying-glass"></i></span>
                    <input type="search" name="search" value="{{ $search }}" class="form-control border-start-0" placeholder="{{ __('Cari nama / username...') }}">
                </div>

                <select name="outlet_id" class="form-select form-select-sm" style="width: 170px;" onchange="this.form.submit()">
                    <option value="">{{ __('Semua Outlet') }}</option>
                    @foreach ($outlets as $outlet)
                        <option value="{{ $outlet->id }}" @selected($selectedOutletId === $outlet->id)>
                            {{ $outlet->name }}
                        </option>
                    @endforeach
                </select>

                <select name="role" class="form-select form-select-sm" style="width: 170px;" onchange="this.form.submit()">
                    <option value="all" @selected($selectedRole === 'all')>{{ __('Semua Peran') }}</option>
                    <option value="manager" @selected($selectedRole === 'manager')>{{ __('Kepala Operasional Outlet') }}</option>
                    <option value="employee" @selected($selectedRole === 'employee')>{{ __('Pegawai Outlet') }}</option>
                </select>

                <select name="status" class="form-select form-select-sm" style="width: 130px;" onchange="this.form.submit()">
                    <option value="all" @selected($selectedStatus === 'all')>{{ __('Semua Status') }}</option>
                    <option value="active" @selected($selectedStatus === 'active')>{{ __('Aktif') }}</option>
                    <option value="inactive" @selected($selectedStatus === 'inactive')>{{ __('Nonaktif') }}</option>
                </select>

                <button type="submit" class="btn btn-sm btn-primary">{{ __('Filter') }}</button>
                @if ($search !== '' || $selectedOutletId !== '' || $selectedRole !== 'all' || $selectedStatus !== 'all')
                    <a href="{{ route('tenant.staff') }}" class="btn btn-sm btn-outline-secondary">{{ __('Reset') }}</a>
                @endif
            </form>
        </div>

        @if ($staff->count() > 0)
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>{{ __('Nama') }}</th>
                            <th>{{ __('Peran') }}</th>
                            <th>{{ __('Outlet Penugasan') }}</th>
                            <th>{{ __('Email') }}</th>
                            <th class="text-center">{{ __('Status') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($staff as $member)
                            @php
                                $isManager = in_array($member->role, ['outlet_manager', 'canteen_manager'], true);
                                $initials = mb_strtoupper(mb_substr(trim($member->name ?? 'U'), 0, 1));
                            @endphp
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="rounded-circle d-inline-flex align-items-center justify-content-center fw-bold small flex-shrink-0 {{ $isManager ? 'bg-success-subtle text-success' : 'bg-warning-subtle text-warning-emphasis' }}" style="width: 34px; height: 34px;">
                                            {{ $initials }}
                                        </span>
                                        <div>
                                            <div class="fw-semibold text-dark">{{ $member->name }}</div>
                                            <div class="text-muted" style="font-size: 11px;">{{ $member->username ? '@' . $member->username : '—' }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    @if ($isManager)
                                        <span class="badge bg-success-subtle text-success rounded-pill px-2 py-1">
                                            {{ __('Kepala Operasional Outlet') }}
                                        </span>
                                    @else
                                        <span class="badge bg-warning-subtle text-warning-emphasis rounded-pill px-2 py-1">
                                            {{ __('Pegawai Outlet') }}
                                        </span>
                                    @endif
                                </td>
                                <td>
                                    <span class="fw-medium text-dark">{{ $member->outlet?->name ?? '—' }}</span>
                                </td>
                                <td class="text-muted small">{{ $member->email ?? '—' }}</td>
                                <td class="text-center">
                                    @if ($member->is_active)
                                        <span class="badge bg-success-subtle text-success rounded-pill">{{ __('Aktif') }}</span>
                                    @else
                                        <span class="badge bg-danger-subtle text-danger rounded-pill">{{ __('Nonaktif') }}</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="mt-3">
                {{ $staff->links('pagination::bootstrap-5') }}
            </div>
        @else
            <div class="ops-empty-state">
                <div class="display-6 text-secondary mb-2"><i class="fa-solid fa-users-slash"></i></div>
                <h6 class="m-0 fw-semibold">{{ __('Tidak ada staf ditemukan') }}</h6>
                <p class="text-muted small mb-0 mt-1">{{ __('Belum ada Kepala Operasional atau Pegawai yang sesuai dengan filter ini.') }}</p>
            </div>
        @endif
    </section>
@endsection
