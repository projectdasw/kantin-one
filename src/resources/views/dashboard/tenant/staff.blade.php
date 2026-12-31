@extends('layouts.tenantdashboard')
@section('title', __('Pegawai & Staf'))
@section('hide-default-header', true)

@section('tenant-dashboard-content')
    {{-- Alerts --}}
    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show rounded-4 border-0 shadow-sm mb-3" role="alert">
            <i class="fa-solid fa-circle-check me-2"></i>
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="{{ __('Tutup') }}"></button>
        </div>
    @endif

    @if (session('warning'))
        <div class="alert alert-warning alert-dismissible fade show rounded-4 border-0 shadow-sm mb-3" role="alert">
            <i class="fa-solid fa-triangle-exclamation me-2"></i>
            {{ session('warning') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="{{ __('Tutup') }}"></button>
        </div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger alert-dismissible fade show rounded-4 border-0 shadow-sm mb-3" role="alert">
            <div class="fw-semibold mb-1">
                <i class="fa-solid fa-circle-exclamation me-1"></i>
                {{ __('Periksa kembali data yang Anda masukkan:') }}
            </div>
            <ul class="small mb-0 ps-3">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="{{ __('Tutup') }}"></button>
        </div>
    @endif

    {{-- Unified Clean Header --}}
    <section class="ops-hero ops-hero--tenant mb-4">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
            <div>
                <nav aria-label="breadcrumb" class="mb-2">
                    <ol class="breadcrumb small mb-0">
                        <li class="breadcrumb-item">
                            <a href="{{ route('dashboard.tenant') }}" class="text-decoration-none">{{ __('Ringkasan') }}</a>
                        </li>
                        <li class="breadcrumb-item active" aria-current="page">{{ __('Pegawai & Staf') }}</li>
                    </ol>
                </nav>
                <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                    <h3 class="fw-bold mb-0 text-dark">{{ __('Pegawai & Staf Outlet') }}</h3>
                    <span class="badge bg-primary-subtle text-primary rounded-pill px-3 py-1 fw-semibold">
                        <i class="fa-solid fa-users me-1"></i>
                        {{ __('Manajemen Pengguna') }}
                    </span>
                </div>
                <p class="mb-0 text-muted small">
                    {{ __('Kelola akun Kepala Operasional dan Pegawai pada outlet milik Anda (tambah, ubah, aktif/nonaktif, dan hapus).') }}
                </p>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <a href="{{ route('dashboard.tenant') }}" class="btn btn-sm btn-outline-secondary rounded-3 px-3 py-2 fw-semibold">
                    <i class="fa-solid fa-arrow-left me-1"></i>
                    {{ __('Kembali ke Ringkasan') }}
                </a>
                <button
                    type="button"
                    class="btn btn-sm btn-primary rounded-3 px-3 py-2 fw-semibold"
                    data-bs-toggle="modal"
                    data-bs-target="#createStaffModal"
                    @disabled($activeOutlets->isEmpty())
                >
                    <i class="fa-solid fa-user-plus me-1"></i>
                    {{ __('Tambah Pegawai') }}
                </button>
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

    {{-- Table Section --}}
    <section class="ops-section-card p-3 p-md-4">
        {{-- Tabs: Akun Terdaftar vs Akun Dihapus --}}
        <ul class="nav nav-pills ops-filter-bar gap-2 mb-3">
            <li class="nav-item">
                <a
                    href="{{ route('tenant.staff') }}"
                    class="btn btn-sm rounded-pill px-3 fw-semibold {{ ! $showingDeleted ? 'btn-primary' : 'btn-light border text-muted' }}"
                >
                    <i class="fa-solid fa-users me-1"></i>
                    {{ __('Akun Terdaftar') }} ({{ $totalStaff }})
                </a>
            </li>
            <li class="nav-item">
                <a
                    href="{{ route('tenant.staff', ['trashed' => 1]) }}"
                    class="btn btn-sm rounded-pill px-3 fw-semibold {{ $showingDeleted ? 'btn-danger' : 'btn-light border text-muted' }}"
                >
                    <i class="fa-solid fa-trash-can me-1"></i>
                    {{ __('Akun Dihapus') }} ({{ $deletedCount }})
                </a>
            </li>
        </ul>

        <div class="d-flex flex-column flex-xl-row justify-content-between align-items-xl-center gap-3 mb-3">
            <div>
                <h5 class="ops-section-title">
                    {{ $showingDeleted ? __('Daftar Akun Dihapus') : __('Daftar Pegawai & Staf') }}
                </h5>
                <p class="ops-section-subtitle mb-0">
                    {{ $showingDeleted
                        ? __('Pulihkan akun yang dihapus sementara atau hapus secara permanen.')
                        : __('Filter berdasarkan outlet, peran, atau status akun.') }}
                </p>
            </div>

            <form method="GET" action="{{ route('tenant.staff') }}" class="d-flex flex-wrap gap-2">
                @if ($showingDeleted)
                    <input type="hidden" name="trashed" value="1">
                @endif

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

                @unless ($showingDeleted)
                    <select name="status" class="form-select form-select-sm" style="width: 130px;" onchange="this.form.submit()">
                        <option value="all" @selected($selectedStatus === 'all')>{{ __('Semua Status') }}</option>
                        <option value="active" @selected($selectedStatus === 'active')>{{ __('Aktif') }}</option>
                        <option value="inactive" @selected($selectedStatus === 'inactive')>{{ __('Nonaktif') }}</option>
                    </select>
                @endunless

                <button type="submit" class="btn btn-sm btn-primary">{{ __('Filter') }}</button>
                @if ($search !== '' || $selectedOutletId !== '' || $selectedRole !== 'all' || (! $showingDeleted && $selectedStatus !== 'all'))
                    <a href="{{ route('tenant.staff', $showingDeleted ? ['trashed' => 1] : []) }}" class="btn btn-sm btn-outline-secondary">{{ __('Reset') }}</a>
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
                            <th class="text-center">{{ $showingDeleted ? __('Dihapus') : __('Status') }}</th>
                            <th class="text-end" style="min-width: 190px;">{{ __('Aksi') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($staff as $member)
                            @php
                                $isManager = in_array($member->role, ['outlet_manager', 'canteen_manager'], true);
                                $initials = mb_strtoupper(mb_substr(trim($member->name ?? 'U'), 0, 1));
                                $roleLabel = $isManager ? __('Kepala Operasional Outlet') : __('Pegawai Outlet');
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
                                    <span class="badge {{ $isManager ? 'bg-success-subtle text-success' : 'bg-warning-subtle text-warning-emphasis' }} rounded-pill px-2 py-1">
                                        {{ $roleLabel }}
                                    </span>
                                </td>
                                <td>
                                    <span class="fw-medium text-dark">{{ $member->outlet?->name ?? '—' }}</span>
                                </td>
                                <td class="text-muted small">{{ $member->email ?? '—' }}</td>
                                <td class="text-center">
                                    @if ($showingDeleted)
                                        <span class="text-muted small">{{ $member->deleted_at?->format('d M Y H:i') ?? '—' }}</span>
                                    @elseif ($member->is_active)
                                        <span class="badge bg-success-subtle text-success rounded-pill">{{ __('Aktif') }}</span>
                                    @else
                                        <span class="badge bg-danger-subtle text-danger rounded-pill">{{ __('Nonaktif') }}</span>
                                    @endif
                                </td>
                                <td class="text-end">
                                    <div class="d-inline-flex flex-wrap justify-content-end gap-1">
                                        {{-- Detail --}}
                                        <button
                                            type="button"
                                            class="btn btn-sm btn-outline-primary"
                                            title="{{ __('Lihat detail') }}"
                                            data-bs-toggle="modal"
                                            data-bs-target="#detailStaffModal"
                                            data-initials="{{ $initials }}"
                                            data-name="{{ $member->name }}"
                                            data-username="{{ $member->username }}"
                                            data-email="{{ $member->email ?? '—' }}"
                                            data-role="{{ $roleLabel }}"
                                            data-outlet="{{ $member->outlet?->name ?? '—' }}"
                                            data-status="{{ $member->trashed() ? __('Dihapus') : ($member->is_active ? __('Aktif') : __('Nonaktif')) }}"
                                            data-protected="{{ $member->is_protected ? __('Dilindungi') : __('Standar') }}"
                                            data-created="{{ $member->created_at?->format('d M Y H:i') ?? '—' }}"
                                            data-updated="{{ $member->updated_at?->format('d M Y H:i') ?? '—' }}"
                                            data-deleted="{{ $member->deleted_at?->format('d M Y H:i') ?? '—' }}"
                                        >
                                            <i class="fa-regular fa-eye"></i>
                                        </button>

                                        @if (! $showingDeleted)
                                            @if ($member->is_active && ! $member->is_protected)
                                                {{-- Edit --}}
                                                <button
                                                    type="button"
                                                    class="btn btn-sm btn-warning"
                                                    title="{{ __('Edit pengguna') }}"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#editStaffModal"
                                                    data-action="{{ route('tenant.staff.update', $member->id) }}"
                                                    data-name="{{ $member->name }}"
                                                    data-username="{{ $member->username }}"
                                                    data-email="{{ $member->email ?? '' }}"
                                                    data-role="{{ $member->role }}"
                                                    data-outlet-id="{{ $member->outlet_id }}"
                                                >
                                                    <i class="fa-regular fa-pen-to-square"></i>
                                                </button>
                                            @endif

                                            @if (! $member->is_protected && $member->id !== auth()->id())
                                                {{-- Toggle Active / Nonaktif --}}
                                                <form action="{{ route('tenant.staff.toggle-status', $member->id) }}" method="POST" class="d-inline" onsubmit="return confirm('{{ $member->is_active ? __('Nonaktifkan akun ini?') : __('Aktifkan kembali akun ini?') }}')">
                                                    @csrf
                                                    <button
                                                        type="submit"
                                                        class="btn btn-sm {{ $member->is_active ? 'btn-outline-danger' : 'btn-success' }}"
                                                        title="{{ $member->is_active ? __('Nonaktifkan akun') : __('Aktifkan akun') }}"
                                                    >
                                                        <i class="fa-solid {{ $member->is_active ? 'fa-ban' : 'fa-circle-check' }}"></i>
                                                    </button>
                                                </form>
                                            @endif

                                            @if (! $member->is_active && ! $member->is_protected && $member->id !== auth()->id())
                                                {{-- Soft Delete (hanya ketika nonaktif, sama seperti UserResource) --}}
                                                <form action="{{ route('tenant.staff.destroy', $member->id) }}" method="POST" class="d-inline" onsubmit="return confirm('{{ __('Hapus sementara akun ini?') }}')">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-sm btn-danger" title="{{ __('Hapus pengguna') }}">
                                                        <i class="fa-regular fa-trash-can"></i>
                                                    </button>
                                                </form>
                                            @endif
                                        @else
                                            {{-- Restore --}}
                                            <form action="{{ route('tenant.staff.restore', $member->id) }}" method="POST" class="d-inline" onsubmit="return confirm('{{ __('Pulihkan akun ini?') }}')">
                                                @csrf
                                                <button type="submit" class="btn btn-sm btn-success" title="{{ __('Pulihkan akun') }}">
                                                    <i class="fa-solid fa-rotate-left"></i>
                                                </button>
                                            </form>

                                            @if (! $member->is_protected && $member->id !== auth()->id())
                                                {{-- Force Delete --}}
                                                <form action="{{ route('tenant.staff.force-delete', $member->id) }}" method="POST" class="d-inline" onsubmit="return confirm('{{ __('Hapus permanen akun ini? Tindakan tidak dapat dibatalkan.') }}')">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-sm btn-danger" title="{{ __('Hapus permanen') }}">
                                                        <i class="fa-solid fa-trash"></i>
                                                    </button>
                                                </form>
                                            @endif
                                        @endif
                                    </div>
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
                <h6 class="m-0 fw-semibold">
                    {{ $showingDeleted ? __('Tidak ada akun yang dihapus') : __('Tidak ada staf ditemukan') }}
                </h6>
                <p class="text-muted small mb-0 mt-1">
                    {{ $showingDeleted
                        ? __('Semua akun staf saat ini berada di daftar akun terdaftar.')
                        : __('Belum ada Kepala Operasional atau Pegawai yang sesuai dengan filter ini.') }}
                </p>
            </div>
        @endif
    </section>

    {{-- Modal: Tambah Pegawai --}}
    <div class="modal fade" id="createStaffModal" tabindex="-1" aria-labelledby="createStaffModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content border-0 shadow rounded-4">
                <form action="{{ route('tenant.staff.store') }}" method="POST">
                    @csrf
                    <div class="modal-header border-bottom px-4">
                        <h5 class="modal-title fw-bold" id="createStaffModalLabel">
                            <i class="fa-solid fa-user-plus text-primary me-2"></i>
                            {{ __('Tambah Pegawai / Staf') }}
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Tutup') }}"></button>
                    </div>
                    <div class="modal-body p-4">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="create_name" class="form-label small fw-semibold">{{ __('Nama Lengkap') }} <span class="text-danger">*</span></label>
                                <input type="text" id="create_name" name="name" value="{{ old('name') }}" class="form-control rounded-3" maxlength="255" required>
                            </div>
                            <div class="col-md-6">
                                <label for="create_username" class="form-label small fw-semibold">{{ __('Username') }} <span class="text-danger">*</span></label>
                                <input type="text" id="create_username" name="username" value="{{ old('username') }}" class="form-control rounded-3" maxlength="50" pattern="[a-z0-9_-]+" placeholder="contoh: pegawai_outlet1" required>
                                <div class="form-text" style="font-size: 11px;">{{ __('Hanya huruf kecil, angka, garis bawah (_), dan tanda hubung (-).') }}</div>
                            </div>
                            <div class="col-md-6">
                                <label for="create_email" class="form-label small fw-semibold">{{ __('Email') }}</label>
                                <input type="email" id="create_email" name="email" value="{{ old('email') }}" class="form-control rounded-3" maxlength="255">
                            </div>
                            <div class="col-md-6">
                                <label for="create_role" class="form-label small fw-semibold">{{ __('Peran') }} <span class="text-danger">*</span></label>
                                <select id="create_role" name="role" class="form-select rounded-3" required>
                                    <option value="">{{ __('-- Pilih Peran --') }}</option>
                                    <option value="outlet_manager" @selected(old('role') === 'outlet_manager')>{{ __('Kepala Operasional Outlet') }}</option>
                                    <option value="tenant_employee" @selected(old('role') === 'tenant_employee')>{{ __('Pegawai Outlet') }}</option>
                                </select>
                            </div>
                            <div class="col-12">
                                <label for="create_outlet_id" class="form-label small fw-semibold">{{ __('Outlet / Stand') }} <span class="text-danger">*</span></label>
                                <select id="create_outlet_id" name="outlet_id" class="form-select rounded-3" required>
                                    <option value="">{{ __('-- Pilih Outlet --') }}</option>
                                    @foreach ($activeOutlets as $outlet)
                                        <option value="{{ $outlet->id }}" @selected(old('outlet_id') === $outlet->id)>
                                            {{ $outlet->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-12">
                                <div class="alert alert-info d-flex align-items-start gap-2 rounded-3 mb-0 py-2 px-3 small">
                                    <i class="fa-solid fa-circle-info mt-1"></i>
                                    <div>{{ __('Password akun akan otomatis dibuat menggunakan format password default yang diatur pada pengaturan aplikasi.') }}</div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer border-top px-4">
                        <button type="button" class="btn btn-light border rounded-3" data-bs-dismiss="modal">{{ __('Batal') }}</button>
                        <button type="submit" class="btn btn-primary rounded-3 px-4 fw-semibold">
                            <i class="fa-solid fa-user-plus me-1"></i>
                            {{ __('Tambah Pegawai') }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    {{-- Modal: Detail Pegawai --}}
    <div class="modal fade" id="detailStaffModal" tabindex="-1" aria-labelledby="detailStaffModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow rounded-4">
                <div class="modal-header border-bottom px-4">
                    <h5 class="modal-title fw-bold" id="detailStaffModalLabel">{{ __('Detail Akun Staf') }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Tutup') }}"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="text-center mb-4">
                        <span id="detailAvatar" class="rounded-circle bg-primary-subtle text-primary d-inline-flex align-items-center justify-content-center fw-bold fs-3 mb-2" style="width: 64px; height: 64px;">U</span>
                        <h5 id="detailName" class="fw-bold text-dark mb-0">—</h5>
                        <div id="detailUsername" class="text-muted small">@—</div>
                    </div>
                    <div class="bg-light rounded-4 p-3 small">
                        <div class="d-flex justify-content-between py-1 border-bottom border-light-subtle">
                            <span class="text-muted">{{ __('Email') }}</span>
                            <strong id="detailEmail" class="text-dark">—</strong>
                        </div>
                        <div class="d-flex justify-content-between py-1 border-bottom border-light-subtle">
                            <span class="text-muted">{{ __('Peran') }}</span>
                            <strong id="detailRole" class="text-dark">—</strong>
                        </div>
                        <div class="d-flex justify-content-between py-1 border-bottom border-light-subtle">
                            <span class="text-muted">{{ __('Outlet') }}</span>
                            <strong id="detailOutlet" class="text-dark">—</strong>
                        </div>
                        <div class="d-flex justify-content-between py-1 border-bottom border-light-subtle">
                            <span class="text-muted">{{ __('Status akun') }}</span>
                            <strong id="detailStatus" class="text-dark">—</strong>
                        </div>
                        <div class="d-flex justify-content-between py-1 border-bottom border-light-subtle">
                            <span class="text-muted">{{ __('Perlindungan akun') }}</span>
                            <strong id="detailProtected" class="text-dark">—</strong>
                        </div>
                        <div class="d-flex justify-content-between py-1 border-bottom border-light-subtle">
                            <span class="text-muted">{{ __('Dibuat') }}</span>
                            <strong id="detailCreated" class="text-dark">—</strong>
                        </div>
                        <div class="d-flex justify-content-between py-1 border-bottom border-light-subtle">
                            <span class="text-muted">{{ __('Terakhir diperbarui') }}</span>
                            <strong id="detailUpdated" class="text-dark">—</strong>
                        </div>
                        <div class="d-flex justify-content-between pt-1">
                            <span class="text-muted">{{ __('Dihapus') }}</span>
                            <strong id="detailDeleted" class="text-dark">—</strong>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-top px-4">
                    <button type="button" class="btn btn-light border rounded-3" data-bs-dismiss="modal">{{ __('Tutup') }}</button>
                </div>
            </div>
        </div>
    </div>

    {{-- Modal: Edit Pegawai --}}
    <div class="modal fade" id="editStaffModal" tabindex="-1" aria-labelledby="editStaffModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content border-0 shadow rounded-4">
                <form id="editStaffForm" method="POST">
                    @csrf
                    @method('PUT')
                    <div class="modal-header border-bottom px-4">
                        <h5 class="modal-title fw-bold" id="editStaffModalLabel">
                            <i class="fa-regular fa-pen-to-square text-warning me-2"></i>
                            {{ __('Edit Akun Staf') }}
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Tutup') }}"></button>
                    </div>
                    <div class="modal-body p-4">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="edit_name" class="form-label small fw-semibold">{{ __('Nama Lengkap') }} <span class="text-danger">*</span></label>
                                <input type="text" id="edit_name" name="name" class="form-control rounded-3" maxlength="255" required>
                            </div>
                            <div class="col-md-6">
                                <label for="edit_username" class="form-label small fw-semibold">{{ __('Username') }} <span class="text-danger">*</span></label>
                                <input type="text" id="edit_username" name="username" class="form-control rounded-3" maxlength="50" pattern="[a-z0-9_-]+" required>
                            </div>
                            <div class="col-md-6">
                                <label for="edit_email" class="form-label small fw-semibold">{{ __('Email') }}</label>
                                <input type="email" id="edit_email" name="email" class="form-control rounded-3" maxlength="255">
                            </div>
                            <div class="col-md-6">
                                <label for="edit_role" class="form-label small fw-semibold">{{ __('Peran') }} <span class="text-danger">*</span></label>
                                <select id="edit_role" name="role" class="form-select rounded-3" required>
                                    <option value="outlet_manager">{{ __('Kepala Operasional Outlet') }}</option>
                                    <option value="tenant_employee">{{ __('Pegawai Outlet') }}</option>
                                    <option value="canteen_manager">{{ __('Kepala Operasional Outlet (Legacy)') }}</option>
                                </select>
                            </div>
                            <div class="col-12">
                                <label for="edit_outlet_id" class="form-label small fw-semibold">{{ __('Outlet / Stand') }} <span class="text-danger">*</span></label>
                                <select id="edit_outlet_id" name="outlet_id" class="form-select rounded-3" required>
                                    @foreach ($activeOutlets as $outlet)
                                        <option value="{{ $outlet->id }}">{{ $outlet->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer border-top px-4">
                        <button type="button" class="btn btn-light border rounded-3" data-bs-dismiss="modal">{{ __('Batal') }}</button>
                        <button type="submit" class="btn btn-warning rounded-3 px-4 fw-semibold">
                            <i class="fa-solid fa-floppy-disk me-1"></i>
                            {{ __('Simpan Perubahan') }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const detailModal = document.getElementById('detailStaffModal');
            detailModal?.addEventListener('show.bs.modal', (event) => {
                const btn = event.relatedTarget;
                if (!btn) return;
                document.getElementById('detailAvatar').textContent = btn.dataset.initials || 'U';
                document.getElementById('detailName').textContent = btn.dataset.name || '—';
                document.getElementById('detailUsername').textContent = btn.dataset.username ? '@' + btn.dataset.username : '—';
                document.getElementById('detailEmail').textContent = btn.dataset.email || '—';
                document.getElementById('detailRole').textContent = btn.dataset.role || '—';
                document.getElementById('detailOutlet').textContent = btn.dataset.outlet || '—';
                document.getElementById('detailStatus').textContent = btn.dataset.status || '—';
                document.getElementById('detailProtected').textContent = btn.dataset.protected || '—';
                document.getElementById('detailCreated').textContent = btn.dataset.created || '—';
                document.getElementById('detailUpdated').textContent = btn.dataset.updated || '—';
                document.getElementById('detailDeleted').textContent = btn.dataset.deleted || '—';
            });

            const editModal = document.getElementById('editStaffModal');
            editModal?.addEventListener('show.bs.modal', (event) => {
                const btn = event.relatedTarget;
                if (!btn) return;
                document.getElementById('editStaffForm').action = btn.dataset.action || '';
                document.getElementById('edit_name').value = btn.dataset.name || '';
                document.getElementById('edit_username').value = btn.dataset.username || '';
                document.getElementById('edit_email').value = btn.dataset.email || '';
                const roleSelect = document.getElementById('edit_role');
                const legacyOpt = roleSelect.querySelector('option[value="canteen_manager"]');
                if (legacyOpt) {
                    legacyOpt.classList.toggle('d-none', btn.dataset.role !== 'canteen_manager');
                }
                roleSelect.value = btn.dataset.role || 'tenant_employee';
                document.getElementById('edit_outlet_id').value = btn.dataset.outletId || '';
            });
        });
    </script>
@endsection
