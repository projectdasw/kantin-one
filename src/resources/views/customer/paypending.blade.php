@extends('layouts.app')
@section('title', __('Menunggu Pembayaran'))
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
                <span class="badge bg-warning-subtle text-warning-emphasis rounded-pill px-3 py-2 fw-semibold">{{ __('Menunggu') }}</span>
            </div>
        </header>

        <main class="container d-flex align-items-center justify-content-center flex-grow-1 px-3 py-5">
            <div class="card border-0 shadow-sm rounded-4 p-4 p-md-5 text-center" style="max-width: 460px; width: 100%;">
                <span class="d-inline-flex align-items-center justify-content-center rounded-circle bg-warning-subtle text-warning-emphasis mx-auto mb-3" style="width: 76px; height: 76px; font-size: 2rem;">
                    <i class="fa-solid fa-clock"></i>
                </span>
                <h3 class="fw-bold text-dark mb-2">{{ __('Menunggu Pembayaran') }}</h3>
                <p class="text-muted small mb-4">
                    {{ __('Pembayaran Anda belum selesai. Silakan lanjutkan pembayaran sebelum batas waktu berakhir.') }}
                </p>
                <div class="d-grid gap-2">
                    <a href="{{ route('customer.payment') }}" class="btn btn-warning text-dark rounded-pill py-2 fw-semibold">
                        <i class="fa-solid fa-qrcode me-1"></i>
                        {{ __('Lanjutkan Pembayaran') }}
                    </a>
                    <a href="{{ route('customer.index') }}" class="btn btn-light border rounded-pill py-2 fw-semibold">
                        {{ __('Kembali ke Beranda') }}
                    </a>
                </div>
            </div>
        </main>
    </div>
@endsection
