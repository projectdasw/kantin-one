@extends('layouts.dashboard')

@section('page-title', 'Tambah Outlet')
@section('page-description', 'Tambahkan outlet baru dan pilih tenant pemiliknya.')

@section('page-actions')
    <a href="{{ route('outlets.index') }}" class="btn btn-outline-secondary">
        <i class="fas fa-arrow-left me-1"></i> Kembali
    </a>
@endsection

@section('dashboard-content')
    <div class="row">
        <div class="col-xl-9 col-lg-10">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white py-3">
                    <h5 class="mb-1">Form Tambah Outlet</h5>
                    <small class="text-muted">Lengkapi informasi outlet berikut.</small>
                </div>
                <div class="card-body">
                    @if ($tenants->isEmpty())
                        <div class="alert alert-warning mb-0">
                            Belum ada tenant aktif. Tambahkan atau aktifkan tenant terlebih dahulu.
                        </div>
                    @else
                        <form action="{{ route('outlets.store') }}" method="POST">
                            @csrf
                            @include('outlets.partials.form')
                            <hr class="my-4">
                            <div class="d-flex justify-content-end gap-2">
                                <a href="{{ route('outlets.index') }}" class="btn btn-light">Batal</a>
                                <button type="submit" class="btn btn-primary">
                                    <i class="fas fa-save me-1"></i> Simpan Outlet
                                </button>
                            </div>
                        </form>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection
