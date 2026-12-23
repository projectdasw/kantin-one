@extends('layouts.app')
@section('title', __('Pembayaran Kedaluwarsa'))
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
                <span class="badge bg-secondary-subtle text-secondary rounded-pill px-3 py-2 fw-semibold">{{ __('Kedaluwarsa') }}</span>
            </div>
        </header>

        <main class="container d-flex align-items-center justify-content-center flex-grow-1 px-3 py-5">
            <div class="card border-0 shadow-sm rounded-4 p-4 p-md-5 text-center" style="max-width: 460px; width: 100%;">
                <span class="d-inline-flex align-items-center justify-content-center rounded-circle bg-secondary-subtle text-secondary mx-auto mb-3" style="width: 76px; height: 76px; font-size: 2rem;">
                    <i class="fa-solid fa-hourglass-end"></i>
                </span>
                <h3 class="fw-bold text-dark mb-2">{{ __('Pembayaran Kedaluwarsa') }}</h3>
                <p class="text-muted small mb-4">
                    {{ __('Batas waktu pembayaran telah berakhir. Anda dapat membuat ulang pembayaran atau memulai pesanan baru.') }}
                </p>
                <div class="d-grid gap-2">
                    <form action="{{ route('customer.payment.retry') }}" method="POST">
                        @csrf
                        <button type="submit" class="btn btn-primary rounded-pill py-2 w-100 fw-semibold">
                            <i class="fa-solid fa-rotate-right me-1"></i>
                            {{ __('Bayar Ulang') }}
                        </button>
                    </form>
                    <a href="{{ route('customer.index') }}" class="btn btn-light border rounded-pill py-2 fw-semibold">
                        {{ __('Pesan Ulang') }}
                    </a>
                </div>
            </div>
        </main>
    </div>
@endsection
