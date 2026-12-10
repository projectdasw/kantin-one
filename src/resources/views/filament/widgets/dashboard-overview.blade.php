<div class="kantin-dashboard-overview">
    <section class="kantin-dashboard-welcome">
        <div>
            <span class="kantin-dashboard-eyebrow">{{ now()->locale('id')->translatedFormat('l, d F Y') }}</span>
            <h2>Selamat datang, {{ $userName }} <span aria-hidden="true">👋</span></h2>
            <p>Berikut gambaran singkat aktivitas pengelolaan kantin Anda.</p>
        </div>
        <span class="kantin-welcome-mark" aria-hidden="true"><i class="fa-solid fa-chart-simple"></i></span>
    </section>

    <div class="row g-3 kantin-dashboard-stat-grid">
        @foreach ($stats as $stat)
            <div class="col-12 col-sm-6 col-xl-3">
                <article class="kantin-dashboard-stat-card h-100">
                    <div class="kantin-stat-card-top">
                        <span class="kantin-stat-icon kantin-stat-icon-{{ $stat['tone'] }}"><i class="{{ $stat['icon'] }}"></i></span>
                        <span class="kantin-stat-period">Saat ini</span>
                    </div>
                    <div class="kantin-stat-value">{{ number_format($stat['value'], 0, ',', '.') }}</div>
                    <div class="kantin-stat-label">{{ $stat['label'] }}</div>
                    <div class="kantin-stat-note">{{ $stat['note'] }}</div>
                </article>
            </div>
        @endforeach
    </div>

    <div class="row g-3 kantin-dashboard-content-grid">
        <div class="col-12 col-xl-7">
            <section class="kantin-dashboard-panel h-100">
                <div class="kantin-panel-heading">
                    <div>
                        <h3>Pesanan terbaru</h3>
                        <p>Transaksi yang baru masuk ke sistem</p>
                    </div>
                    <span class="kantin-panel-heading-icon"><i class="fa-solid fa-arrow-trend-up"></i></span>
                </div>
                @if ($recentOrders->isEmpty())
                    <div class="kantin-dashboard-empty"><i class="fa-regular fa-clipboard"></i><span>Belum ada pesanan.</span></div>
                @else
                    <div class="kantin-table-scroll">
                        <table class="kantin-dashboard-table">
                            <thead><tr><th>Pesanan</th><th>Pelanggan</th><th>Status</th><th class="kantin-text-end">Total</th></tr></thead>
                            <tbody>
                                @foreach ($recentOrders as $order)
                                    <tr>
                                        <td><strong>{{ $order->order_number ?: 'ORD-' . strtoupper(substr($order->id, 0, 8)) }}</strong><small>{{ $order->created_at?->format('H:i') ?? '—' }}</small></td>
                                        <td>{{ $order->customer_name ?: 'Pelanggan' }}</td>
                                        <td><span class="kantin-order-status kantin-order-status-{{ \Illuminate\Support\Str::slug($order->status ?: 'menunggu') }}">{{ ucwords(str_replace('_', ' ', $order->status ?: 'menunggu')) }}</span></td>
                                        <td class="kantin-text-end kantin-cell-amount">Rp{{ number_format((float) $order->total, 0, ',', '.') }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </section>
        </div>

        <div class="col-12 col-xl-5">
            <section class="kantin-dashboard-panel h-100">
                <div class="kantin-panel-heading">
                    <div><h3>Aktivitas terbaru</h3><p>Perubahan terakhir di sistem</p></div>
                    <span class="kantin-panel-heading-icon"><i class="fa-solid fa-clock-rotate-left"></i></span>
                </div>
                @if ($recentActivities->isEmpty())
                    <div class="kantin-dashboard-empty"><i class="fa-regular fa-bell"></i><span>Aktivitas belum tercatat.</span></div>
                @else
                    <ul class="kantin-activity-list">
                        @foreach ($recentActivities as $activity)
                            <li class="kantin-activity-item">
                                <span class="kantin-activity-marker"><i class="fa-solid fa-bolt"></i></span>
                                <div class="kantin-activity-copy">
                                    <strong>{{ $activity->user?->name ?? 'Sistem' }}</strong>
                                    <span>{{ $activity->description ?: ucwords(str_replace(['.', '_'], ' ', $activity->activity)) }}</span>
                                    <small>{{ $activity->created_at?->diffForHumans() ?? 'Waktu tidak tersedia' }}</small>
                                </div>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>
        </div>
    </div>

    <section class="kantin-dashboard-revenue">
        <span class="kantin-revenue-icon"><i class="fa-solid fa-wallet"></i></span>
        <div><small>Total nilai pesanan hari ini</small><strong>Rp{{ number_format((float) $todayOrderTotal, 0, ',', '.') }}</strong></div>
        <span class="kantin-revenue-caption">Diperbarui otomatis dari transaksi</span>
    </section>
</div>
