@extends('layouts.dashboard')

@section('page-title', 'Tenant Nonaktif')
@section('page-description', 'Kelola tenant yang sedang dinonaktifkan.')

@section('page-actions')
    <a href="{{ route('tenants.index') }}" class="btn btn-outline-secondary">
        <i class="fas fa-arrow-left me-1"></i> Kembali ke Master Tenant
    </a>
@endsection

@section('dashboard-content')
    <div class="table-responsive">
        {{ $dataTable->table(['class' => 'table table-hover align-middle w-100']) }}
    </div>

    <div class="alert alert-info mt-3 mb-0">
        Tenant di halaman ini berstatus nonaktif. Anda dapat mengaktifkan kembali atau menghapusnya.
    </div>
@endsection

@push('scripts')
    @vite('resources/js/pages/tenants/tenants.js')
    {{ $dataTable->scripts() }}
@endpush
