@extends('layouts.tenantdashboard')
@section('title', __('Monitoring Pesanan Kantin'))
@section('hide-default-header', true)

@section('tenant-dashboard-content')
    @php
        $statusLabels = [
            'pending' => ['label' => __('Menunggu'), 'class' => 'bg-warning-subtle text-warning-emphasis'],
            'preparing' => ['label' => __('Diproses'), 'class' => 'bg-primary-subtle text-primary'],
            'ready' => ['label' => __('Siap Diambil'), 'class' => 'bg-info-subtle text-info-emphasis'],
            'completed' => ['label' => __('Selesai'), 'class' => 'bg-success-subtle text-success'],
            'cancelled' => ['label' => __('Dibatalkan'), 'class' => 'bg-danger-subtle text-danger'],
        ];
    @endphp

    <section class="ops-hero ops-hero--canteen mb-4">
        <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3">
            <div>
                <div class="d-flex align-items-center gap-2 mb-2">
                    <span class="badge bg-success-subtle text-success rounded-pill px-3 py-1 fw-semibold">
                        <i class="fa-solid fa-receipt me-1"></i>
                        {{ __('Operasional Kantin') }}
                    </span>
                </div>
                <h3 class="fw-bold mb-1 text-dark">{{ __('Monitoring Pesanan') }}</h3>
                <p class="text-muted small mb-0">
                    {{ __('Pantau seluruh pesanan lintas outlet di :name', ['name' => $canteen->name]) }}
                </p>
            </div>
            <a href="{{ route('dashboard.canteen_manager') }}" class="btn btn-sm btn-outline-secondary rounded-3 px-3 align-self-start">
                <i class="fa-solid fa-arrow-left me-1"></i>{{ __('Kembali ke Ringkasan') }}
            </a>
        </div>
    </section>

    {{-- Filter Bar --}}
    <section class="ops-section-card p-3 p-md-4 mb-4">
        <form method="GET" action="{{ route('canteen_manager.orders') }}" class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label small fw-medium mb-1">{{ __('Cari Pesanan') }}</label>
                <input
                    type="text"
                    name="search"
                    value="{{ $search }}"
                    class="form-control form-control-sm"
                    placeholder="{{ __('No. pesanan, kode, nama...') }}"
                >
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-medium mb-1">{{ __('Outlet') }}</label>
                <select name="outlet_id" class="form-select form-select-sm">
                    <option value="">{{ __('Semua Outlet') }}</option>
                    @foreach ($outlets as $outlet)
                        <option value="{{ $outlet->id }}" @selected($outletFilter === $outlet->id)>{{ $outlet->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-medium mb-1">{{ __('Status') }}</label>
                <select name="status" class="form-select form-select-sm">
                    <option value="all" @selected($status === 'all')>{{ __('Semua') }}</option>
                    <option value="pending" @selected($status === 'pending')>{{ __('Menunggu') }}</option>
                    <option value="preparing" @selected($status === 'preparing')>{{ __('Diproses') }}</option>
                    <option value="ready" @selected($status === 'ready')>{{ __('Siap Diambil') }}</option>
                    <option value="completed" @selected($status === 'completed')>{{ __('Selesai') }}</option>
                    <option value="cancelled" @selected($status === 'cancelled')>{{ __('Dibatalkan') }}</option>
                </select>
            </div>
            <div class="col-md-2">
                <label class="form-label small fw-medium mb-1">{{ __('Tanggal') }}</label>
                <input type="date" name="date" value="{{ $dateFilter }}" class="form-control form-control-sm">
            </div>
            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-sm btn-success rounded-3 flex-fill fw-semibold">
                    <i class="fa-solid fa-magnifying-glass me-1"></i>{{ __('Filter') }}
                </button>
                <a href="{{ route('canteen_manager.orders') }}" class="btn btn-sm btn-outline-secondary rounded-3">
                    {{ __('Reset') }}
                </a>
            </div>
        </form>
    </section>

    {{-- Orders Table --}}
    <section class="ops-section-card p-3 p-md-4">
        @if ($orders->isEmpty())
            <div class="ops-empty-state">
                <div class="fs-2 text-muted opacity-50 mb-2"><i class="fa-solid fa-receipt"></i></div>
                <h6 class="m-0 fw-semibold">{{ __('Tidak ada pesanan ditemukan') }}</h6>
                <p class="text-muted small mb-0 mt-1">{{ __('Coba ubah tanggal atau filter status di atas.') }}</p>
            </div>
        @else
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0 small">
                    <thead class="table-light">
                        <tr>
                            <th>{{ __('No. Pesanan') }}</th>
                            <th>{{ __('Outlet') }}</th>
                            <th>{{ __('Pelanggan') }}</th>
                            <th>{{ __('Layanan / Meja') }}</th>
                            <th class="text-end">{{ __('Subtotal') }}</th>
                            <th class="text-center">{{ __('Status') }}</th>
                            <th>{{ __('Waktu') }}</th>
                            <th class="text-end">{{ __('Aksi') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($orders as $tenantOrder)
                            @php
                                $order = $tenantOrder->order;
                                $badge = $statusLabels[$tenantOrder->status] ?? ['label' => ucfirst($tenantOrder->status), 'class' => 'bg-secondary-subtle text-secondary'];
                                $payload = [
                                    'order_number' => $tenantOrder->order_number ?? $order?->order_number ?? '—',
                                    'pickup_code' => $tenantOrder->pickup_code ?? '—',
                                    'outlet_name' => $tenantOrder->outlet?->name ?? '—',
                                    'tenant_name' => $tenantOrder->outlet?->tenant?->name ?? '—',
                                    'customer_name' => $order?->customer_name ?? __('Pelanggan'),
                                    'customer_phone' => $order?->customer_phone ?? '—',
                                    'service_type' => ucfirst(str_replace('_', ' ', $order?->service_type ?? 'takeaway')),
                                    'table_name' => $order?->table_name ?? $order?->table?->name ?? '—',
                                    'payment_method' => strtoupper($order?->payment?->method ?? '—'),
                                    'payment_status' => ucfirst($order?->payment?->status ?? '—'),
                                    'status_label' => $badge['label'],
                                    'subtotal' => 'Rp '.number_format((float) $tenantOrder->subtotal, 0, ',', '.'),
                                    'notes' => $tenantOrder->notes ?? $order?->notes ?? '—',
                                    'created_at' => $tenantOrder->created_at?->format('d M Y H:i') ?? '—',
                                    'accepted_at' => $tenantOrder->accepted_at?->format('d M Y H:i') ?? '—',
                                    'ready_at' => $tenantOrder->ready_at?->format('d M Y H:i') ?? '—',
                                    'completed_at' => $tenantOrder->completed_at?->format('d M Y H:i') ?? '—',
                                    'items' => $tenantOrder->items->map(fn ($item) => [
                                        'name' => $item->product_name ?? $item->name ?? 'Item',
                                        'qty' => (int) ($item->quantity ?? 1),
                                        'price' => 'Rp '.number_format((float) ($item->subtotal ?? ($item->price ?? 0)), 0, ',', '.'),
                                    ])->values()->all(),
                                ];
                            @endphp
                            <tr>
                                <td>
                                    <div class="fw-semibold text-dark">{{ $tenantOrder->order_number ?? $order?->order_number }}</div>
                                    @if ($tenantOrder->pickup_code)
                                        <span class="badge bg-light text-success border font-monospace mt-1" style="font-size: 10px;">
                                            {{ $tenantOrder->pickup_code }}
                                        </span>
                                    @endif
                                </td>
                                <td>
                                    <div class="fw-medium">{{ $tenantOrder->outlet?->name ?? '—' }}</div>
                                    <div class="text-muted" style="font-size: 11px;">{{ $tenantOrder->outlet?->tenant?->name ?? '' }}</div>
                                </td>
                                <td>{{ $order?->customer_name ?? __('Pelanggan') }}</td>
                                <td>
                                    @if ($order?->table_name || $order?->table?->name)
                                        <i class="fa-solid fa-chair text-muted me-1"></i>{{ $order->table_name ?? $order->table?->name }}
                                    @else
                                        <span class="text-muted">{{ ucfirst(str_replace('_', ' ', $order?->service_type ?? 'takeaway')) }}</span>
                                    @endif
                                </td>
                                <td class="text-end fw-semibold" style="font-variant-numeric: tabular-nums;">
                                    Rp {{ number_format((float) $tenantOrder->subtotal, 0, ',', '.') }}
                                </td>
                                <td class="text-center">
                                    <span class="badge {{ $badge['class'] }} rounded-pill px-2 py-1">{{ $badge['label'] }}</span>
                                </td>
                                <td class="text-muted">{{ $tenantOrder->created_at?->format('d/m H:i') }}</td>
                                <td class="text-end">
                                    <button
                                        type="button"
                                        class="btn btn-sm btn-outline-primary rounded-3"
                                        data-bs-toggle="modal"
                                        data-bs-target="#canteenOrderDetailModal"
                                        data-order='@json($payload)'
                                    >
                                        <i class="fa-solid fa-eye me-1"></i>{{ __('Detail') }}
                                    </button>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="mt-3">
                {{ $orders->links() }}
            </div>
        @endif
    </section>

    {{-- Order Detail Modal --}}
    <div class="modal fade" id="canteenOrderDetailModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content border-0 shadow">
                <div class="modal-header border-bottom">
                    <div>
                        <h5 class="modal-title fw-bold mb-0" id="cmOrderNumber">—</h5>
                        <div class="text-muted small">
                            <span id="cmOrderOutlet">—</span> · <span id="cmOrderStatus">—</span>
                        </div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('Tutup') }}"></button>
                </div>
                <div class="modal-body small">
                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <div class="p-3 rounded bg-light border h-100">
                                <div class="fw-semibold mb-2">{{ __('Informasi Pelanggan & Layanan') }}</div>
                                <div><span class="text-muted">{{ __('Nama') }}:</span> <span id="cmCustomerName">—</span></div>
                                <div><span class="text-muted">{{ __('Telepon') }}:</span> <span id="cmCustomerPhone">—</span></div>
                                <div><span class="text-muted">{{ __('Layanan') }}:</span> <span id="cmServiceType">—</span></div>
                                <div><span class="text-muted">{{ __('Meja') }}:</span> <span id="cmTableName">—</span></div>
                                <div><span class="text-muted">{{ __('Kode Ambil') }}:</span> <span id="cmPickupCode">—</span></div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="p-3 rounded bg-light border h-100">
                                <div class="fw-semibold mb-2">{{ __('Pembayaran & Timeline') }}</div>
                                <div><span class="text-muted">{{ __('Metode') }}:</span> <span id="cmPaymentMethod">—</span></div>
                                <div><span class="text-muted">{{ __('Status Bayar') }}:</span> <span id="cmPaymentStatus">—</span></div>
                                <div><span class="text-muted">{{ __('Dibuat') }}:</span> <span id="cmCreatedAt">—</span></div>
                                <div><span class="text-muted">{{ __('Diproses') }}:</span> <span id="cmAcceptedAt">—</span></div>
                                <div><span class="text-muted">{{ __('Siap') }}:</span> <span id="cmReadyAt">—</span></div>
                                <div><span class="text-muted">{{ __('Selesai') }}:</span> <span id="cmCompletedAt">—</span></div>
                            </div>
                        </div>
                    </div>

                    <div class="fw-semibold mb-2">{{ __('Daftar Item') }}</div>
                    <div class="table-responsive border rounded mb-3">
                        <table class="table table-sm mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>{{ __('Menu') }}</th>
                                    <th class="text-center">{{ __('Qty') }}</th>
                                    <th class="text-end">{{ __('Subtotal') }}</th>
                                </tr>
                            </thead>
                            <tbody id="cmOrderItemsBody"></tbody>
                            <tfoot class="table-light">
                                <tr>
                                    <th colspan="2" class="text-end">{{ __('Total Outlet') }}</th>
                                    <th class="text-end" id="cmOrderSubtotal">—</th>
                                </tr>
                            </tfoot>
                        </table>
                    </div>

                    <div>
                        <span class="text-muted fw-medium">{{ __('Catatan') }}:</span>
                        <span id="cmOrderNotes">—</span>
                    </div>
                </div>
                <div class="modal-footer border-top">
                    <button type="button" class="btn btn-sm btn-secondary rounded-3" data-bs-dismiss="modal">{{ __('Tutup') }}</button>
                </div>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const modal = document.getElementById('canteenOrderDetailModal');
            if (!modal) return;
            modal.addEventListener('show.bs.modal', (event) => {
                const trigger = event.relatedTarget;
                if (!trigger) return;
                const d = JSON.parse(trigger.getAttribute('data-order') || '{}');
                document.getElementById('cmOrderNumber').textContent = d.order_number || '—';
                document.getElementById('cmOrderOutlet').textContent = `${d.outlet_name || '—'} (${d.tenant_name || '—'})`;
                document.getElementById('cmOrderStatus').textContent = d.status_label || '—';
                document.getElementById('cmCustomerName').textContent = d.customer_name || '—';
                document.getElementById('cmCustomerPhone').textContent = d.customer_phone || '—';
                document.getElementById('cmServiceType').textContent = d.service_type || '—';
                document.getElementById('cmTableName').textContent = d.table_name || '—';
                document.getElementById('cmPickupCode').textContent = d.pickup_code || '—';
                document.getElementById('cmPaymentMethod').textContent = d.payment_method || '—';
                document.getElementById('cmPaymentStatus').textContent = d.payment_status || '—';
                document.getElementById('cmCreatedAt').textContent = d.created_at || '—';
                document.getElementById('cmAcceptedAt').textContent = d.accepted_at || '—';
                document.getElementById('cmReadyAt').textContent = d.ready_at || '—';
                document.getElementById('cmCompletedAt').textContent = d.completed_at || '—';
                document.getElementById('cmOrderSubtotal').textContent = d.subtotal || '—';
                document.getElementById('cmOrderNotes').textContent = d.notes || '—';

                const tbody = document.getElementById('cmOrderItemsBody');
                tbody.innerHTML = '';
                (d.items || []).forEach((item) => {
                    const tr = document.createElement('tr');
                    const tdName = document.createElement('td');
                    tdName.textContent = item.name || 'Item';
                    const tdQty = document.createElement('td');
                    tdQty.className = 'text-center';
                    tdQty.textContent = item.qty ?? 1;
                    const tdPrice = document.createElement('td');
                    tdPrice.className = 'text-end';
                    tdPrice.textContent = item.price || 'Rp 0';
                    tr.append(tdName, tdQty, tdPrice);
                    tbody.appendChild(tr);
                });
            });
        });
    </script>
@endsection
