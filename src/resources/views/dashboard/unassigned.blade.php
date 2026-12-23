@extends('layouts.app')
@section('title', __('Akun Belum Terhubung'))
@section('content')
    <div class="min-vh-100 d-flex align-items-center justify-content-center p-3" style="background: linear-gradient(135deg, #f5f7fb 0%, #eef2f9 100%);">
        <div class="card border shadow-sm rounded-4 p-4 p-md-5 text-center" style="max-width: 500px; width: 100%;">
            <div class="mx-auto mb-3 d-flex align-items-center justify-content-center rounded-circle bg-warning-subtle text-warning-emphasis" style="width: 76px; height: 76px; font-size: 1.9rem;">
                <i class="fa-solid fa-link-slash"></i>
            </div>

            <span class="badge bg-warning-subtle text-warning-emphasis rounded-pill px-3 py-1 fw-semibold mb-2 mx-auto">
                {{ $roleLabel }}
            </span>

            <h4 class="fw-bold text-dark mb-2">{{ __('Akun Belum Terhubung') }}</h4>
            <p class="text-muted small mb-4">
                {{ $message }}
            </p>

            <div class="bg-light border rounded-4 p-3 text-start small mb-4">
                <div class="fw-semibold text-dark mb-2">{{ __('Detail Akun Saat Ini:') }}</div>
                <div class="d-flex justify-content-between py-1 border-bottom border-light-subtle">
                    <span class="text-muted">{{ __('Nama') }}</span>
                    <strong class="text-dark text-end">{{ auth()->user()?->name }}</strong>
                </div>
                <div class="d-flex justify-content-between py-1 border-bottom border-light-subtle">
                    <span class="text-muted">{{ __('Email') }}</span>
                    <strong class="text-dark text-end text-truncate ms-2">{{ auth()->user()?->email }}</strong>
                </div>
                <div class="d-flex justify-content-between py-1 border-bottom border-light-subtle">
                    <span class="text-muted">{{ __('Tenant ID') }}</span>
                    <strong class="{{ auth()->user()?->tenant_id ? 'text-dark font-monospace' : 'text-danger' }} text-end ms-2" style="font-size: 11px;">
                        {{ auth()->user()?->tenant_id ?? __('Belum diisi') }}
                    </strong>
                </div>
                <div class="d-flex justify-content-between pt-1">
                    <span class="text-muted">{{ __('Outlet ID') }}</span>
                    <strong class="{{ auth()->user()?->outlet_id ? 'text-dark font-monospace' : 'text-danger' }} text-end ms-2" style="font-size: 11px;">
                        {{ auth()->user()?->outlet_id ?? __('Belum diisi') }}
                    </strong>
                </div>
            </div>

            <form action="{{ filament()->getLogoutUrl() }}" method="POST">
                @csrf
                <button type="submit" class="btn btn-danger rounded-pill px-4 py-2 w-100 fw-semibold">
                    <i class="fa-solid fa-right-from-bracket me-2"></i>
                    <span>{{ __('Keluar & Ganti Akun') }}</span>
                </button>
            </form>
        </div>
    </div>
@endsection
