@extends('layouts.dashboard')

@section('page-title', 'Edit Outlet')
@section('page-description', 'Perbarui data Outlet ' . $outlet->name . '.')

@section('page-actions')
    <a href="{{ route('outlets.show') }}" class="btn btn-outline-secondary">
        <i class="fas fa-arrow-left me-1"></i> Kembali
    </a>
@endsection

@section('dashboard-content')
    <div class="row">
        <div class="col-xl-9 col-lg-10">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white py-3">
                    <h5 class="mb-1">Form Edit Outlet</h5>
                    <small class="text-muted">Perbarui informasi outlet berikut.</small>
                </div>
                <div class="card-body">
                    <form action="{{ route('outlets.update') }}" method="POST">
                        @csrf
                        @method('PUT')
                        @include('outlets.partials.form')
                        <hr class="my-4">
                        <div class="d-flex justify-content-end gap-2">
                            <a href="{{ route('outlets.show') }}" class="btn btn-light">Batal</a>
                            <button type="submit" class="btn btn-primary">
                                <i class="fas fa-save me-1"></i> Simpan Perubahan
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
