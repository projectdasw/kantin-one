@extends('layouts.customerorders')
@section('title', __('Lacak Pesanan'))
@section('customer-content')
    {{-- Header --}}
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-end gap-3 mb-4">
        <div class="d-flex align-items-center gap-3">
            <span class="cust-page-icon bg-success-subtle text-success">
                <i class="fa-solid fa-location-crosshairs"></i>
            </span>
            <div>
                <h2 class="fw-bold mb-0 text-dark">
                    {{ __('Lacak') }} <span class="text-primary">{{ __('Pesanan') }}</span>
                </h2>
                <p class="text-muted small mb-0">
                    {{ __('Pantau perkembangan pesanan kamu dari setiap outlet secara langsung.') }}
                </p>
            </div>
        </div>

        <a href="{{ route('customer.index') }}" class="btn btn-sm btn-outline-secondary rounded-pill px-3 fw-semibold align-self-start align-self-md-auto">
            <i class="fa-solid fa-house me-1"></i>
            {{ __('Kembali ke Beranda') }}
        </a>
    </div>

    {{-- Order Summary Banner --}}
    <div class="cust-card p-3 p-md-4 mb-4">
        <div class="rounded-4 p-4 text-center mb-4" style="background: linear-gradient(135deg, #ecfdf5 0%, #f0fdf4 100%); border: 1px solid #bbf7d0;">
            <div class="small text-muted fw-medium mb-1">{{ __('Nomor Pesanan') }}</div>
            <div class="fs-4 fw-bold text-success font-monospace">{{ $order->order_number }}</div>
            <div class="fw-semibold text-dark mt-1">{{ $order->customer_name }}</div>
            <p class="text-muted small mb-0 mt-2">
                {{ __('Tunjukkan kode pengambilan pada masing-masing outlet saat mengambil pesanan.') }}
            </p>
        </div>

        <div class="row g-3">
            <div class="col-6 col-lg-3">
                <div class="p-3 bg-light rounded-3 h-100">
                    <div class="text-muted small mb-1"><i class="fa-solid fa-wallet text-primary me-1"></i>{{ __('Pembayaran') }}</div>
                    <div class="fw-bold text-dark">{{ strtoupper($order->payment?->payment_method ?? '-') }}</div>
                </div>
            </div>

            <div class="col-6 col-lg-3">
                <div class="p-3 bg-light rounded-3 h-100">
                    <div class="text-muted small mb-1"><i class="fa-solid fa-utensils text-primary me-1"></i>{{ __('Layanan') }}</div>
                    <div class="fw-bold text-dark">
                        @switch($order->service_type)
                            @case('dine_in') {{ __('Dine In') }} @break
                            @case('take_away') {{ __('Take Away') }} @break
                            @case('after_activity') {{ __('Pesanan Terjadwal') }} @break
                            @default -
                        @endswitch
                    </div>
                    @if ($order->service_type === 'after_activity' && $order->pickup_date && $order->pickup_time)
                        <div class="text-success small mt-1">
                            {{ \Carbon\Carbon::parse($order->pickup_date)->timezone('Asia/Jakarta')->translatedFormat('d M Y') }},
                            {{ \Carbon\Carbon::parse($order->pickup_time)->format('H:i') }} WIB
                        </div>
                    @endif
                </div>
            </div>

            <div class="col-6 col-lg-3">
                <div class="p-3 bg-light rounded-3 h-100">
                    <div class="text-muted small mb-1"><i class="fa-solid fa-store text-primary me-1"></i>{{ __('Jumlah Outlet') }}</div>
                    <div class="fw-bold text-dark">{{ __(':count Outlet', ['count' => $order->tenantOrders->count()]) }}</div>
                </div>
            </div>

            <div class="col-6 col-lg-3">
                <div class="p-3 bg-success-subtle rounded-3 h-100">
                    <div class="text-success small mb-1"><i class="fa-solid fa-receipt me-1"></i>{{ __('Total Pesanan') }}</div>
                    <div class="fw-bold text-success fs-5" style="font-variant-numeric: tabular-nums;">
                        Rp {{ number_format((float) $order->total, 0, ',', '.') }}
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Per-Outlet Tracking Cards --}}
    <div class="row row-cols-1 row-cols-md-2 g-3">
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
                <div class="cust-card p-3 p-md-4 h-100">
                    <div class="d-flex justify-content-between align-items-start gap-2 mb-3">
                        <div class="d-flex align-items-center gap-2 min-w-0">
                            <span class="rounded-3 bg-light text-primary d-inline-flex align-items-center justify-content-center flex-shrink-0" style="width: 38px; height: 38px;">
                                <i class="fa-solid fa-store"></i>
                            </span>
                            <div class="min-w-0">
                                <h6 class="fw-bold text-dark mb-0 text-truncate">{{ $tenantOrder->outlet?->name ?? __('Outlet') }}</h6>
                                <div class="text-muted small font-monospace">{{ $tenantOrder->order_number }}</div>
                            </div>
                        </div>
                    </div>

                    <div class="bg-success-subtle border border-success-subtle rounded-3 p-3 text-center mb-4">
                        <div class="text-muted small">{{ __('Kode Pengambilan') }}</div>
                        <div class="fs-3 fw-bold text-success font-monospace">{{ $tenantOrder->pickup_code }}</div>
                    </div>

                    <div class="mb-3" data-tracking-progress="{{ $tenantOrder->id }}">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <span class="fw-bold small text-dark">{{ __('Progres Pesanan') }}</span>
                            <span class="badge rounded-pill px-3 py-1 data-tracking-status
                                @if ($tenantOrder->status === 'pending') bg-warning text-dark
                                @elseif ($tenantOrder->status === 'preparing') bg-info text-dark
                                @elseif ($tenantOrder->status === 'ready') bg-success
                                @elseif ($tenantOrder->status === 'completed') bg-secondary
                                @else bg-light text-dark
                                @endif">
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

                    <div class="border-top pt-3 mt-3">
                        <div class="d-flex flex-column gap-2 mb-3">
                            @foreach ($tenantOrder->items as $item)
                                <div class="d-flex justify-content-between align-items-center small">
                                    <span class="text-muted">{{ $item->product_name }} × {{ $item->quantity }}</span>
                                    <span class="fw-semibold text-dark" style="font-variant-numeric: tabular-nums;">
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
        @empty
            <div class="col-12">
                <div class="cust-empty">
                    <div class="display-6 text-secondary mb-2"><i class="fa-solid fa-receipt"></i></div>
                    <h6 class="fw-semibold text-dark mb-0">{{ __('Belum ada rincian pesanan outlet.') }}</h6>
                </div>
            </div>
        @endforelse
    </div>
@endsection
