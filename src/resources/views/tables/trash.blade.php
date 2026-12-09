
@extends('layouts.dashboard')

@section('title', 'Recycle Bin Meja')

@section('page-title')
    <i class="fas fa-trash me-2"></i> Recycle Bin Meja
@endsection

@section('page-description')
    Kelola data meja yang telah dihapus.
@endsection

@section('page-actions')
    <a href="{{ route('tables.index') }}" class="btn btn-outline-secondary">
        <i class="fas fa-arrow-left me-1"></i> Kembali ke Manajemen Meja
    </a>
@endsection

@section('dashboard-content')

<div class="card border-0 shadow-sm">
    <div class="card-body">

        <div class="alert alert-warning">
            <i class="fas fa-exclamation-triangle me-2"></i>
            Data yang dihapus permanen tidak dapat dipulihkan kembali.
        </div>

        {{-- Filter Recycle Bin Meja --}}
        <div id="trashTableFilters"
            class="d-flex flex-wrap align-items-center gap-2">

            <select id="trashTableCanteen"
                class="form-select form-select-sm"
                style="width: 220px;">

                <option value="">Semua Kantin</option>

                @foreach ($canteens as $canteen)
                    <option value="{{ $canteen->id }}">
                        {{ $canteen->name }}
                    </option>
                @endforeach
            </select>

            <button type="button"
                id="resetTrashTableFilters"
                class="btn btn-outline-secondary btn-sm">
                <i class="fas fa-undo me-1"></i> Reset Filter
            </button>

        </div>

        <div class="table-responsive">
            {{ $dataTable->table([
                'class' => 'table table-hover align-middle w-100'
            ]) }}
        </div>

    </div>
</div>

@endsection

@push('scripts')
    @vite('resources/js/pages/tables/trash.js')
    {{ $dataTable->scripts() }}
@endpush
