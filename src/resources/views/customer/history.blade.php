@extends('layouts.customerorders')

@section('title', __('Riwayat Pesanan'))

@section('customer-content')
    @php
        $activeFilter = $filter ?? 'all';
        $searchValue = $search ?? old('search', '');
    @endphp

    {{-- Header --}}
    <div class="d-flex justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h4 class="fw-bold mb-0 text-dark" style="letter-spacing: -0.02em;">
                {{ __('Riwayat Pesanan') }}
            </h4>
            <p class="text-muted small mb-0">
                {{ __('Cari dan pantau transaksi pemesananmu.') }}
            </p>
        </div>

        <a href="{{ route('customer.tenants') }}" class="btn btn-sm btn-primary rounded-pill px-3 fw-semibold flex-shrink-0">
            <i class="fa-solid fa-plus me-1"></i>
            {{ __('Pesan') }}
        </a>
    </div>

    {{-- Search & Scrollable Filter Chips --}}
    <form action="{{ route('customer.history.search') }}" method="POST" class="mb-4">
        @csrf

        <div class="d-flex gap-2 mb-3">
            <div class="cust-search-wrap flex-grow-1">
                <i class="fa-solid fa-magnifying-glass cust-search-icon"></i>
                <input
                    type="search"
                    name="search"
                    class="form-control cust-search-input"
                    placeholder="{{ __('Cari nama pemesan atau nomor pesanan...') }}"
                    value="{{ $searchValue }}"
                    maxlength="150"
                    autocomplete="off"
                >
            </div>
            <button type="submit" name="filter" value="{{ $activeFilter }}" class="btn btn-primary rounded-pill px-4 fw-semibold flex-shrink-0">
                {{ __('Cari') }}
            </button>
        </div>

        <div class="cust-chips-scroll">
            <button type="submit" name="filter" value="all" class="cust-chip {{ $activeFilter === 'all' ? 'active' : '' }}">
                {{ __('Semua') }}
            </button>
            <button type="submit" name="filter" value="processing" class="cust-chip {{ $activeFilter === 'processing' ? 'active' : '' }}">
                {{ __('Sedang Diproses') }}
            </button>
            <button type="submit" name="filter" value="pending" class="cust-chip {{ $activeFilter === 'pending' ? 'active' : '' }}">
                {{ __('Tertunda') }}
            </button>
            <button type="submit" name="filter" value="completed" class="cust-chip {{ $activeFilter === 'completed' ? 'active' : '' }}">
                {{ __('Selesai') }}
            </button>
            <button type="submit" name="filter" value="failed" class="cust-chip {{ $activeFilter === 'failed' ? 'active' : '' }}">
                {{ __('Gagal') }}
            </button>
        </div>
    </form>

    @if (session('warning'))
        <div class="alert alert-warning rounded-4 border-0 shadow-sm mb-3">
            <i class="fa-solid fa-triangle-exclamation me-1"></i>
            {{ session('warning') }}
        </div>
    @endif

    @isset($orders)
        <div class="d-flex flex-column gap-3">
            @forelse ($orders as $order)
                @php
                    $paymentStatus = $order->payment?->status ?? 'unknown';
                    if (
                        $paymentStatus === 'pending'
                        && $order->payment?->expires_at
                        && $order->payment->expires_at->isPast()
                    ) {
                        $paymentStatus = 'expired';
                    }

                    $statusLabels = [
                        'pending' => __('Tertunda'),
                        'paid' => __('Sedang Diproses'),
                        'failed' => __('Gagal'),
                        'expired' => __('Kedaluwarsa'),
                        'unknown' => __('Tidak Tersedia'),
                    ];

                    $statusClasses = [
                        'pending' => 'bg-warning-subtle text-warning-emphasis',
                        'paid' => 'bg-info-subtle text-info-emphasis',
                        'failed' => 'bg-danger-subtle text-danger',
                        'expired' => 'bg-secondary-subtle text-secondary',
                        'unknown' => 'bg-secondary-subtle text-secondary',
                    ];

                    $isCompleted = $order->tenantOrders->isNotEmpty()
                        && $order->tenantOrders->every(fn ($tenantOrder) => $tenantOrder->status === 'completed');
                @endphp

                <div class="cust-card p-3">
                    <div class="d-flex justify-content-between align-items-start gap-2 pb-2 mb-2 border-bottom">
                        <div class="d-flex align-items-center gap-2 min-w-0">
                            <span class="rounded-3 bg-primary-subtle text-primary d-inline-flex align-items-center justify-content-center flex-shrink-0" style="width: 36px; height: 36px;">
                                <i class="fa-solid fa-receipt"></i>
                            </span>
                            <div class="lh-sm min-w-0">
                                <div class="fw-bold text-dark font-monospace text-truncate" style="font-size: 0.88rem;">
                                    {{ $order->order_number }}
                                </div>
                                <div class="text-muted" style="font-size: 0.72rem;">
                                    {{ $order->created_at->format('d M Y, H:i') }}
                                </div>
                            </div>
                        </div>

                        <span class="badge rounded-pill px-2 py-1 flex-shrink-0 {{ $isCompleted ? 'bg-success-subtle text-success' : ($statusClasses[$paymentStatus] ?? $statusClasses['unknown']) }}" style="font-size: 0.7rem;">
                            {{ $isCompleted ? __('Selesai') : ($statusLabels[$paymentStatus] ?? __('Tidak Tersedia')) }}
                        </span>
                    </div>

                    <div class="d-flex justify-content-between align-items-center gap-2">
                        <div class="min-w-0">
                            <div class="text-muted" style="font-size: 0.7rem;">{{ __('Pemesan') }}</div>
                            <div class="fw-semibold text-dark small text-truncate">{{ $order->customer_name }}</div>
                        </div>

                        <div class="text-end flex-shrink-0">
                            <div class="text-muted" style="font-size: 0.7rem;">{{ __('Total') }}</div>
                            <div class="fw-bold text-primary" style="font-size: 0.96rem; font-variant-numeric: tabular-nums;">
                                Rp {{ number_format((float) $order->total, 0, ',', '.') }}
                            </div>
                        </div>
                    </div>
                </div>
            @empty
                <div class="cust-empty">
                    <div class="cust-empty-icon">
                        <i class="fa-solid fa-file-invoice"></i>
                    </div>
                    <h6 class="fw-bold text-dark mb-1">{{ __('Pesanan tidak ditemukan') }}</h6>
                    <p class="text-muted small mb-0">
                        {{ __('Tidak ada pesanan yang sesuai dengan pencarian dan filter Anda.') }}
                    </p>
                </div>
            @endforelse
        </div>
    @else
        <div class="cust-empty">
            <div class="cust-empty-icon">
                <i class="fa-solid fa-magnifying-glass"></i>
            </div>
            <h6 class="fw-bold text-dark mb-1">{{ __('Cari Riwayat Pesanan') }}</h6>
            <p class="text-muted small mb-0">
                {{ __('Masukkan nama pemesan atau nomor pesanan untuk melihat riwayat transaksi.') }}
            </p>
        </div>
    @endisset
@endsection
