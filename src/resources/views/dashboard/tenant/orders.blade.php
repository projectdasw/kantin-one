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
                            <th class="text-end">{{ __('Aksi') }}</th>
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
                                $serviceLabel = match ($order->order?->service_type) {
                                    'dine_in' => __('Dine In'),
                                    'take_away' => __('Take Away'),
                                    'after_activity' => __('After Activity'),
                                    default => '—',
                                };
                                $paymentStatusLabel = match ($order->order?->payment?->status) {
                                    'paid' => __('Lunas'),
                                    'pending' => __('Menunggu Pembayaran'),
                                    'failed' => __('Gagal'),
                                    'expired' => __('Kedaluwarsa'),
                                    default => '—',
                                };
                                $pickupSchedule = ($order->order?->service_type === 'after_activity' && $order->order?->pickup_date)
                                    ? trim(\Illuminate\Support\Carbon::parse($order->order->pickup_date)->format('d/m/Y') . ' ' . substr((string) ($order->order->pickup_time ?? ''), 0, 5))
                                    : null;
                                $tableLabel = $order->order?->table_name
                                    ? ($order->order->table_name . ($order->order->table_code ? ' (' . $order->order->table_code . ')' : ''))
                                    : ($order->order?->table_code ?? null);
                                $detailPayload = [
                                    'order_number' => $order->order_number,
                                    'pickup_code' => $order->pickup_code,
                                    'outlet_name' => $order->outlet?->name ?? '—',
                                    'status_label' => $badge['label'],
                                    'status_class' => $badge['class'],
                                    'created_at' => $order->created_at?->format('d M Y H:i') ?? '—',
                                    'customer_name' => $order->order?->customer_name ?? '—',
                                    'customer_phone' => $order->order?->customer_phone ?? '—',
                                    'service_type' => $serviceLabel,
                                    'table_label' => $tableLabel,
                                    'pickup_schedule' => $pickupSchedule,
                                    'payment_method' => strtoupper((string) ($order->order?->payment?->payment_method ?? '—')),
                                    'payment_status' => $paymentStatusLabel,
                                    'paid_at' => $order->order?->payment?->paid_at?->format('d M Y H:i'),
                                    'subtotal' => 'Rp ' . number_format((float) $order->subtotal, 0, ',', '.'),
                                    'customer_notes' => $order->order?->notes,
                                    'outlet_notes' => $order->notes,
                                    'accepted_at' => $order->accepted_at?->format('d M Y H:i'),
                                    'ready_at' => $order->ready_at?->format('d M Y H:i'),
                                    'completed_at' => $order->completed_at?->format('d M Y H:i'),
                                    'items' => $order->items->map(fn ($item) => [
                                        'name' => $item->product_name,
                                        'quantity' => (int) $item->quantity,
                                        'unit_price' => 'Rp ' . number_format((float) $item->unit_price, 0, ',', '.'),
                                        'subtotal' => 'Rp ' . number_format((float) $item->subtotal, 0, ',', '.'),
                                    ])->values()->all(),
                                ];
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
                                <td class="text-end">
                                    <button
                                        type="button"
                                        class="btn btn-sm btn-outline-primary rounded-3 px-2 fw-semibold"
                                        title="{{ __('Lihat detail pesanan') }}"
                                        data-bs-toggle="modal"
                                        data-bs-target="#orderDetailModal"
                                        data-order='@json($detailPayload)'
                                    >
                                        <i class="fa-solid fa-eye me-1"></i>
                                        {{ __('Detail') }}
                                    </button>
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

    {{-- Modal: Detail Pesanan --}}
    <div class="modal fade" id="orderDetailModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content border-0 rounded-4 shadow">
                <div class="modal-header border-bottom">
                    <div>
                        <h5 class="modal-title fw-bold mb-0">
                            <i class="fa-solid fa-receipt text-primary me-2"></i>
                            {{ __('Detail Pesanan') }}
                        </h5>
                        <div class="small text-muted font-monospace mt-1" id="odOrderNumber">—</div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="row g-3 mb-3">
                        <div class="col-6 col-md-3">
                            <div class="small text-muted">{{ __('Status') }}</div>
                            <span class="badge rounded-pill px-2 py-1" id="odStatus">—</span>
                        </div>
                        <div class="col-6 col-md-3">
                            <div class="small text-muted">{{ __('Kode Ambil') }}</div>
                            <div class="fw-bold font-monospace text-success fs-6" id="odPickupCode">—</div>
                        </div>
                        <div class="col-6 col-md-3">
                            <div class="small text-muted">{{ __('Outlet') }}</div>
                            <div class="fw-semibold text-dark" id="odOutlet">—</div>
                        </div>
                        <div class="col-6 col-md-3">
                            <div class="small text-muted">{{ __('Waktu Pesan') }}</div>
                            <div class="small fw-medium text-dark" id="odCreatedAt">—</div>
                        </div>
                    </div>

                    <div class="bg-light-subtle border rounded-3 p-3 mb-3">
                        <div class="row g-2 small">
                            <div class="col-6 col-md-4">
                                <div class="text-muted">{{ __('Pelanggan') }}</div>
                                <div class="fw-semibold text-dark" id="odCustomerName">—</div>
                            </div>
                            <div class="col-6 col-md-4">
                                <div class="text-muted">{{ __('No. Telepon') }}</div>
                                <div class="fw-medium text-dark" id="odCustomerPhone">—</div>
                            </div>
                            <div class="col-6 col-md-4">
                                <div class="text-muted">{{ __('Jenis Layanan') }}</div>
                                <div class="fw-medium text-dark" id="odServiceType">—</div>
                            </div>
                            <div class="col-6 col-md-4 d-none" id="odTableWrap">
                                <div class="text-muted">{{ __('Meja') }}</div>
                                <div class="fw-medium text-dark" id="odTable">—</div>
                            </div>
                            <div class="col-6 col-md-4 d-none" id="odPickupScheduleWrap">
                                <div class="text-muted">{{ __('Jadwal Pengambilan') }}</div>
                                <div class="fw-medium text-primary" id="odPickupSchedule">—</div>
                            </div>
                            <div class="col-6 col-md-4">
                                <div class="text-muted">{{ __('Pembayaran') }}</div>
                                <div class="fw-medium text-dark">
                                    <span id="odPaymentMethod">—</span>
                                    <span class="badge bg-success-subtle text-success ms-1" id="odPaymentStatus">—</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="mb-3">
                        <div class="small fw-semibold text-secondary text-uppercase mb-2" style="letter-spacing: 0.04em;">
                            {{ __('Daftar Item') }}
                        </div>
                        <div class="table-responsive border rounded-3">
                            <table class="table table-sm align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>{{ __('Menu') }}</th>
                                        <th class="text-center">{{ __('Qty') }}</th>
                                        <th class="text-end">{{ __('Harga Satuan') }}</th>
                                        <th class="text-end">{{ __('Subtotal') }}</th>
                                    </tr>
                                </thead>
                                <tbody id="odItemsBody"></tbody>
                                <tfoot class="table-light">
                                    <tr>
                                        <th colspan="3" class="text-end">{{ __('Total Outlet') }}</th>
                                        <th class="text-end text-primary fw-bold" id="odSubtotal" style="font-variant-numeric: tabular-nums;">Rp 0</th>
                                    </tr>
                                </tfoot>
                            </table>
                        </div>
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-12 col-md-6 d-none" id="odCustomerNotesWrap">
                            <div class="small fw-semibold text-muted mb-1">{{ __('Catatan Pelanggan') }}</div>
                            <div class="small bg-light border rounded-3 p-2 text-dark" id="odCustomerNotes">—</div>
                        </div>
                        <div class="col-12 col-md-6 d-none" id="odOutletNotesWrap">
                            <div class="small fw-semibold text-warning-emphasis mb-1">{{ __('Catatan untuk Outlet') }}</div>
                            <div class="small bg-warning-subtle border border-warning-subtle rounded-3 p-2 text-dark" id="odOutletNotes">—</div>
                        </div>
                    </div>

                    <div class="border-top pt-3 d-none" id="odTimelineWrap">
                        <div class="small fw-semibold text-secondary mb-2">{{ __('Riwayat Proses') }}</div>
                        <div class="d-flex flex-wrap gap-3 small text-muted">
                            <div class="d-none" id="odPaidAtWrap">
                                <i class="fa-solid fa-money-check-dollar text-success me-1"></i>
                                {{ __('Dibayar:') }} <strong class="text-dark" id="odPaidAt">—</strong>
                            </div>
                            <div class="d-none" id="odAcceptedAtWrap">
                                <i class="fa-solid fa-fire-burner text-danger me-1"></i>
                                {{ __('Diproses:') }} <strong class="text-dark" id="odAcceptedAt">—</strong>
                            </div>
                            <div class="d-none" id="odReadyAtWrap">
                                <i class="fa-solid fa-bell text-info me-1"></i>
                                {{ __('Siap:') }} <strong class="text-dark" id="odReadyAt">—</strong>
                            </div>
                            <div class="d-none" id="odCompletedAtWrap">
                                <i class="fa-solid fa-circle-check text-success me-1"></i>
                                {{ __('Selesai:') }} <strong class="text-dark" id="odCompletedAt">—</strong>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-top">
                    <button type="button" class="btn btn-light border rounded-3" data-bs-dismiss="modal">{{ __('Tutup') }}</button>
                </div>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const modal = document.getElementById('orderDetailModal');
            modal?.addEventListener('show.bs.modal', event => {
                const btn = event.relatedTarget;
                if (!btn || !btn.dataset.order) return;

                let data;
                try {
                    data = JSON.parse(btn.dataset.order);
                } catch (e) {
                    return;
                }

                document.getElementById('odOrderNumber').textContent = data.order_number || '—';
                document.getElementById('odPickupCode').textContent = data.pickup_code || '—';
                document.getElementById('odOutlet').textContent = data.outlet_name || '—';
                document.getElementById('odCreatedAt').textContent = data.created_at || '—';
                document.getElementById('odCustomerName').textContent = data.customer_name || '—';
                document.getElementById('odCustomerPhone').textContent = data.customer_phone || '—';
                document.getElementById('odServiceType').textContent = data.service_type || '—';
                document.getElementById('odPaymentMethod').textContent = data.payment_method || '—';
                document.getElementById('odPaymentStatus').textContent = data.payment_status || '—';
                document.getElementById('odSubtotal').textContent = data.subtotal || 'Rp 0';

                const statusEl = document.getElementById('odStatus');
                statusEl.textContent = data.status_label || '—';
                statusEl.className = 'badge rounded-pill px-2 py-1 ' + (data.status_class || 'bg-light text-dark');

                const toggleField = (wrapId, textId, value) => {
                    const wrap = document.getElementById(wrapId);
                    const text = document.getElementById(textId);
                    if (value) {
                        text.textContent = value;
                        wrap.classList.remove('d-none');
                        return true;
                    }
                    wrap.classList.add('d-none');
                    return false;
                };

                toggleField('odTableWrap', 'odTable', data.table_label);
                toggleField('odPickupScheduleWrap', 'odPickupSchedule', data.pickup_schedule);
                toggleField('odCustomerNotesWrap', 'odCustomerNotes', data.customer_notes);
                toggleField('odOutletNotesWrap', 'odOutletNotes', data.outlet_notes);

                const hasPaid = toggleField('odPaidAtWrap', 'odPaidAt', data.paid_at);
                const hasAccepted = toggleField('odAcceptedAtWrap', 'odAcceptedAt', data.accepted_at);
                const hasReady = toggleField('odReadyAtWrap', 'odReadyAt', data.ready_at);
                const hasCompleted = toggleField('odCompletedAtWrap', 'odCompletedAt', data.completed_at);
                document.getElementById('odTimelineWrap').classList.toggle('d-none', !(hasPaid || hasAccepted || hasReady || hasCompleted));

                const tbody = document.getElementById('odItemsBody');
                tbody.innerHTML = '';
                (data.items || []).forEach(item => {
                    const tr = document.createElement('tr');

                    const tdName = document.createElement('td');
                    tdName.textContent = item.name || '—';

                    const tdQty = document.createElement('td');
                    tdQty.className = 'text-center';
                    tdQty.textContent = `${item.quantity}x`;

                    const tdUnit = document.createElement('td');
                    tdUnit.className = 'text-end';
                    tdUnit.style.fontVariantNumeric = 'tabular-nums';
                    tdUnit.textContent = item.unit_price || '—';

                    const tdSub = document.createElement('td');
                    tdSub.className = 'text-end fw-semibold';
                    tdSub.style.fontVariantNumeric = 'tabular-nums';
                    tdSub.textContent = item.subtotal || '—';

                    tr.append(tdName, tdQty, tdUnit, tdSub);
                    tbody.appendChild(tr);
                });
            });
        });
    </script>
@endsection
