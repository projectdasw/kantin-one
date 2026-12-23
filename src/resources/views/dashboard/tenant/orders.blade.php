@extends('layouts.tenantdashboard')
@section('title', __('Riwayat Pesanan'))
@section('hide-default-header', true)

@section('tenant-dashboard-content')
    <section class="ops-hero ops-hero--tenant mb-4">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
            <div>
                <span class="badge bg-primary-subtle text-primary rounded-pill px-3 py-1 fw-semibold mb-2">
                    <i class="fa-solid fa-receipt me-1"></i>
                    {{ __('Transaksi & Laporan') }}
                </span>
                <h3 class="fw-bold mb-1 text-dark">{{ __('Riwayat Pesanan') }}</h3>
                <p class="mb-0 text-muted small">
                    {{ __('Pantau seluruh pesanan pelanggan lintas outlet milik Anda.') }}
                </p>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <a href="{{ route('dashboard.tenant') }}" class="btn btn-sm btn-outline-secondary rounded-3 px-3 py-2 fw-semibold">
                    <i class="fa-solid fa-arrow-left me-1"></i>
                    {{ __('Kembali ke Ringkasan') }}
                </a>
                <a href="{{ route('tenant.sales') }}" class="btn btn-sm btn-primary rounded-3 px-3 py-2 fw-semibold">
                    <i class="fa-solid fa-chart-line me-1"></i>
                    {{ __('Penjualan & Closing') }}
                </a>
            </div>
        </div>
    </section>

    <section class="ops-section-card p-3 p-md-4">
        <div class="d-flex flex-column flex-xl-row justify-content-between align-items-xl-center gap-3 mb-3">
            <div>
                <h5 class="ops-section-title">{{ __('Daftar Pesanan') }}</h5>
                <p class="ops-section-subtitle">{{ __('Hanya menampilkan transaksi yang telah dibayar (lunas).') }}</p>
            </div>

            <form method="GET" action="{{ route('tenant.orders.history') }}" class="d-flex flex-wrap gap-2">
                <div class="input-group input-group-sm" style="width: 210px;">
                    <span class="input-group-text bg-white border-end-0 text-muted"><i class="fa-solid fa-magnifying-glass"></i></span>
                    <input type="search" name="search" value="{{ $search }}" class="form-control border-start-0" placeholder="{{ __('Cari kode / nama...') }}">
                </div>

                <input type="date" name="date" value="{{ $selectedDate }}" class="form-control form-control-sm" style="width: 150px;" onchange="this.form.submit()">

                <select name="outlet_id" class="form-select form-select-sm" style="width: 170px;" onchange="this.form.submit()">
                    <option value="">{{ __('Semua Outlet') }}</option>
                    @foreach ($outlets as $outlet)
                        <option value="{{ $outlet->id }}" @selected($selectedOutletId === $outlet->id)>
                            {{ $outlet->name }}
                        </option>
                    @endforeach
                </select>

                <select name="status" class="form-select form-select-sm" style="width: 150px;" onchange="this.form.submit()">
                    <option value="all" @selected($selectedStatus === 'all')>{{ __('Semua Status') }}</option>
                    <option value="pending" @selected($selectedStatus === 'pending')>{{ __('Menunggu') }}</option>
                    <option value="preparing" @selected($selectedStatus === 'preparing')>{{ __('Diproses') }}</option>
                    <option value="ready" @selected($selectedStatus === 'ready')>{{ __('Siap Diambil') }}</option>
                    <option value="completed" @selected($selectedStatus === 'completed')>{{ __('Selesai') }}</option>
                </select>

                <button type="submit" class="btn btn-sm btn-primary">{{ __('Filter') }}</button>
                @if ($search !== '' || $selectedOutletId !== '' || $selectedStatus !== 'all' || $selectedDate !== '')
                    <a href="{{ route('tenant.orders.history') }}" class="btn btn-sm btn-outline-secondary">{{ __('Reset') }}</a>
                @endif
            </form>
        </div>

        @if ($orders->count() > 0)
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>{{ __('No. Pesanan') }}</th>
                            <th>{{ __('Outlet') }}</th>
                            <th>{{ __('Pelanggan') }}</th>
                            <th>{{ __('Waktu') }}</th>
                            <th class="text-center">{{ __('Item') }}</th>
                            <th class="text-end">{{ __('Total') }}</th>
                            <th class="text-center">{{ __('Status') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($orders as $order)
                            @php
                                $badge = match ($order->status) {
                                    'completed' => ['class' => 'bg-success-subtle text-success', 'label' => __('Selesai')],
                                    'ready' => ['class' => 'bg-info-subtle text-info-emphasis', 'label' => __('Siap Diambil')],
                                    'preparing' => ['class' => 'bg-danger-subtle text-danger', 'label' => __('Diproses')],
                                    default => ['class' => 'bg-warning-subtle text-warning-emphasis', 'label' => __('Menunggu')],
                                };
                            @endphp
                            <tr>
                                <td>
                                    <div class="fw-semibold text-dark">{{ $order->order_number }}</div>
                                    <div class="text-muted" style="font-size: 11px;">
                                        {{ __('Kode Ambil') }}: <span class="font-monospace">{{ $order->pickup_code }}</span>
                                    </div>
                                </td>
                                <td class="fw-medium text-dark">{{ $order->outlet?->name ?? '—' }}</td>
                                <td>{{ $order->order?->customer_name ?? '—' }}</td>
                                <td class="small text-muted">{{ $order->created_at?->format('d/m/Y H:i') }}</td>
                                <td class="text-center">{{ $order->items->sum('quantity') }}</td>
                                <td class="text-end fw-semibold text-dark" style="font-variant-numeric: tabular-nums;">
                                    Rp {{ number_format((float) $order->subtotal, 0, ',', '.') }}
                                </td>
                                <td class="text-center">
                                    <span class="badge {{ $badge['class'] }} rounded-pill px-2 py-1">{{ $badge['label'] }}</span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="mt-3">
                {{ $orders->links('pagination::bootstrap-5') }}
            </div>
        @else
            <div class="ops-empty-state">
                <div class="display-6 text-secondary mb-2"><i class="fa-solid fa-receipt"></i></div>
                <h6 class="m-0 fw-semibold">{{ __('Tidak ada pesanan ditemukan') }}</h6>
                <p class="text-muted small mb-0 mt-1">{{ __('Coba ubah filter tanggal, outlet, atau status.') }}</p>
            </div>
        @endif
    </section>
@endsection
