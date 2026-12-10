@extends('layouts.dashboard')

@section('page-title', 'Outlet Nonaktif')
@section('page-description', 'Kelola outlet yang sedang dinonaktifkan.')

@section('page-actions')
    <a href="{{ route('outlets.index') }}" class="btn btn-outline-secondary">
        <i class="fas fa-arrow-left me-1"></i> Kembali ke Master Outlet
    </a>
@endsection

@section('dashboard-content')
    <div class="table-responsive">
        {{ $dataTable->table(['class' => 'table table-hover align-middle w-100']) }}
    </div>
    <div class="alert alert-info mt-3 mb-0">
        Aktifkan kembali outlet atau hapus outlet untuk memindahkannya ke Pemulihan Outlet.
    </div>
@endsection

@push('scripts')
    @vite('resources/js/pages/outlets/outlets.js')
    {{ $dataTable->scripts() }}
@endpush
