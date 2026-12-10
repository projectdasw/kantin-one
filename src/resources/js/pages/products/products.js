window.addEventListener('load', () => {
    const filters = document.getElementById('productFilters');
    const tableId = document.querySelector('#products-table') ? 'products-table' : null;
    const table = tableId ? window.LaravelDataTables?.[tableId] : null;

    if (!filters || !table) return;

    const searchContainer = document.querySelector('#products-table_wrapper .dt-search');
    const tenantFilter = document.getElementById('productTenant');
    const statusFilter = document.getElementById('productStatus');
    const resetButton = document.getElementById('resetProductFilters');

    if (searchContainer) {
        searchContainer.classList.add('d-flex', 'flex-wrap', 'align-items-center', 'gap-2');
        filters.classList.add('mb-0');
        searchContainer.appendChild(filters);
    }

    tenantFilter?.addEventListener('change', () => table.ajax.reload());
    statusFilter?.addEventListener('change', () => table.ajax.reload());

    resetButton?.addEventListener('click', () => {
        if (tenantFilter) tenantFilter.value = '';
        if (statusFilter) statusFilter.value = '';
        table.search('').draw();
    });
});

document.addEventListener('submit', (event) => {
    const form = event.target.closest(
        '.product-status-form, .product-delete-form, .product-restore-form, .product-force-delete-form'
    );

    if (!form) return;
    event.preventDefault();

    let options;

    if (form.matches('.product-status-form')) {
        options = {
            title: 'Konfirmasi Status Menu',
            text: `Apakah Anda yakin ingin ${form.dataset.status} menu "${form.dataset.name}"?`,
            icon: 'question',
            confirmButtonText: 'Ya, lanjutkan',
        };
    } else if (form.matches('.product-restore-form')) {
        options = {
            title: 'Pulihkan Menu?',
            text: `Menu "${form.dataset.name}" akan dipulihkan dengan status tidak tersedia.`,
            icon: 'question',
            confirmButtonText: 'Ya, pulihkan',
        };
    } else if (form.matches('.product-force-delete-form')) {
        options = {
            title: 'Hapus Menu Permanen?',
            text: `Menu "${form.dataset.name}" akan dihapus permanen dan tidak dapat dipulihkan.`,
            icon: 'warning',
            confirmButtonText: 'Ya, hapus permanen',
            confirmButtonColor: '#dc3545',
        };
    } else {
        options = {
            title: 'Hapus Menu?',
            text: `Menu "${form.dataset.name}" akan dipindahkan ke Pemulihan Menu.`,
            icon: 'warning',
            confirmButtonText: 'Ya, hapus',
            confirmButtonColor: '#dc3545',
        };
    }

    Swal.fire({
        ...options,
        showCancelButton: true,
        cancelButtonText: 'Batal',
    }).then((result) => {
        if (result.isConfirmed) form.submit();
    });
});
