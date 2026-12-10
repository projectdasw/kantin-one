@extends('layouts.dashboard')

@section('page-title', 'Pemulihan Tenant')
@section('page-description', 'Pulihkan data tenant yang telah dihapus.')

@section('page-actions')
    <a href="{{ route('tenants.index') }}" class="btn btn-outline-secondary">
        <i class="fas fa-arrow-left me-1"></i> Kembali ke Tenant
    </a>
@endsection

@section('dashboard-content')
    <div class="table-responsive">
        {{ $dataTable->table(['class' => 'table table-hover align-middle w-100']) }}
    </div>
@endsection

@push('scripts')
    @vite('resources/js/pages/tenants/tenants.js')
    {{ $dataTable->scripts() }}
@endpush
