@extends('layouts.dashboard')

@section('page-title', 'Pemulihan Outlet')
@section('page-description', 'Pulihkan atau hapus permanen outlet yang telah dihapus.')

@section('page-actions')
    <a href="{{ route('outlets.index') }}" class="btn btn-outline-secondary">
        <i class="fas fa-arrow-left me-1"></i> Kembali ke Master Outlet
    </a>
@endsection

@section('dashboard-content')
    <div class="alert alert-warning">
        Penghapusan permanen tidak dapat dibatalkan.
    </div>
    <div class="table-responsive">
        {{ $dataTable->table(['class' => 'table table-hover align-middle w-100']) }}
    </div>
@endsection

@push('scripts')
    @vite('resources/js/pages/outlets/outlets.js')
    {{ $dataTable->scripts() }}
@endpush
