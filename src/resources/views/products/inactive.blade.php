@extends('layouts.dashboard')

@section('page-title', 'Menu Nonaktif')
@section('page-description', 'Aktifkan kembali atau hapus menu yang tidak tersedia.')

@section('page-actions')
    <a href="{{ route('products.index') }}" class="btn btn-outline-secondary">
        <i class="fas fa-arrow-left me-1"></i> Kembali ke Master Menu
    </a>
@endsection

@section('dashboard-content')
    <div class="table-responsive">
        {{ $dataTable->table(['class' => 'table table-hover align-middle w-100']) }}
    </div>
    <div class="alert alert-info mt-3 mb-0">
        Menu yang dihapus akan masuk ke Pemulihan Menu.
    </div>
@endsection

@push('scripts')
    @vite('resources/js/pages/products/products.js')
    {{ $dataTable->scripts() }}
@endpush
