window.addEventListener('load', () => {
    const table = window.LaravelDataTables?.['outlets-table'];
    const filters = document.getElementById('outletFilters');

    if (!table || !filters) return;

    const searchContainer = document.querySelector('#outlets-table_wrapper .dt-search');
    const statusFilter = document.getElementById('outletStatus');
    const resetButton = document.getElementById('resetOutletFilters');

    if (searchContainer) {
        searchContainer.classList.add('d-flex', 'flex-wrap', 'align-items-center', 'gap-2');
        filters.classList.add('mb-0');
        searchContainer.appendChild(filters);
    }

    statusFilter?.addEventListener('change', () => table.ajax.reload());

    resetButton?.addEventListener('click', () => {
        if (statusFilter) statusFilter.value = '';
        table.search('').draw();
    });
});

document.addEventListener('submit', (event) => {
    const form = event.target.closest(
        '.outlet-status-form, .outlet-delete-form, .outlet-restore-form, .outlet-force-delete-form'
    );

    if (!form) return;
    event.preventDefault();

    let options;

    if (form.matches('.outlet-status-form')) {
        options = {
            title: 'Konfirmasi Status Outlet',
            text: `Apakah Anda yakin ingin ${form.dataset.status} outlet "${form.dataset.name}"?`,
            icon: 'question',
            confirmButtonText: 'Ya, lanjutkan',
        };
    } else if (form.matches('.outlet-restore-form')) {
        options = {
            title: 'Pulihkan Outlet?',
            text: `Outlet "${form.dataset.name}" akan dipulihkan dalam status nonaktif.`,
            icon: 'question',
            confirmButtonText: 'Ya, pulihkan',
        };
    } else if (form.matches('.outlet-force-delete-form')) {
        options = {
            title: 'Hapus Outlet Permanen?',
            text: `Outlet "${form.dataset.name}" akan dihapus permanen dan tidak dapat dipulihkan.`,
            icon: 'warning',
            confirmButtonText: 'Ya, hapus permanen',
            confirmButtonColor: '#dc3545',
        };
    } else {
        options = {
            title: 'Hapus Outlet?',
            text: `Outlet "${form.dataset.name}" akan dipindahkan ke Pemulihan Outlet.`,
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
