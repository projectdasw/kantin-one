@extends('layouts.dashboard')

@section('page-title', 'Master Outlet')
@section('page-description', 'Kelola outlet yang dimiliki tenant.')

@section('page-actions')
    <a href="{{ route('outlets.create') }}" class="btn btn-primary">
        <i class="fas fa-plus me-1"></i> Tambah Outlet
    </a>
@endsection

@section('dashboard-content')
    <div id="outletFilters" class="d-flex flex-wrap align-items-center gap-2">
        <select id="outletStatus" class="form-select form-select-sm" style="width: 160px;">
            <option value="">Semua Status</option>
            <option value="1">Aktif</option>
            <option value="0">Nonaktif</option>
        </select>
        <button type="button" id="resetOutletFilters" class="btn btn-outline-secondary btn-sm">
            <i class="fa-solid fa-rotate-left me-1"></i> Reset
        </button>
    </div>

    <div class="table-responsive mt-3">
        {{ $dataTable->table(['class' => 'table table-hover align-middle w-100']) }}
    </div>

    <div class="alert alert-info mt-3 mb-0">
        Outlet nonaktif tetap terlihat di master, tetapi aksinya dikelola dari halaman Outlet Nonaktif.
    </div>
@endsection

@push('scripts')
    @vite('resources/js/pages/outlets/outlets.js')
    {{ $dataTable->scripts() }}
@endpush
