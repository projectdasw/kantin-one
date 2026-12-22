@extends('layouts.tenantdashboard')
@section('title', __('Transaksi Penjualan'))
@section('page-title', __('Transaksi Penjualan'))
@section('page-description', __('Kelola transaksi total penjualan outlet.'))
@section('tenant-dashboard-content')
    @section('buttonlist_sales')
        <a href="{{ route('dashboard.tenant') }}" class="btn btn-sm btn-secondary bg-gradient">
            <i class="fa-solid fa-arrow-left-long me-1"></i>
            <span>{{ __('Kembali ke Pesanan') }}</span>
        </a>
    @endsection

    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show rounded-3 shadow-sm" role="alert">
            <i class="fa-solid fa-circle-check me-1"></i>
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if (session('warning'))
        <div class="alert alert-warning alert-dismissible fade show rounded-3 shadow-sm" role="alert">
            <i class="fa-solid fa-triangle-exclamation me-1"></i>
            {{ session('warning') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if (session('error'))
        <div class="alert alert-danger alert-dismissible fade show rounded-3 shadow-sm" role="alert">
            <i class="fa-solid fa-circle-xmark me-1"></i>
            {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger rounded-3 shadow-sm" role="alert">
            <ul class="mb-0 ps-3">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="container p-0 mb-3">
        <div class="card border-0 shadow w-75 mx-auto">
            <div class="card-header bg-success bg-gradient border-0"></div>
            <div class="card-body d-flex flex-column justify-content-center align-items-center gap-2">
                <h3 class="text-success m-0">{{ __('Saldo Penjualan') }}</h3>
                <h1 class="fw-bold text-secondary">Rp {{ number_format($totalSales, 0, ',', '.') }}</h1>
                <h6 class="m-0">
                    {{ __('Periode Penjualan') }}: {{ \Illuminate\Support\Carbon::parse($selectedDate)->translatedFormat('d F Y') }}
                </h6>
            </div>
        </div>
    </div>

    <div class="container p-0 mb-3">
        <div class="row row-cols-1 row-cols-md-3 g-3">
            <div class="col">
                <div class="card border-0 shadow">
                    <div class="card-header bg-primary-subtle border-0"></div>
                    <div class="card-body d-flex flex-row align-items-start">
                        <span class="bg-primary-subtle px-2 py-1 fs-4 rounded-3 me-3 border-0">
                            <i class="fa-solid fa-receipt text-secondary fs-5"></i>
                        </span>
                        <div>
                            <span class="small m-0">{{ __('Transaksi Selesai') }}</span>
                            <h3 class="m-0">{{ $completedOrders }}</h3>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col">
                <div class="card border-0 shadow">
                    <div class="card-header bg-warning-subtle border-0"></div>
                    <div class="card-body d-flex flex-row align-items-start">
                        <span class="bg-warning-subtle px-2 py-1 fs-4 rounded-3 me-3 border-0">
                            <i class="fa-solid fa-clock text-secondary fs-5"></i>
                        </span>
                        <div>
                            <span class="small m-0">{{ __('Pesanan Belum Selesai') }}</span>
                            <h3 class="m-0">{{ $pendingOrders }}</h3>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col">
                <div class="card border-0 shadow">
                    <div class="card-header bg-danger-subtle border-0"></div>
                    <div class="card-body d-flex flex-row align-items-start">
                        <span class="bg-danger-subtle px-2 py-1 fs-4 rounded-3 me-3 border-0">
                            <i class="fa-solid fa-chart-line text-secondary fs-5"></i>
                        </span>
                        <div>
                            <span class="small m-0">{{ __('Rata-rata Transaksi') }}</span>
                            <h3 class="m-0">Rp {{ number_format($averageSales, 0, ',', '.') }}</h3>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="container p-3 bg-white border-0 shadow rounded-4 mb-3">
        <div class="row justify-content-between align-items-center p-3 mb-2 g-3">
            <div class="col-md-5 d-flex align-items-center">
                <span class="text-bg-success bg-gradient p-2 fs-4 rounded-3">
                    <i class="fa-solid fa-chart-area"></i>
                </span>
                <div class="ms-3">
                    <h5 class="m-0" style="font-weight: 800;">{{ __('Daftar Transaksi') }}</h5>
                    <span class="text-muted small" style="font-size: 12px;">
                        {{ __('Periksa seluruh transaksi penjualan outlet Anda') }}
                    </span>
                </div>
            </div>
            <div class="col-md-7">
                <form method="GET" action="{{ route('tenant.sales') }}" class="row g-2 justify-content-end align-items-center">
                    <input type="hidden" name="filter" value="{{ $filter }}">

                    <div class="col-sm-3">
                        <input
                            type="date"
                            name="date"
                            value="{{ $selectedDate }}"
                            class="form-control form-control-sm"
                            onchange="this.form.submit()"
                        >
                    </div>

                    @if ($outlets->count() > 1)
                        <div class="col-sm-3">
                            <select name="outlet_id" class="form-select form-select-sm" onchange="this.form.submit()">
                                <option value="">{{ __('Semua Outlet') }}</option>
                                @foreach ($outlets as $outlet)
                                    <option value="{{ $outlet->id }}" @selected($selectedOutletId === $outlet->id)>
                                        {{ $outlet->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    @endif

                    <div class="col-sm-4">
                        <div class="input-group input-group-sm">
                            <span class="input-group-text"><i class="fa-solid fa-magnifying-glass"></i></span>
                            <input
                                type="search"
                                name="search"
                                value="{{ $search }}"
                                class="form-control"
                                placeholder="{{ __('Cari kode pesanan atau nama...') }}"
                            >
                        </div>
                    </div>

                    <div class="col-auto">
                        <button type="submit" class="btn btn-sm btn-success">{{ __('Filter') }}</button>
                    </div>
                </form>
            </div>
        </div>

        <ul class="nav nav-pills gap-2">
            <li class="nav-item">
                <a
                    href="{{ route('tenant.sales', ['date' => $selectedDate, 'outlet_id' => $selectedOutletId, 'search' => $search, 'filter' => 'all']) }}"
                    class="btn btn-sm btn-outline-secondary {{ $filter === 'all' ? 'active' : '' }}"
                >{{ __('Semua Transaksi') }}</a>
            </li>
            <li class="nav-item">
                <a
                    href="{{ route('tenant.sales', ['date' => $selectedDate, 'outlet_id' => $selectedOutletId, 'search' => $search, 'filter' => 'completed']) }}"
                    class="btn btn-sm btn-outline-success {{ $filter === 'completed' ? 'active' : '' }}"
                >{{ __('Selesai') }}</a>
            </li>
            <li class="nav-item">
                <a
                    href="{{ route('tenant.sales', ['date' => $selectedDate, 'outlet_id' => $selectedOutletId, 'search' => $search, 'filter' => 'pending']) }}"
                    class="btn btn-sm btn-outline-warning text-dark {{ $filter === 'pending' ? 'active' : '' }}"
                >{{ __('Belum Selesai') }}</a>
            </li>
        </ul>

        <hr>

        @if ($transactions->count() > 0)
            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle">
                    <thead>
                        <tr class="small">
                            <th scope="col">{{ __('No. Pesanan') }}</th>
                            @if ($outlets->count() > 1)
                                <th scope="col">{{ __('Outlet') }}</th>
                            @endif
                            <th scope="col">{{ __('Pelanggan') }}</th>
                            <th scope="col">{{ __('Waktu') }}</th>
                            <th scope="col">{{ __('Jumlah Item') }}</th>
                            <th scope="col">{{ __('Total') }}</th>
                            <th scope="col">{{ __('Status') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($transactions as $trx)
                            @php
                                $statusBadge = match ($trx->status) {
                                    'completed' => ['class' => 'bg-success-subtle text-success', 'label' => __('Selesai')],
                                    'ready' => ['class' => 'bg-info-subtle text-info-emphasis', 'label' => __('Siap Diambil')],
                                    'preparing' => ['class' => 'bg-primary-subtle text-primary', 'label' => __('Diproses')],
                                    default => ['class' => 'bg-warning-subtle text-warning-emphasis', 'label' => __('Menunggu')],
                                };
                            @endphp
                            <tr>
                                <td>
                                    <div class="fw-semibold">{{ $trx->order_number }}</div>
                                    <small class="text-muted">{{ __('Kode Ambil') }}: {{ $trx->pickup_code }}</small>
                                </td>
                                @if ($outlets->count() > 1)
                                    <td>{{ $trx->outlet?->name ?? '—' }}</td>
                                @endif
                                <td>{{ $trx->order?->customer_name ?? '—' }}</td>
                                <td>{{ $trx->created_at?->format('H:i') }}</td>
                                <td>{{ $trx->items->sum('quantity') }}</td>
                                <td class="fw-semibold">Rp {{ number_format((float) $trx->subtotal, 0, ',', '.') }}</td>
                                <td>
                                    <span class="badge {{ $statusBadge['class'] }}">{{ $statusBadge['label'] }}</span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="mt-3">
                {{ $transactions->links('pagination::bootstrap-5') }}
            </div>
        @else
            <div class="container d-flex flex-column justify-content-center align-items-center bg-secondary-subtle rounded-2 py-3">
                <h6 class="m-0">{{ __('Tidak ada transaksi yang ditemukan') }}</h6>
            </div>
        @endif
    </div>

    <div class="container p-3 bg-white border-0 shadow rounded-4">
        <div class="row justify-content-around align-items-center px-3 pt-3 pb-0">
            <div class="col d-flex align-items-center justify-content-between flex-wrap gap-2">
                <div class="d-flex align-items-center">
                    <span class="text-bg-{{ $allOutletsClosed ? 'success' : 'danger' }} bg-gradient p-2 fs-4 rounded-3">
                        <i class="fa-solid {{ $allOutletsClosed ? 'fa-circle-check' : 'fa-house-circle-exclamation' }}"></i>
                    </span>
                    <div class="ms-3">
                        <h5 class="m-0" style="font-weight: 800;">{{ __('Verifikasi Penjualan') }}</h5>
                        <span class="text-muted small" style="font-size: 12px;">
                            {{ __('Pastikan seluruh transaksi dan total penjualan telah diperiksa sebelum melakukan closing.') }}
                        </span>
                    </div>
                </div>
                @if ($allOutletsClosed)
                    <span class="badge bg-success-subtle text-success px-3 py-2 rounded-pill">
                        <i class="fa-solid fa-lock me-1"></i>
                        {{ __('Sudah Ditutup') }}
                    </span>
                @endif
            </div>
        </div>
        <hr>
        <div class="container p-0 mb-3">
            <div class="row row-cols-1 row-cols-md-2 g-3">
                <div class="col">
                    <div class="card">
                        <div class="card-header bg-success-subtle border-0"></div>
                        <div class="card-body d-flex flex-row align-items-start">
                            <span class="bg-success-subtle px-2 py-1 fs-4 rounded-3 me-3 border-0">
                                <i class="fa-solid fa-money-bill-transfer"></i>
                            </span>
                            <div>
                                <span class="small m-0">{{ __('Total Transaksi Selesai') }}</span>
                                <h3 class="fw-bold text-success m-0">{{ $completedOrders }} {{ __('Transaksi') }}</h3>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col">
                    <div class="card">
                        <div class="card-header bg-success-subtle border-0"></div>
                        <div class="card-body d-flex flex-row align-items-start">
                            <span class="bg-success-subtle px-2 py-1 fs-4 rounded-3 me-3 border-0">
                                <i class="fa-solid fa-receipt text-secondary fs-5"></i>
                            </span>
                            <div>
                                <span class="small m-0">{{ __('Total Penjualan Terverifikasi') }}</span>
                                <h3 class="fw-bold text-success m-0">Rp {{ number_format($totalSales, 0, ',', '.') }}</h3>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        @if ($closings->isNotEmpty())
            <div class="mb-3">
                <div class="small fw-semibold text-muted mb-2">{{ __('Riwayat Penutupan Periode Ini') }}</div>
                <div class="list-group list-group-flush border rounded-3">
                    @foreach ($closings as $closing)
                        <div class="list-group-item d-flex justify-content-between align-items-center flex-wrap gap-2 small">
                            <div>
                                <strong>{{ $closing->outlet?->name ?? __('Outlet') }}</strong>
                                <span class="text-muted ms-2">
                                    {{ __('Ditutup oleh :name pada :time', [
                                        'name' => $closing->closedBy?->name ?? '—',
                                        'time' => $closing->closed_at?->format('d/m/Y H:i') ?? '—',
                                    ]) }}
                                </span>
                                @if ($closing->notes)
                                    <div class="text-muted fst-italic">{{ $closing->notes }}</div>
                                @endif
                            </div>
                            <span class="badge bg-success-subtle text-success">
                                {{ $closing->completed_orders }} {{ __('Transaksi') }} · Rp {{ number_format((float) $closing->total_sales, 0, ',', '.') }}
                            </span>
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        @if ($allOutletsClosed)
            <div class="alert alert-success text-center mb-0" role="alert">
                <i class="fa-solid fa-lock me-1"></i>
                <span>{{ __('Penjualan harian pada periode ini sudah diverifikasi dan ditutup.') }}</span>
            </div>
        @else
            @if ($pendingOrders > 0)
                <div class="alert alert-warning text-center mb-3" role="alert">
                    <i class="fa-solid fa-circle-exclamation me-1"></i>
                    <span>{{ __('Tidak dapat melakukan closing karena masih terdapat :count pesanan belum selesai pada periode ini.', ['count' => $pendingOrders]) }}</span>
                </div>
            @endif

            <form method="POST" action="{{ route('tenant.sales.close') }}">
                @csrf
                <input type="hidden" name="closing_date" value="{{ $selectedDate }}">
                @if ($selectedOutletId !== '')
                    <input type="hidden" name="outlet_id" value="{{ $selectedOutletId }}">
                @endif

                <div class="mb-3">
                    <label for="closingNotes" class="form-label small fw-semibold">{{ __('Catatan Penutupan (Opsional)') }}</label>
                    <textarea
                        id="closingNotes"
                        name="notes"
                        rows="2"
                        class="form-control form-control-sm"
                        placeholder="{{ __('Tambahkan catatan jika diperlukan...') }}"
                        @disabled($pendingOrders > 0)
                    >{{ old('notes') }}</textarea>
                </div>

                <div class="form-check form-switch d-flex justify-content-center mb-3">
                    <input
                        class="form-check-input me-2"
                        type="checkbox"
                        role="switch"
                        id="confirmVerification"
                        name="confirm_verification"
                        value="1"
                        @disabled($pendingOrders > 0)
                    >
                    <label class="form-check-label" for="confirmVerification">
                        {{ __('Saya telah memeriksa dan memastikan bahwa total penjualan outlet sudah sesuai') }}
                    </label>
                </div>

                <button
                    type="submit"
                    class="btn btn-success bg-gradient w-100"
                    id="closeSalesSubmit"
                    @disabled($pendingOrders > 0)
                >
                    <i class="fa-solid fa-shop-lock me-1"></i>
                    <span>{{ __('Verifikasi & Tutup Penjualan') }}</span>
                </button>
            </form>
        @endif
    </div>
@endsection
