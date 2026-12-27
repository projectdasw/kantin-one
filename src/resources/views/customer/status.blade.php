@extends('layouts.customerorders')

@section('title', __('Lacak Pesanan'))

@section('customer-content')
    {{-- Compact Top Header --}}
    <div class="d-flex justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h4 class="fw-bold mb-0 text-dark" style="letter-spacing: -0.02em;">
                {{ __('Lacak Pesanan') }}
            </h4>
            <p class="text-muted small mb-0">
                {{ __('Pantau status pesananmu dari setiap outlet secara langsung.') }}
            </p>
        </div>

        <a href="{{ route('customer.tenants') }}" class="btn btn-sm btn-white bg-white border rounded-pill px-3 fw-semibold text-dark flex-shrink-0">
            <i class="fa-solid fa-utensils me-1"></i>
            {{ __('Pesan Lagi') }}
        </a>
    </div>

    {{-- Order Hero Summary --}}
    <div class="cust-promo-banner mb-3" style="background: linear-gradient(125deg, #059669 0%, #047857 60%, #064e3b 100%); box-shadow: 0 10px 24px rgba(5, 150, 105, 0.2);">
        <div class="d-flex justify-content-between align-items-start gap-3 position-relative" style="z-index: 1;">
            <div class="min-w-0">
                <div class="small" style="opacity: 0.85;">{{ __('Nomor Pesanan') }}</div>
                <div class="fw-bold fs-5 font-monospace text-truncate">{{ $order->order_number }}</div>
                <div class="small mt-1" style="opacity: 0.92;">
                    <i class="fa-solid fa-user me-1"></i>{{ $order->customer_name }}
                </div>
            </div>
            <div class="cust-promo-icon">
                <i class="fa-solid fa-bag-shopping"></i>
            </div>
        </div>
    </div>

    {{-- Compact Summary Pills --}}
    <div class="row g-2 mb-4">
        <div class="col-6 col-lg-3">
            <div class="cust-card p-3 h-100">
                <div class="text-muted" style="font-size: 0.72rem;"><i class="fa-solid fa-wallet text-primary me-1"></i>{{ __('Pembayaran') }}</div>
                <div class="fw-bold text-dark small mt-1">{{ strtoupper($order->payment?->payment_method ?? '-') }}</div>
            </div>
        </div>

        <div class="col-6 col-lg-3">
            <div class="cust-card p-3 h-100">
                <div class="text-muted" style="font-size: 0.72rem;"><i class="fa-solid fa-utensils text-primary me-1"></i>{{ __('Layanan') }}</div>
                <div class="fw-bold text-dark small mt-1">
                    @switch($order->service_type)
                        @case('dine_in') {{ __('Dine In') }} @break
                        @case('take_away') {{ __('Take Away') }} @break
                        @case('after_activity') {{ __('Pesanan Terjadwal') }} @break
                        @default -
                    @endswitch
                </div>
                @if ($order->service_type === 'after_activity' && $order->pickup_date && $order->pickup_time)
                    <div class="text-success" style="font-size: 0.7rem;">
                        {{ \Carbon\Carbon::parse($order->pickup_date)->timezone('Asia/Jakarta')->translatedFormat('d M Y') }},
                        {{ \Carbon\Carbon::parse($order->pickup_time)->format('H:i') }} WIB
                    </div>
                @endif
            </div>
        </div>

        <div class="col-6 col-lg-3">
            <div class="cust-card p-3 h-100">
                <div class="text-muted" style="font-size: 0.72rem;"><i class="fa-solid fa-store text-primary me-1"></i>{{ __('Outlet') }}</div>
                <div class="fw-bold text-dark small mt-1">{{ __(':count Outlet', ['count' => $order->tenantOrders->count()]) }}</div>
            </div>
        </div>

        <div class="col-6 col-lg-3">
            <div class="cust-card p-3 h-100 bg-success-subtle border-success-subtle">
                <div class="text-success" style="font-size: 0.72rem;"><i class="fa-solid fa-receipt me-1"></i>{{ __('Total') }}</div>
                <div class="fw-bold text-success mt-1" style="font-size: 0.96rem; font-variant-numeric: tabular-nums;">
                    Rp {{ number_format((float) $order->total, 0, ',', '.') }}
                </div>
            </div>
        </div>
    </div>

    {{-- Per-Outlet Tracking Cards --}}
    <div class="row row-cols-1 row-cols-lg-2 g-3">
        @forelse ($order->tenantOrders as $tenantOrder)
            @php
                $statusSteps = [
                    'pending' => 1,
                    'preparing' => 2,
                    'ready' => 3,
                    'completed' => 4,
                ];
                $currentStep = $statusSteps[$tenantOrder->status] ?? 0;
                $timeline = [
                    ['label' => __('Pesanan diterima'), 'time' => $tenantOrder->created_at, 'step' => 1],
                    ['label' => __('Sedang diproses'), 'time' => $tenantOrder->accepted_at, 'step' => 2],
                    ['label' => __('Siap diambil'), 'time' => $tenantOrder->ready_at, 'step' => 3],
                    ['label' => __('Pesanan selesai'), 'time' => $tenantOrder->completed_at, 'step' => 4],
                ];
            @endphp

            <div class="col">
                <div class="cust-card overflow-hidden h-100">
                    {{-- Outlet Header --}}
                    <div class="px-3 py-2 bg-light border-bottom d-flex justify-content-between align-items-center gap-2">
                        <div class="d-flex align-items-center gap-2 min-w-0">
                            <span class="rounded-3 bg-white border text-primary d-inline-flex align-items-center justify-content-center flex-shrink-0" style="width: 34px; height: 34px;">
                                <i class="fa-solid fa-store"></i>
                            </span>
                            <div class="lh-sm min-w-0">
                                <div class="fw-bold text-dark text-truncate" style="font-size: 0.94rem;">
                                    {{ $tenantOrder->outlet?->name ?? __('Outlet') }}
                                </div>
                                <div class="text-muted font-monospace" style="font-size: 0.72rem;">
                                    {{ $tenantOrder->order_number }}
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="p-3">
                        {{-- Pickup Code --}}
                        <div class="rounded-4 p-3 text-center mb-3 bg-success-subtle border border-success-subtle">
                            <div class="text-muted small">{{ __('Tunjukkan Kode Pengambilan') }}</div>
                            <div class="fs-2 fw-bold text-success font-monospace" style="letter-spacing: 0.12em;">
                                {{ $tenantOrder->pickup_code }}
                            </div>
                        </div>

                        {{-- Live Progress Timeline --}}
                        <div class="mb-3" data-tracking-progress="{{ $tenantOrder->id }}">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <span class="fw-bold small text-dark">{{ __('Progres Pesanan') }}</span>
                                <span
                                    data-tracking-status
                                    class="badge rounded-pill px-3 py-1
                                        @if ($tenantOrder->status === 'pending') bg-warning text-dark
                                        @elseif ($tenantOrder->status === 'preparing') bg-info text-dark
                                        @elseif ($tenantOrder->status === 'ready') bg-success
                                        @elseif ($tenantOrder->status === 'completed') bg-secondary
                                        @else bg-light text-dark
                                        @endif"
                                >
                                    {{ [
                                        'pending' => __('Menunggu Konfirmasi'),
                                        'preparing' => __('Sedang Diproses'),
                                        'ready' => __('Siap Diambil'),
                                        'completed' => __('Selesai'),
                                    ][$tenantOrder->status] ?? __('Tidak Diketahui') }}
                                </span>
                            </div>

                            <div class="d-flex flex-column gap-3">
                                @foreach ($timeline as $step)
                                    <div class="d-flex align-items-start gap-3">
                                        <div
                                            data-tracking-step="{{ $step['step'] }}"
                                            class="rounded-circle d-flex justify-content-center align-items-center flex-shrink-0 {{ $currentStep >= $step['step'] ? 'bg-success text-white' : 'bg-light text-muted border' }}"
                                            style="width: 28px; height: 28px;"
                                        >
                                            <i class="fa-solid {{ $currentStep >= $step['step'] ? 'fa-check' : 'fa-circle' }}" style="font-size: 10px;"></i>
                                        </div>
                                        <div>
                                            <div data-tracking-label="{{ $step['step'] }}" class="small fw-semibold {{ $currentStep >= $step['step'] ? 'text-success' : 'text-muted' }}">
                                                {{ $step['label'] }}
                                            </div>
                                            <div class="text-muted" data-tracking-time="{{ $step['step'] }}" style="font-size: 11px;">
                                                @if ($step['time'])
                                                    {{ $step['time']->timezone('Asia/Jakarta')->format('d M Y, H:i') }} WIB
                                                @endif
                                            </div>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>

                        {{-- Item Summary --}}
                        <div class="border-top pt-3 mt-3">
                            <div class="d-flex flex-column gap-2 mb-2">
                                @foreach ($tenantOrder->items as $item)
                                    <div class="d-flex justify-content-between align-items-center small">
                                        <span class="text-muted text-truncate me-2">{{ $item->product_name }} × {{ $item->quantity }}</span>
                                        <span class="fw-semibold text-dark flex-shrink-0" style="font-variant-numeric: tabular-nums;">
                                            Rp {{ number_format((float) $item->subtotal, 0, ',', '.') }}
                                        </span>
                                    </div>
                                @endforeach
                            </div>

                            <div class="d-flex justify-content-between align-items-center pt-2 border-top small">
                                <span class="fw-semibold text-muted">{{ __('Subtotal Outlet') }}</span>
                                <strong class="text-dark" style="font-variant-numeric: tabular-nums;">
                                    Rp {{ number_format((float) $tenantOrder->subtotal, 0, ',', '.') }}
                                </strong>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-12">
                <div class="cust-empty">
                    <div class="cust-empty-icon">
                        <i class="fa-solid fa-receipt"></i>
                    </div>
                    <h6 class="fw-bold text-dark mb-0">{{ __('Belum ada rincian pesanan outlet.') }}</h6>
                </div>
            </div>
        @endforelse
    </div>
@endsection
