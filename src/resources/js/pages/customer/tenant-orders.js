
document.addEventListener('DOMContentLoaded', () => {
    const ordersContainer = document.getElementById('ordersContainer');
    const searchInput = document.getElementById('searchOrders');
    const filterContainer = document.getElementById('orderFilters');
    const refreshButton = document.getElementById('refreshOrders');

    if (!ordersContainer || !searchInput || !filterContainer) {
        return;
    }

    const i18n = window.KantinOrdersI18n ?? {};
    const dateLocale = i18n.locale ?? (document.documentElement.lang === 'en' ? 'en-US' : 'id-ID');
    const t = {
        csrfMissing: i18n.csrfMissing ?? 'Token keamanan tidak ditemukan. Silakan muat ulang halaman.',
        updateFailed: i18n.updateFailed ?? 'Gagal memperbarui status pesanan.',
        loading: i18n.loading ?? 'Memuat pesanan...',
        fetchFailed: i18n.fetchFailed ?? 'Gagal mengambil data pesanan.',
        loadError: i18n.loadError ?? 'Gagal memuat pesanan. Silakan coba kembali.',
        empty: i18n.empty ?? 'Belum ada pesanan masuk',
        orderedAt: i18n.orderedAt ?? 'Dipesan:',
        serviceLabel: i18n.serviceLabel ?? 'Layanan:',
        pickupSchedule: i18n.pickupSchedule ?? 'Jadwal Pengambilan:',
        productList: i18n.productList ?? 'Daftar Produk',
        subtotal: i18n.subtotal ?? 'Subtotal',
        customerNotes: i18n.customerNotes ?? 'Catatan Pelanggan',
        tenantNotes: i18n.tenantNotes ?? 'Catatan untuk Tenant',
        serviceTypes: {
            dine_in: i18n.serviceTypes?.dine_in ?? 'Dine In',
            take_away: i18n.serviceTypes?.take_away ?? 'Take Away',
            after_activity: i18n.serviceTypes?.after_activity ?? 'After Activity',
        },
        status: {
            pending: {
                label: i18n.status?.pending?.label ?? 'Menunggu Konfirmasi',
                button: i18n.status?.pending?.button ?? 'Terima Pesanan',
            },
            preparing: {
                label: i18n.status?.preparing?.label ?? 'Sedang Diproses',
                button: i18n.status?.preparing?.button ?? 'Siap Diambil',
            },
            ready: {
                label: i18n.status?.ready?.label ?? 'Siap Diambil',
                button: i18n.status?.ready?.button ?? 'Selesaikan Pesanan',
            },
            completed: {
                label: i18n.status?.completed?.label ?? 'Selesai',
                button: null,
            },
        },
    };

    const dataUrl = '/tenant/orders';
    let activeFilter = 'all';
    let searchKeyword = '';
    let searchDebounceTimer = null;

    const countElements = {
        pending: document.getElementById('countWaiting'),
        preparing: document.getElementById('countProcessing'),
        ready: document.getElementById('countReady'),
        completed: document.getElementById('countCompleted'),
    };


    async function updateOrderStatus(orderId, newStatus) {
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;

        if (!csrfToken) {
            alert(t.csrfMissing);
            return;
        }

        try {
            const response = await fetch('/tenant/orders/update-status', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken,
                    'X-Requested-With': 'XMLHttpRequest',
                },
                body: JSON.stringify({
                    tenant_order_id: orderId,
                    status: newStatus,
                }),
            });

            const result = await response.json();

            if (!response.ok) {
                throw new Error(result.message ?? t.updateFailed);
            }

            await loadOrders({ showLoading: false });
        } catch (error) {
            console.error(error);
            alert(error.message);
        }
    }

    async function loadOrders({ showLoading = true } = {}) {
        if (showLoading) {
            ordersContainer.innerHTML = `
                <div class="text-center py-4">
                    <div class="spinner-border text-primary" role="status"></div>
                    <div class="small text-muted mt-2">${escapeHtml(t.loading)}</div>
                </div>
            `;
        }

        const params = new URLSearchParams({
            status: activeFilter,
            search: searchKeyword,
        });

        try {
            const response = await fetch(`${dataUrl}?${params}`, {
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                },
            });

            if (!response.ok) {
                throw new Error(t.fetchFailed);
            }

            const result = await response.json();

            Object.entries(countElements).forEach(([status, element]) => {
                if (element) {
                    element.textContent = result.counts?.[
                        status === 'pending' ? 'waiting' :
                        status === 'preparing' ? 'processing' :
                        status
                    ] ?? 0;
                }
            });

            renderOrders(result.orders ?? []);
        } catch (error) {
            console.error(error);

            if (showLoading) {
                ordersContainer.innerHTML = `
                    <div class="alert alert-danger mb-0">
                        ${escapeHtml(t.loadError)}
                    </div>
                `;
            }
        }
    }


    function renderOrders(orders) {
        if (!orders.length) {
            ordersContainer.innerHTML = `
                <div class="ops-empty-state">
                    <div class="display-6 text-secondary mb-2">
                        <i class="fa-solid fa-receipt"></i>
                    </div>
                    <h6 class="m-0 fw-semibold text-dark">${escapeHtml(t.empty)}</h6>
                </div>
            `;
            return;
        }

        const statusConfig = {
            pending: {
                label: t.status.pending.label,
                badge: 'bg-warning text-dark',
                button: t.status.pending.button,
                nextStatus: 'preparing',
                buttonClass: 'btn-primary',
            },
            preparing: {
                label: t.status.preparing.label,
                badge: 'bg-info text-dark',
                button: t.status.preparing.button,
                nextStatus: 'ready',
                buttonClass: 'btn-success',
            },
            ready: {
                label: t.status.ready.label,
                badge: 'bg-success',
                button: t.status.ready.button,
                nextStatus: 'completed',
                buttonClass: 'btn-dark',
            },
            completed: {
                label: t.status.completed.label,
                badge: 'bg-secondary',
                button: null,
                nextStatus: null,
                buttonClass: null,
            },
        };

        ordersContainer.innerHTML = orders.map(order => {
            const config = statusConfig[order.status] ?? statusConfig.pending;

            return `
                <div class="card border shadow-sm rounded-3 mb-3">
                    <div class="card-body">
                        <div class="d-flex justify-content-between align-items-start gap-2">
                            <div>
                                <h6 class="fw-bold mb-1">
                                    ${escapeHtml(order.order_number)}
                                </h6>
                                <div class="small text-muted">
                                    ${escapeHtml(order.order?.customer_name ?? '-')}
                                </div>
                                ${order.order?.created_at ? `
                                    <div class="small text-muted mt-1">
                                        <i class="fa-regular fa-clock me-1"></i>
                                        ${escapeHtml(t.orderedAt)}
                                        ${escapeHtml(new Intl.DateTimeFormat(dateLocale, {
                                            day: '2-digit',
                                            month: 'long',
                                            year: 'numeric',
                                            hour: '2-digit',
                                            minute: '2-digit',
                                            timeZone: 'Asia/Jakarta',
                                        }).format(new Date(order.order.created_at)))}
                                    </div>
                                ` : ''}
                                <div class="small text-muted mt-1">
                                    ${escapeHtml(t.serviceLabel)}
                                    ${escapeHtml(t.serviceTypes[order.order?.service_type] ?? '-')}
                                </div>
                                ${order.order?.service_type === 'after_activity' &&
                                    order.order?.pickup_date && order.order?.pickup_time ? `
                                    <div class="small text-muted mt-1">
                                        <i class="fa-regular fa-calendar me-1"></i>
                                        ${escapeHtml(t.pickupSchedule)}
                                        ${escapeHtml(formatPickupDate(order.order.pickup_date))}
                                        ${escapeHtml(String(order.order.pickup_time).slice(0, 5))}
                                    </div>
                                ` : ''}
                            </div>
                            <span class="badge ${config.badge} rounded-pill">
                                ${escapeHtml(config.label)}
                            </span>
                        </div>
                        <div class="fs-5 fw-bold text-success mt-2">
                            ${escapeHtml(order.pickup_code)}
                        </div>
                        <hr class="my-2 opacity-10">
                        <div class="mb-2">
                            <div class="small fw-semibold mb-2">
                                ${escapeHtml(t.productList)}
                            </div>
                            <div class="d-flex flex-column gap-2 mb-2">
                                ${(order.items ?? []).map(item => `
                                    <div class="d-flex justify-content-between align-items-center">
                                        <span class="small">
                                            ${escapeHtml(item.product_name)}
                                        </span>
                                        <span class="badge bg-light text-dark border">
                                            ${escapeHtml(item.quantity)}x
                                        </span>
                                    </div>
                                `).join('')}
                            </div>
                            <div class="d-flex justify-content-between align-items-center border-top pt-2 mb-2">
                                <span class="small fw-semibold">${escapeHtml(t.subtotal)}</span>
                                <span class="fw-bold text-primary">
                                    Rp ${Number(order.subtotal).toLocaleString('id-ID')}
                                </span>
                            </div>
                            ${order.order?.notes ? `
                                <div class="mb-2">
                                    <div class="small fw-semibold mb-1">
                                        ${escapeHtml(t.customerNotes)}
                                    </div>
                                    <div class="small text-muted bg-light rounded-2 p-2">
                                        ${escapeHtml(order.order.notes)}
                                    </div>
                                </div>
                            ` : ''}
                            ${order.notes ? `
                                <div class="mb-2">
                                    <div class="small fw-semibold mb-1">
                                        ${escapeHtml(t.tenantNotes)}
                                    </div>
                                    <div class="small text-muted bg-warning-subtle rounded-2 p-2">
                                        ${escapeHtml(order.notes)}
                                    </div>
                                </div>
                            ` : ''}
                        </div>
                        ${config.button ? `
                            <div class="d-flex justify-content-end mt-3">
                                <button
                                    type="button"
                                    class="btn ${config.buttonClass} btn-sm rounded-3 px-3 fw-semibold"
                                    data-order-id="${escapeHtml(order.id)}"
                                    data-next-status="${config.nextStatus}">
                                    ${escapeHtml(config.button)}
                                </button>
                            </div>
                        ` : ''}
                    </div>
                </div>
            `;
        }).join('');
    }

    function escapeHtml(value) {
        return String(value).replace(/[&<>"']/g, character => ({
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#039;',
        })[character]);
    }


    function formatPickupDate(value) {
        if (!value) {
            return '-';
        }

        const date = new Date(value);

        if (Number.isNaN(date.getTime())) {
            return '-';
        }

        return new Intl.DateTimeFormat(dateLocale, {
            day: '2-digit',
            month: 'long',
            year: 'numeric',
            timeZone: 'Asia/Jakarta',
        }).format(date);
    }

    searchInput.addEventListener('input', () => {
        clearTimeout(searchDebounceTimer);
        searchDebounceTimer = setTimeout(() => {
            searchKeyword = searchInput.value.trim();
            loadOrders();
        }, 250);
    });

    filterContainer.addEventListener('click', event => {
        const button = event.target.closest('[data-filter]');

        if (!button) {
            return;
        }

        activeFilter = button.dataset.filter;

        filterContainer.querySelectorAll('[data-filter]').forEach(item => {
            item.classList.remove('active');
        });

        button.classList.add('active');
        loadOrders();
    });


    ordersContainer.addEventListener('click', event => {
        const button = event.target.closest('[data-order-id][data-next-status]');

        if (!button) {
            return;
        }

        updateOrderStatus(
            button.dataset.orderId,
            button.dataset.nextStatus
        );
    });

    refreshButton?.addEventListener('click', () => {
        loadOrders({ showLoading: true });
    });

    // Pemuatan pertama
    loadOrders({ showLoading: true });

    // Pembaruan otomatis setiap 10 detik
    window.KantinAutoRefresh?.start(() => {
        return loadOrders({ showLoading: false });
    }, 10000);
});
