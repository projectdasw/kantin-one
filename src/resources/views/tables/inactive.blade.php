
@extends('layouts.dashboard')

@section('page-title', 'Meja Nonaktif')
@section('page-description', 'Daftar meja yang berstatus nonaktif.')

@section('page-actions')
    <a href="{{ route('tables.index') }}" class="btn btn-outline-secondary">
        <i class="fas fa-arrow-left me-1"></i> Master Meja
    </a>
@endsection

@section('dashboard-content')
    {{-- Tabel Meja Nonaktif --}}
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white border-0 py-3">
            <h5 class="mb-1">
                <i class="fas fa-chair me-2 text-secondary"></i>
                Data Meja Nonaktif
            </h5>
            <small class="text-muted">
                Daftar meja yang sedang berstatus nonaktif.
            </small>
        </div>

        <div class="card-body">
            {{-- Filter Meja Nonaktif --}}
            <div id="inactiveTableFilters" class="d-flex flex-wrap align-items-center gap-2">
                <select id="inactiveTableCanteen"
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
                    id="resetInactiveTableFilters"
                    class="btn btn-outline-secondary btn-sm">
                    <i class="fas fa-undo me-1"></i> Reset Filter
                </button>

            </div>
            <div class="table-responsive" id="tablesInactiveTableContainer">
                {!! $dataTable->table([
                    'class' => 'table table-hover align-middle mb-0',
                ]) !!}
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    @vite('resources/js/pages/tables/inactive.js')
    {!! $dataTable->scripts() !!}
@endpush
