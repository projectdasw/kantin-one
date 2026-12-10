@extends('layouts.dashboard')

@section('page-title', 'Pemulihan Menu')
@section('page-description', 'Pulihkan atau hapus permanen menu yang telah dihapus.')

@section('page-actions')
    <a href="{{ route('products.index') }}" class="btn btn-outline-secondary">
        <i class="fas fa-arrow-left me-1"></i> Kembali ke Master Menu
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
    @vite('resources/js/pages/products/products.js')
    {{ $dataTable->scripts() }}
@endpush
