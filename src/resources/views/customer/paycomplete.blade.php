@extends('layouts.app')
@section('title', __('Pembayaran Berhasil'))
@section('content')
    <div class="min-vh-100 d-flex flex-column" style="background: #f5f7fb;">
        <header class="bg-white border-bottom">
            <div class="container px-3 px-md-4 py-2 d-flex justify-content-between align-items-center">
                <a href="{{ route('customer.index') }}" class="d-flex align-items-center text-decoration-none text-dark gap-2">
                    <span class="rounded-3 d-inline-flex align-items-center justify-content-center text-white" style="width: 36px; height: 36px; background: linear-gradient(135deg, #2563eb, #1d4ed8);">
                        <i class="fa-solid fa-utensils"></i>
                    </span>
                    <span class="fw-bold fs-5">Kantin<span class="text-primary">.ONE</span></span>
                </a>
                <span class="badge bg-success-subtle text-success rounded-pill px-3 py-2 fw-semibold">{{ __('Lunas') }}</span>
            </div>
        </header>

        <main class="container d-flex align-items-center justify-content-center flex-grow-1 px-3 py-5">
            <div class="card border-0 shadow-sm rounded-4 p-4 p-md-5 text-center" style="max-width: 460px; width: 100%;">
                <span class="d-inline-flex align-items-center justify-content-center rounded-circle bg-success-subtle text-success mx-auto mb-3" style="width: 76px; height: 76px; font-size: 2rem;">
                    <i class="fa-solid fa-circle-check"></i>
                </span>
                <h3 class="fw-bold text-dark mb-2">{{ __('Pembayaran Berhasil') }}</h3>
                <p class="text-muted small mb-4">
                    {{ __('Pembayaran Anda telah terverifikasi. Pesanan sedang diteruskan ke outlet pilihan Anda.') }}
                </p>
                <div class="d-grid gap-2">
                    <a href="{{ route('customer.status') }}" class="btn btn-success rounded-pill py-2 fw-semibold">
                        <i class="fa-solid fa-location-crosshairs me-1"></i>
                        {{ __('Lacak Pesanan') }}
                    </a>
                    <a href="{{ route('customer.index') }}" class="btn btn-light border rounded-pill py-2 fw-semibold">
                        {{ __('Kembali ke Beranda') }}
                    </a>
                </div>
            </div>
        </main>
    </div>
@endsection
