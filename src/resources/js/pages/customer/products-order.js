document.addEventListener('DOMContentLoaded', () => {
    // Hanya aktif pada halaman produk pelanggan.
    const productPage = document.querySelector('[data-customer-products]');

    if (!productPage) {
        return;
    }

    const syncCartCounters = (totalItems = null) => {
        let total = totalItems;

        if (total === null || Number.isNaN(Number(total))) {
            total = Array.from(productPage.querySelectorAll('[data-cart-quantity]'))
                .reduce((sum, el) => sum + (parseInt(el.textContent, 10) || 0), 0);
        }

        document.querySelectorAll('[data-navbar-cart-count], [data-products-cart-count]').forEach(el => {
            el.textContent = total;
        });
    };

    productPage.querySelectorAll('[data-cart-action]').forEach(form => {
        form.addEventListener('submit', async event => {
            event.preventDefault();

            const button = form.querySelector('button[type="submit"]');
            const container = form.closest('.cust-qty-box') || form.closest('.d-flex');
            const quantityElement = container?.querySelector('[data-cart-quantity]');
            const decreaseButton = container?.querySelector('[data-cart-decrease]');
            const isDecreaseButton = button && button.hasAttribute('data-cart-decrease');

            if (button?.disabled) {
                return;
            }

            if (button) {
                button.disabled = true;
            }

            let nextQuantity = null;

            try {
                const response = await fetch(form.action, {
                    method: 'POST',
                    headers: {
                        Accept: 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                    },
                    body: new FormData(form),
                });

                const result = await response.json();

                if (!response.ok || !result.success) {
                    throw new Error(result.message || 'Gagal memperbarui keranjang.');
                }

                nextQuantity = Number(result.quantity ?? 0);

                if (quantityElement) {
                    quantityElement.textContent = nextQuantity;
                }

                if (decreaseButton) {
                    decreaseButton.disabled = nextQuantity <= 0;
                }

                syncCartCounters(result.total_items ?? null);
            } catch (error) {
                console.error(error);

                if (window.Swal) {
                    window.Swal.fire({
                        icon: 'error',
                        title: 'Gagal',
                        text: error.message,
                    });
                }
            } finally {
                if (button) {
                    if (isDecreaseButton && nextQuantity !== null && nextQuantity <= 0) {
                        button.disabled = true;
                    } else {
                        button.disabled = false;
                    }
                }
            }
        });
    });
});
