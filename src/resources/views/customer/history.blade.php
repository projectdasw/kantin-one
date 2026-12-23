@extends('layouts.customerorders')

@section('title', __('Riwayat Pesanan'))

@section('customer-content')
    @php
        $activeFilter = $filter ?? 'all';
        $searchValue = $search ?? old('search', '');
    @endphp

    {{-- Header --}}
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end gap-3 mb-4">
        <div class="d-flex align-items-center gap-3">
            <span class="cust-page-icon">
                <i class="fa-solid fa-clock-rotate-left"></i>
            </span>
            <div>
                <h2 class="fw-bold mb-0 text-dark">
                    {{ __('Riwayat') }} <span class="text-primary">{{ __('Pesanan') }}</span>
                </h2>
                <p class="text-muted small mb-0">
                    {{ __('Cari dan pantau seluruh transaksi pemesanan Anda.') }}
                </p>
            </div>
        </div>

        <a href="{{ route('customer.index') }}" class="btn btn-sm btn-primary rounded-pill px-3 fw-semibold align-self-start align-self-md-auto">
            <i class="fa-solid fa-plus me-1"></i>
            {{ __('Buat Pesanan Baru') }}
        </a>
    </div>

    <div class="cust-card p-3 p-md-4">
        {{-- Search & Filter Form --}}
        <form action="{{ route('customer.history.search') }}" method="POST" class="mb-4">
            @csrf

            <div class="input-group input-group-sm mb-3">
                <span class="input-group-text bg-white border-end-0 text-muted">
                    <i class="fa-solid fa-magnifying-glass"></i>
                </span>
                <input
                    type="search"
                    name="search"
                    class="form-control border-start-0"
                    placeholder="{{ __('Cari nama pemesan atau nomor pesanan...') }}"
                    value="{{ $searchValue }}"
                    maxlength="150"
                >
                <button type="submit" name="filter" value="{{ $activeFilter }}" class="btn btn-primary px-4 fw-semibold">
                    {{ __('Cari') }}
                </button>
            </div>

            <div class="d-flex flex-wrap gap-2">
                <button type="submit" name="filter" value="all" class="btn btn-sm cust-pill {{ $activeFilter === 'all' ? 'btn-dark' : 'btn-light border text-muted' }}">
                    {{ __('Semua') }}
                </button>
                <button type="submit" name="filter" value="processing" class="btn btn-sm cust-pill {{ $activeFilter === 'processing' ? 'btn-info text-dark' : 'btn-light border text-muted' }}">
                    {{ __('Sedang Diproses') }}
                </button>
                <button type="submit" name="filter" value="pending" class="btn btn-sm cust-pill {{ $activeFilter === 'pending' ? 'btn-warning text-dark' : 'btn-light border text-muted' }}">
                    {{ __('Tertunda') }}
                </button>
                <button type="submit" name="filter" value="completed" class="btn btn-sm cust-pill {{ $activeFilter === 'completed' ? 'btn-success' : 'btn-light border text-muted' }}">
                    {{ __('Selesai') }}
                </button>
                <button type="submit" name="filter" value="failed" class="btn btn-sm cust-pill {{ $activeFilter === 'failed' ? 'btn-danger' : 'btn-light border text-muted' }}">
                    {{ __('Gagal') }}
                </button>
            </div>
        </form>

        @if (session('warning'))
            <div class="alert alert-warning rounded-3 border-0 shadow-sm mb-3">
                <i class="fa-solid fa-triangle-exclamation me-1"></i>
                {{ session('warning') }}
            </div>
        @endif

        @isset($orders)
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

                <div class="border rounded-4 p-3 p-md-4 mb-3 bg-white">
                    <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
                        <div>
                            <div class="text-muted" style="font-size: 11px;">{{ __('Nomor Pesanan') }}</div>
                            <div class="fw-bold text-primary font-monospace">{{ $order->order_number }}</div>
                        </div>

                        <span class="badge rounded-pill px-3 py-1 {{ $isCompleted ? 'bg-success-subtle text-success' : ($statusClasses[$paymentStatus] ?? $statusClasses['unknown']) }}">
                            {{ $isCompleted ? __('Selesai') : ($statusLabels[$paymentStatus] ?? __('Tidak Tersedia')) }}
                        </span>
                    </div>

                    <div class="row g-2 small mb-3">
                        <div class="col-6 col-sm-4">
                            <div class="text-muted" style="font-size: 11px;">{{ __('Nama Pemesan') }}</div>
                            <div class="fw-semibold text-dark">{{ $order->customer_name }}</div>
                        </div>
                        <div class="col-6 col-sm-4">
                            <div class="text-muted" style="font-size: 11px;">{{ __('Tanggal Pesanan') }}</div>
                            <div class="fw-semibold text-dark">{{ $order->created_at->format('d/m/Y H:i') }}</div>
                        </div>
                        <div class="col-12 col-sm-4 text-sm-end">
                            <div class="text-muted" style="font-size: 11px;">{{ __('Total Pesanan') }}</div>
                            <div class="fw-bold text-dark fs-6" style="font-variant-numeric: tabular-nums;">
                                Rp {{ number_format((float) $order->total, 0, ',', '.') }}
                            </div>
                        </div>
                    </div>
                </div>
            @empty
                <div class="cust-empty">
                    <div class="display-6 text-secondary mb-2">
                        <i class="fa-solid fa-file-invoice"></i>
                    </div>
                    <h6 class="fw-semibold text-dark mb-1">{{ __('Pesanan tidak ditemukan') }}</h6>
                    <p class="text-muted small mb-0">
                        {{ __('Tidak ada pesanan yang sesuai dengan pencarian dan filter Anda.') }}
                    </p>
                </div>
            @endforelse
        @else
            <div class="cust-empty">
                <div class="display-6 text-secondary mb-2">
                    <i class="fa-solid fa-magnifying-glass"></i>
                </div>
                <h6 class="fw-semibold text-dark mb-1">{{ __('Cari Riwayat Pesanan') }}</h6>
                <p class="text-muted small mb-0">
                    {{ __('Masukkan nama pemesan atau nomor pesanan untuk melihat riwayat transaksi Anda.') }}
                </p>
            </div>
        @endisset
    </div>
@endsection
