
@extends('layouts.dashboard')

@section('page-title', 'Master Tenant')
@section('page-description', 'Kelola data tenant yang terdaftar pada Kantin.ONE.')

@section('page-actions')
    <a href="{{ route('tenants.create') }}" class="btn btn-primary">
        <i class="fas fa-plus me-1"></i> Tambah Tenant
    </a>
@endsection

@section('dashboard-content')
    <div id="tenantFilters" class="d-flex flex-wrap align-items-center gap-2">
        <select id="tenantStatus" class="form-select form-select-sm" style="width: 160px;">
            <option value="">Semua Status</option>
            <option value="1">Aktif</option>
            <option value="0">Nonaktif</option>
        </select>

        <button type="button" id="resetTenantFilters" class="btn btn-outline-secondary btn-sm">
            <i class="fa-solid fa-rotate-left me-1"></i> Reset
        </button>
    </div>

    <div class="table-responsive mt-3">
        {{ $dataTable->table(['class' => 'table table-hover align-middle w-100']) }}
    </div>
@endsection

@push('scripts')
    @vite('resources/js/pages/tenants/tenants.js')
    {{ $dataTable->scripts() }}
@endpush
