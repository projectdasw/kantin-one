@extends('layouts.dashboard')

@section('page-title', 'Detail Outlet')
@section('page-description', 'Informasi lengkap outlet ' . $outlet->name . '.')

@section('page-actions')
    <a href="{{ route('outlets.index') }}" class="btn btn-outline-secondary me-2">
        <i class="fas fa-arrow-left me-1"></i> Kembali
    </a>
    <form action="{{ route('outlets.select-edit') }}" method="POST">
        @csrf
        <input type="hidden" name="outlet_id" value="{{ $outlet->id }}">
        <button type="submit" class="btn btn-primary">
            <i class="fas fa-edit me-1"></i> Edit Outlet
        </button>
    </form>
@endsection

@section('dashboard-content')
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white py-3">
            <div class="d-flex justify-content-between align-items-center">
                <div>
                    <h4 class="mb-1">{{ $outlet->name }}</h4>
                    <span class="text-muted">{{ $outlet->code }}</span>
                </div>
                @if ($outlet->is_active)
                    <span class="badge bg-success-subtle text-success">Aktif</span>
                @else
                    <span class="badge bg-secondary-subtle text-secondary">Nonaktif</span>
                @endif
            </div>
        </div>
        <div class="card-body">
            <div class="row g-4">
                <div class="col-md-6">
                    <small class="text-muted d-block mb-1">Tenant Pemilik</small>
                    <span class="fw-medium">{{ $outlet->tenant?->name ?? 'Tenant tidak tersedia' }}</span>
                </div>
                <div class="col-md-6">
                    <small class="text-muted d-block mb-1">Nomor Telepon</small>
                    <span class="fw-medium">{{ $outlet->phone ?: '-' }}</span>
                </div>
                <div class="col-md-6">
                    <small class="text-muted d-block mb-1">Email</small>
                    <span class="fw-medium">{{ $outlet->email ?: '-' }}</span>
                </div>
                <div class="col-md-6">
                    <small class="text-muted d-block mb-1">Lokasi</small>
                    <span class="fw-medium">{{ $outlet->location ?: '-' }}</span>
                </div>
                <div class="col-12">
                    <small class="text-muted d-block mb-1">Deskripsi</small>
                    @if ($outlet->description)
                        <div>{!! nl2br(e($outlet->description)) !!}</div>
                    @else
                        <span class="text-muted">Belum ada deskripsi.</span>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection
