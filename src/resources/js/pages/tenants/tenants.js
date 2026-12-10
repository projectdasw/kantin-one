window.addEventListener('load', () => {
    const table = window.LaravelDataTables?.['tenants-table'];
    const filters = document.getElementById('tenantFilters');

    if (!table || !filters) return;

    const searchContainer = document.querySelector('#tenants-table_wrapper .dt-search');
    const searchInput = searchContainer?.querySelector('input');
    const statusFilter = document.getElementById('tenantStatus');
    const resetButton = document.getElementById('resetTenantFilters');

    if (searchContainer) {
        searchContainer.classList.add('d-flex', 'flex-wrap', 'align-items-center', 'gap-2');
        searchInput?.classList.add('form-control-sm');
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
        '.tenant-status-form, .tenant-delete-form, .tenant-restore-form, .tenant-force-delete-form'
    );

    if (!form) return;
    event.preventDefault();

    let options;

    if (form.matches('.tenant-status-form')) {
        options = {
            title: 'Konfirmasi Status Tenant',
            text: `Apakah Anda yakin ingin ${form.dataset.status} tenant "${form.dataset.name}"?`,
            icon: 'question',
            confirmButtonText: 'Ya, lanjutkan',
        };
    } else if (form.matches('.tenant-restore-form')) {
        options = {
            title: 'Pulihkan Tenant?',
            text: `Pulihkan tenant "${form.dataset.name}"?`,
            icon: 'question',
            confirmButtonText: 'Ya, pulihkan',
        };
    } else if (form.matches('.tenant-force-delete-form')) {
        options = {
            title: 'Hapus Tenant Permanen?',
            text: `Tenant "${form.dataset.name}" akan dihapus permanen dan tidak dapat dipulihkan.`,
            icon: 'warning',
            confirmButtonText: 'Ya, hapus permanen',
            confirmButtonColor: '#dc3545',
        };
    } else {
        options = {
            title: 'Hapus Tenant?',
            text: `Apakah Anda yakin ingin menghapus tenant "${form.dataset.name}"?`,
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
