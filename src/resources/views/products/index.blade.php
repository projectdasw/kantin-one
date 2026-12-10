@extends('layouts.dashboard')

@section('page-title', 'Master Menu')
@section('page-description', 'Kelola menu produk yang dimiliki tenant.')

@section('page-actions')
    <a href="{{ route('products.create') }}" class="btn btn-primary">
        <i class="fas fa-plus me-1"></i> Tambah Menu
    </a>
@endsection

@section('dashboard-content')
    <div id="productFilters" class="d-flex flex-wrap align-items-center gap-2">
        @if (auth()->user()->isAdministrator())
            <select id="productTenant" class="form-select form-select-sm" style="width: 190px;">
                <option value="">Semua Tenant</option>
                @foreach ($tenants as $tenant)
                    <option value="{{ $tenant->id }}">{{ $tenant->name }}</option>
                @endforeach
            </select>
        @endif
        <select id="productStatus" class="form-select form-select-sm" style="width: 170px;">
            <option value="">Semua Status</option>
            <option value="1">Tersedia</option>
            <option value="0">Tidak Tersedia</option>
        </select>
        <button type="button" id="resetProductFilters" class="btn btn-outline-secondary btn-sm">
            <i class="fa-solid fa-rotate-left me-1"></i> Reset
        </button>
    </div>

    <div class="table-responsive mt-3">
        {{ $dataTable->table(['class' => 'table table-hover align-middle w-100']) }}
    </div>

    <div class="alert alert-info mt-3 mb-0">
        Menu yang tidak tersedia dikelola dari halaman Menu Nonaktif.
    </div>
@endsection

@push('scripts')
    @vite('resources/js/pages/products/products.js')
    {{ $dataTable->scripts() }}
@endpush
