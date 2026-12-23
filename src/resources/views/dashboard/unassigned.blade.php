@extends('layouts.app')
@section('title', __('Akun Belum Terhubung'))
@section('content')
    <div class="min-vh-100 d-flex align-items-center justify-content-center p-3" style="background: #f4f6f9;">
        <div class="card border-0 shadow-sm rounded-4 p-4 p-md-5 text-center" style="max-width: 520px; width: 100%;">
            <div class="mx-auto mb-3 d-flex align-items-center justify-content-center rounded-circle bg-warning-subtle text-warning-emphasis" style="width: 72px; height: 72px; font-size: 1.75rem;">
                <i class="fa-solid fa-link-slash"></i>
            </div>

            <span class="badge bg-warning-subtle text-warning-emphasis rounded-pill px-3 py-1 mb-2 mx-auto">
                {{ $roleLabel }}
            </span>

            <h4 class="fw-bold text-dark mb-2">{{ __('Akun Belum Terhubung') }}</h4>
            <p class="text-muted small mb-4">
                {{ $message }}
            </p>

            <div class="bg-light rounded-3 p-3 text-start small mb-4">
                <div class="fw-semibold text-dark mb-1">{{ __('Detail Akun Saat Ini:') }}</div>
                <div class="text-muted">{{ __('Nama') }}: <strong class="text-dark">{{ auth()->user()?->name }}</strong></div>
                <div class="text-muted">{{ __('Email') }}: <strong class="text-dark">{{ auth()->user()?->email }}</strong></div>
                <div class="text-muted">{{ __('Tenant ID') }}: <strong class="text-danger">{{ auth()->user()?->tenant_id ?? __('Belum diisi') }}</strong></div>
                <div class="text-muted">{{ __('Outlet ID') }}: <strong class="text-danger">{{ auth()->user()?->outlet_id ?? __('Belum diisi') }}</strong></div>
            </div>

            <form action="{{ filament()->getLogoutUrl() }}" method="POST">
                @csrf
                <button type="submit" class="btn btn-danger rounded-3 px-4 w-100 fw-semibold">
                    <i class="fa-solid fa-right-from-bracket me-2"></i>
                    <span>{{ __('Keluar & Ganti Akun') }}</span>
                </button>
            </form>
        </div>
    </div>
@endsection
