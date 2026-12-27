@extends('layouts.app')

@section('title', __('Pembayaran'))

@section('content')
    <div class="min-vh-100 pb-5" style="background: #f5f7fb;">
        {{-- Minimal Top Bar --}}
        <header class="sticky-top bg-white border-bottom" style="backdrop-filter: blur(12px); -webkit-backdrop-filter: blur(12px);">
            <div class="container px-3 px-md-4 py-2 d-flex justify-content-between align-items-center">
                <a href="{{ route('customer.index') }}" class="d-flex align-items-center text-decoration-none text-dark gap-2">
                    <span class="rounded-3 d-inline-flex align-items-center justify-content-center text-white" style="width: 36px; height: 36px; background: linear-gradient(135deg, #2563eb, #1d4ed8); box-shadow: 0 4px 10px rgba(37, 99, 235, 0.25);">
                        <i class="fa-solid fa-utensils"></i>
                    </span>
                    <span class="fw-bold fs-5">Kantin<span class="text-primary">.ONE</span></span>
                </a>
                <span class="badge bg-primary-subtle text-primary rounded-pill px-3 py-2 fw-semibold" style="font-size: 0.72rem;">
                    <i class="fa-solid fa-shield-halved me-1"></i>
                    {{ __('Pembayaran Aman') }}
                </span>
            </div>
        </header>

        <main class="container px-3 px-md-4 pt-4" style="max-width: 500px;">
            {{-- Order Status Banner --}}
            <div class="rounded-4 text-white p-4 mb-3 text-center position-relative overflow-hidden" style="background: linear-gradient(135deg, #2563eb 0%, #1d4ed8 60%, #0f172a 100%); box-shadow: 0 12px 26px rgba(37, 99, 235, 0.22);">
                <span class="d-inline-flex align-items-center justify-content-center rounded-circle mb-2" style="width: 56px; height: 56px; font-size: 1.4rem; background: rgba(255, 255, 255, 0.18);">
                    <i class="fa-solid fa-qrcode"></i>
                </span>
                <h4 class="fw-bold mb-1">{{ __('Selesaikan Pembayaran') }}</h4>
                <p class="small mb-0" style="opacity: 0.88;">
                    {{ __('Scan QRIS di bawah sebelum batas waktu berakhir.') }}
                </p>
                @if ($order->order_number ?? null)
                    <div class="badge rounded-pill px-3 py-1 mt-2 font-monospace" style="background: rgba(255, 255, 255, 0.18); color: #fff; font-size: 0.75rem;">
                        {{ $order->order_number }}
                    </div>
                @endif
            </div>

            @if ($order->service_type === 'after_activity' && $order->pickup_date && $order->pickup_time)
                <div class="bg-success-subtle text-success border border-success-subtle rounded-4 p-3 mb-3 d-flex align-items-center gap-3">
                    <i class="fa-solid fa-calendar-check fs-4 flex-shrink-0"></i>
                    <div class="small">
                        <div class="fw-bold">{{ __('Jadwal Pengambilan') }}</div>
                        <div>
                            {{ \Carbon\Carbon::parse($order->pickup_date)->translatedFormat('d F Y') }} ·
                            {{ \Carbon\Carbon::parse($order->pickup_time)->format('H:i') }} WIB
                        </div>
                    </div>
                </div>
            @endif

            {{-- Main QRIS Card --}}
            <div class="card border-0 rounded-4 p-4" style="box-shadow: 0 4px 20px rgba(15, 23, 42, 0.06);">
                <div class="d-flex justify-content-between align-items-center bg-light border rounded-4 px-3 py-3 mb-3">
                    <span class="small fw-semibold text-muted">{{ __('Total Pembayaran') }}</span>
                    <strong class="fs-4 text-primary" style="font-variant-numeric: tabular-nums;">
                        Rp {{ number_format((float) $payment->amount, 0, ',', '.') }}
                    </strong>
                </div>

                @if ($payment->status === 'pending')
                    <div class="rounded-4 text-center py-2 px-3 mb-3 small bg-warning-subtle text-warning-emphasis border border-warning-subtle">
                        <div class="fw-semibold">{{ __('Batas Waktu Pembayaran') }}</div>
                        <div class="fw-bold fs-6 mt-1 font-monospace" id="payment-countdown" data-expires-at="{{ $payment->expires_at?->timestamp }}">
                            {{ __('Memuat waktu pembayaran...') }}
                        </div>
                    </div>
                @elseif ($payment->status === 'paid')
                    <div class="alert alert-success rounded-4 text-center fw-semibold py-2 mb-3 border-0">
                        <i class="fa-solid fa-circle-check me-1"></i>
                        {{ __('Pembayaran berhasil!') }}
                    </div>
                @else
                    <div class="alert alert-secondary rounded-4 text-center fw-semibold py-2 mb-3 border-0">
                        {{ __('Status pembayaran: :status', ['status' => ucfirst($payment->status)]) }}
                    </div>
                @endif

                <div class="text-center mb-3 p-3 rounded-4 border bg-white">
                    <img src="{{ asset('img-dummy/qris.png') }}" class="img-fluid mb-2" style="max-width: 130px;" alt="QRIS">
                    <div>
                        <img src="{{ asset('img-dummy/qrcode.jpg') }}" class="img-fluid rounded-3" style="max-width: 230px;" alt="{{ __('Kode QR Pembayaran') }}">
                    </div>
                </div>

                <div class="p-2 px-3 rounded-3 bg-info-subtle text-info-emphasis small text-center mb-3">
                    <i class="fa-solid fa-circle-info me-1"></i>
                    {{ __('Ini adalah QRIS simulasi untuk pengujian. Tidak digunakan untuk pembayaran sungguhan.') }}
                </div>

                @if ($payment->status === 'pending')
                    <div class="d-grid gap-2">
                        <form action="{{ route('customer.payment.simulate') }}" method="POST">
                            @csrf
                            <button type="submit" class="btn btn-success rounded-pill py-2 w-100 fw-semibold">
                                <i class="fa-solid fa-circle-check me-1"></i>
                                {{ __('Simulasikan Pembayaran Berhasil') }}
                            </button>
                        </form>

                        @if (app()->environment(['local', 'testing']))
                            <form action="{{ route('customer.payment.simulate-failure') }}" method="POST">
                                @csrf
                                <button type="submit" class="btn btn-outline-danger rounded-pill py-2 w-100 fw-semibold">
                                    <i class="fa-solid fa-circle-xmark me-1"></i>
                                    {{ __('Simulasikan Pembayaran Gagal') }}
                                </button>
                            </form>
                        @endif
                    </div>
                @endif
            </div>
        </main>
    </div>
@endsection
