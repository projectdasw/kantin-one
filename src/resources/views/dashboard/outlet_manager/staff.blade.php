@extends('layouts.tenantdashboard')
@section('title', __('Pegawai Outlet'))
@section('hide-default-header', true)

@section('tenant-dashboard-content')
    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show rounded-4 border-0 shadow-sm mb-3" role="alert">
            <i class="fa-solid fa-circle-check me-2"></i>
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if (session('error'))
        <div class="alert alert-danger alert-dismissible fade show rounded-4 border-0 shadow-sm mb-3" role="alert">
            <i class="fa-solid fa-circle-exclamation me-2"></i>
            {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger alert-dismissible fade show rounded-4 border-0 shadow-sm mb-3" role="alert">
            <div class="fw-semibold mb-1">
                <i class="fa-solid fa-triangle-exclamation me-1"></i>
                {{ __('Periksa kembali data yang dimasukkan:') }}
            </div>
            <ul class="mb-0 small ps-3">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    {{-- Unified Clean Header --}}
    <section class="ops-hero ops-hero--manager mb-4">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
            <div>
                <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
                    <span class="badge bg-success-subtle text-success rounded-pill px-3 py-1 fw-semibold">
                        <i class="fa-solid fa-users me-1"></i>
                        {{ __('Pegawai Outlet') }}
                    </span>
                    @if ($outlet->canteen)
                        <span class="badge bg-light text-dark border rounded-pill px-3 py-1 fw-medium">
                            <i class="fa-solid fa-building text-success me-1"></i>
                            {{ $outlet->canteen->name }}
                        </span>
                    @endif
                </div>
                <h3 class="fw-bold mb-1 text-dark">{{ $outlet->name }}</h3>
                <p class="mb-0 text-muted small">
                    {{ __('Kelola akun pegawai operasional yang bertugas di outlet Anda (tambah, edit, aktifkan/nonaktifkan).') }}
                </p>
            </div>

            <div class="d-flex flex-wrap gap-2">
                <button
                    type="button"
                    class="btn btn-sm btn-primary rounded-3 px-3 py-2 fw-semibold"
                    data-bs-toggle="modal"
                    data-bs-target="#createStaffModal"
                    @disabled(! $outlet->is_active)
                >
                    <i class="fa-solid fa-user-plus me-1"></i>
                    <span>{{ __('Tambah Pegawai') }}</span>
                </button>
                <a href="{{ route('dashboard.outlet_manager') }}" class="btn btn-sm btn-outline-secondary rounded-3 px-3 py-2 fw-semibold">
                    <i class="fa-solid fa-arrow-left me-1"></i>
                    <span>{{ __('Kembali ke Ringkasan') }}</span>
                </a>
                <a href="{{ route('outlet_manager.orders') }}" class="btn btn-sm btn-success rounded-3 px-3 py-2 fw-semibold">
                    <i class="fa-solid fa-bell-concierge me-1"></i>
                    <span>{{ __('Antrian Pesanan') }}</span>
                </a>
            </div>
        </div>
    </section>

    {{-- KPI Row --}}
    <div class="row row-cols-1 row-cols-sm-3 g-3 mb-4">
        <div class="col">
            <div class="ops-kpi-card d-flex align-items-center gap-3">
                <span class="ops-kpi-icon bg-success-subtle text-success">
                    <i class="fa-solid fa-users"></i>
                </span>
                <div>
                    <div class="ops-kpi-label">{{ __('Total Pegawai') }}</div>
                    <div class="ops-kpi-value">{{ $totalEmployees }}</div>
                </div>
            </div>
        </div>

        <div class="col">
            <div class="ops-kpi-card d-flex align-items-center gap-3">
                <span class="ops-kpi-icon bg-primary-subtle text-primary">
                    <i class="fa-solid fa-circle-check"></i>
                </span>
                <div>
                    <div class="ops-kpi-label">{{ __('Akun Aktif') }}</div>
                    <div class="ops-kpi-value">{{ $activeEmployees }}</div>
                </div>
            </div>
        </div>

        <div class="col">
            <div class="ops-kpi-card d-flex align-items-center gap-3">
                <span class="ops-kpi-icon bg-danger-subtle text-danger">
                    <i class="fa-solid fa-user-slash"></i>
                </span>
                <div>
                    <div class="ops-kpi-label">{{ __('Akun Nonaktif') }}</div>
                    <div class="ops-kpi-value">{{ $inactiveEmployees }}</div>
                </div>
            </div>
        </div>
    </div>

    {{-- Staff List --}}
    <section class="ops-section-card p-3 p-md-4">
        <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3 mb-3">
            <div>
                <h5 class="ops-section-title">{{ __('Daftar Pegawai Outlet') }}</h5>
                <p class="ops-section-subtitle mb-0">{{ __('Cari berdasarkan nama, username, atau email serta kelola status aktif akun.') }}</p>
            </div>

            <form method="GET" action="{{ route('outlet_manager.staff') }}" class="d-flex flex-wrap align-items-center gap-2">
                <div class="input-group input-group-sm" style="width: 220px;">
                    <span class="input-group-text bg-white border-end-0 text-muted">
                        <i class="fa-solid fa-magnifying-glass"></i>
                    </span>
                    <input
                        type="search"
                        name="search"
                        value="{{ $search }}"
                        class="form-control border-start-0"
                        placeholder="{{ __('Cari nama / username...') }}"
                    >
                </div>

                <select name="status" class="form-select form-select-sm" style="width: 140px;" onchange="this.form.submit()">
                    <option value="all" @selected($status === 'all')>{{ __('Semua Status') }}</option>
                    <option value="active" @selected($status === 'active')>{{ __('Aktif') }}</option>
                    <option value="inactive" @selected($status === 'inactive')>{{ __('Nonaktif') }}</option>
                </select>

                <button type="submit" class="btn btn-sm btn-success">{{ __('Filter') }}</button>
                @if ($search !== '' || $status !== 'all')
                    <a href="{{ route('outlet_manager.staff') }}" class="btn btn-sm btn-outline-secondary">{{ __('Reset') }}</a>
                @endif
            </form>
        </div>

        <ul class="nav nav-pills ops-filter-bar gap-2 mb-3">
            <li class="nav-item">
                <a
                    href="{{ route('outlet_manager.staff', array_filter(['search' => $search, 'status' => 'all'])) }}"
                    class="btn btn-sm {{ $status === 'all' ? 'btn-success' : 'btn-outline-secondary' }}"
                >
                    {{ __('Semua') }} ({{ $totalEmployees }})
                </a>
            </li>
            <li class="nav-item">
                <a
                    href="{{ route('outlet_manager.staff', array_filter(['search' => $search, 'status' => 'active'])) }}"
                    class="btn btn-sm {{ $status === 'active' ? 'btn-success' : 'btn-outline-success' }}"
                >
                    {{ __('Aktif') }} ({{ $activeEmployees }})
                </a>
            </li>
            <li class="nav-item">
                <a
                    href="{{ route('outlet_manager.staff', array_filter(['search' => $search, 'status' => 'inactive'])) }}"
                    class="btn btn-sm {{ $status === 'inactive' ? 'btn-danger' : 'btn-outline-danger' }}"
                >
                    {{ __('Nonaktif') }} ({{ $inactiveEmployees }})
                </a>
            </li>
        </ul>

        <hr class="my-3 opacity-10">

        @if ($employees->count() > 0)
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>{{ __('Nama') }}</th>
                            <th>{{ __('Peran') }}</th>
                            <th>{{ __('Email') }}</th>
                            <th class="text-center">{{ __('Status') }}</th>
                            <th class="text-end">{{ __('Aksi') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($employees as $employee)
                            @php
                                $initials = mb_strtoupper(mb_substr(trim($employee->name ?? 'P'), 0, 1));
                            @endphp
                            <tr class="{{ ! $employee->is_active ? 'opacity-75' : '' }}">
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <span class="rounded-circle d-inline-flex align-items-center justify-content-center fw-bold small flex-shrink-0 bg-warning-subtle text-warning-emphasis" style="width: 34px; height: 34px;">
                                            {{ $initials }}
                                        </span>
                                        <div>
                                            <div class="fw-semibold text-dark">{{ $employee->name }}</div>
                                            <div class="text-muted" style="font-size: 11px;">{{ $employee->username ? '@' . $employee->username : '—' }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <span class="badge bg-warning-subtle text-warning-emphasis rounded-pill px-2 py-1">
                                        {{ __('Pegawai Outlet') }}
                                    </span>
                                </td>
                                <td class="text-muted small">{{ $employee->email ?? '—' }}</td>
                                <td class="text-center">
                                    @if ($employee->is_active)
                                        <span class="badge bg-success-subtle text-success rounded-pill">{{ __('Aktif') }}</span>
                                    @else
                                        <span class="badge bg-danger-subtle text-danger rounded-pill">{{ __('Nonaktif') }}</span>
                                    @endif
                                </td>
                                <td class="text-end">
                                    <div class="d-inline-flex align-items-center gap-1 flex-nowrap">
                                        <button
                                            type="button"
                                            class="btn btn-sm btn-warning rounded-3"
                                            title="{{ __('Edit pegawai') }}"
                                            data-bs-toggle="modal"
                                            data-bs-target="#editStaffModal"
                                            data-action="{{ route('outlet_manager.staff.update', $employee) }}"
                                            data-name="{{ $employee->name }}"
                                            data-username="{{ $employee->username }}"
                                            data-email="{{ $employee->email }}"
                                            @disabled($employee->is_protected)
                                        >
                                            <i class="fa-solid fa-pen-to-square"></i>
                                        </button>

                                        <form method="POST" action="{{ route('outlet_manager.staff.toggle-status', $employee) }}" class="d-inline">
                                            @csrf
                                            <button
                                                type="submit"
                                                class="btn btn-sm rounded-3 fw-semibold {{ $employee->is_active ? 'btn-outline-danger' : 'btn-success' }}"
                                                title="{{ $employee->is_active ? __('Nonaktifkan pegawai') : __('Aktifkan pegawai') }}"
                                                onclick="return confirm('{{ $employee->is_active ? __('Nonaktifkan akun pegawai ini?') : __('Aktifkan kembali akun pegawai ini?') }}')"
                                                @disabled($employee->is_protected)
                                            >
                                                <i class="fa-solid {{ $employee->is_active ? 'fa-ban' : 'fa-check' }} me-1"></i>
                                                {{ $employee->is_active ? __('Nonaktifkan') : __('Aktifkan') }}
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="mt-3">
                {{ $employees->links('pagination::bootstrap-5') }}
            </div>
        @else
            <div class="ops-empty-state">
                <div class="display-6 text-secondary mb-2">
                    <i class="fa-solid fa-users-slash"></i>
                </div>
                <h6 class="m-0 fw-semibold text-dark">{{ __('Tidak ada pegawai ditemukan') }}</h6>
                <p class="text-muted small mb-0 mt-1">
                    {{ __('Belum ada akun Pegawai Outlet yang sesuai dengan filter ini.') }}
                </p>
            </div>
        @endif
    </section>

    {{-- Modal: Tambah Pegawai --}}
    <div class="modal fade" id="createStaffModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form method="POST" action="{{ route('outlet_manager.staff.store') }}" class="modal-content border-0 rounded-4 shadow">
                @csrf
                <div class="modal-header border-bottom">
                    <h5 class="modal-title fw-bold">
                        <i class="fa-solid fa-user-plus text-primary me-2"></i>
                        {{ __('Tambah Pegawai Outlet') }}
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">{{ __('Outlet Penugasan') }}</label>
                        <input type="text" class="form-control bg-light" value="{{ $outlet->name }}" disabled>
                    </div>
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">{{ __('Nama Lengkap') }} <span class="text-danger">*</span></label>
                        <input type="text" name="name" value="{{ old('name') }}" class="form-control" maxlength="255" required>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-12 col-sm-6">
                            <label class="form-label small fw-semibold">{{ __('Username') }} <span class="text-danger">*</span></label>
                            <input type="text" name="username" value="{{ old('username') }}" class="form-control" maxlength="50" required>
                        </div>
                        <div class="col-12 col-sm-6">
                            <label class="form-label small fw-semibold">{{ __('Email') }} <span class="text-danger">*</span></label>
                            <input type="email" name="email" value="{{ old('email') }}" class="form-control" maxlength="255" required>
                        </div>
                    </div>
                    <div class="row g-2">
                        <div class="col-12 col-sm-6">
                            <label class="form-label small fw-semibold">{{ __('Password') }} <span class="text-danger">*</span></label>
                            <input type="password" name="password" class="form-control" minlength="8" required>
                        </div>
                        <div class="col-12 col-sm-6">
                            <label class="form-label small fw-semibold">{{ __('Konfirmasi Password') }} <span class="text-danger">*</span></label>
                            <input type="password" name="password_confirmation" class="form-control" minlength="8" required>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-top">
                    <button type="button" class="btn btn-light border rounded-3" data-bs-dismiss="modal">{{ __('Batal') }}</button>
                    <button type="submit" class="btn btn-primary rounded-3 px-4 fw-semibold">
                        <i class="fa-solid fa-floppy-disk me-1"></i>
                        {{ __('Simpan Pegawai') }}
                    </button>
                </div>
            </form>
        </div>
    </div>

    {{-- Modal: Edit Pegawai --}}
    <div class="modal fade" id="editStaffModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form method="POST" id="editStaffForm" action="" class="modal-content border-0 rounded-4 shadow">
                @csrf
                @method('PUT')
                <div class="modal-header border-bottom">
                    <h5 class="modal-title fw-bold">
                        <i class="fa-solid fa-pen-to-square text-warning me-2"></i>
                        {{ __('Edit Pegawai Outlet') }}
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label small fw-semibold">{{ __('Nama Lengkap') }} <span class="text-danger">*</span></label>
                        <input type="text" name="name" id="editStaffName" class="form-control" maxlength="255" required>
                    </div>
                    <div class="row g-2 mb-3">
                        <div class="col-12 col-sm-6">
                            <label class="form-label small fw-semibold">{{ __('Username') }} <span class="text-danger">*</span></label>
                            <input type="text" name="username" id="editStaffUsername" class="form-control" maxlength="50" required>
                        </div>
                        <div class="col-12 col-sm-6">
                            <label class="form-label small fw-semibold">{{ __('Email') }} <span class="text-danger">*</span></label>
                            <input type="email" name="email" id="editStaffEmail" class="form-control" maxlength="255" required>
                        </div>
                    </div>
                    <div class="row g-2">
                        <div class="col-12 col-sm-6">
                            <label class="form-label small fw-semibold">{{ __('Password Baru') }}</label>
                            <input type="password" name="password" class="form-control" minlength="8" placeholder="{{ __('Kosongkan jika tidak diubah') }}">
                        </div>
                        <div class="col-12 col-sm-6">
                            <label class="form-label small fw-semibold">{{ __('Konfirmasi Password') }}</label>
                            <input type="password" name="password_confirmation" class="form-control" minlength="8">
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-top">
                    <button type="button" class="btn btn-light border rounded-3" data-bs-dismiss="modal">{{ __('Batal') }}</button>
                    <button type="submit" class="btn btn-warning rounded-3 px-4 fw-semibold">
                        <i class="fa-solid fa-floppy-disk me-1"></i>
                        {{ __('Simpan Perubahan') }}
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const editModal = document.getElementById('editStaffModal');
            editModal?.addEventListener('show.bs.modal', event => {
                const btn = event.relatedTarget;
                if (!btn) return;

                const d = btn.dataset;
                document.getElementById('editStaffForm').action = d.action || '';
                document.getElementById('editStaffName').value = d.name || '';
                document.getElementById('editStaffUsername').value = d.username || '';
                document.getElementById('editStaffEmail').value = d.email || '';
            });
        });
    </script>
@endsection
