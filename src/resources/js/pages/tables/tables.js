document.addEventListener('DOMContentLoaded', () => {

    // ==========================================
    // DATATABLES: SEARCH DAN FILTER
    // ==========================================
    window.addEventListener('load', function () {
        const table = window.LaravelDataTables?.['tables-table'];

        if (!table) {
            console.error('DataTables Manajemen Meja tidak ditemukan.');
            return;
        }

        const statusFilter = document.getElementById('tableStatus');
        const canteenFilter = document.getElementById('tableCanteen');
        const resetButton = document.getElementById('resetTableFilters');
        const filtersContainer = document.getElementById('tableFilters');

        const searchContainer = document.querySelector(
            '#tables-table_wrapper .dt-search'
        );

        // Gabungkan pencarian dan filter
        if (filtersContainer && searchContainer) {
            searchContainer.classList.add(
                'd-flex',
                'flex-wrap',
                'align-items-center',
                'gap-2'
            );

            const searchLabel = searchContainer.querySelector('label');

            if (searchLabel) {
                searchLabel.classList.add('mb-0');
            }

            const searchInput = searchContainer.querySelector('input');

            if (searchInput) {
                searchInput.style.width = '260px';
            }

            filtersContainer.classList.add(
                'd-flex',
                'flex-wrap',
                'align-items-center',
                'gap-2'
            );

            searchContainer.appendChild(filtersContainer);
        }

        // Filter status
        if (statusFilter) {
            statusFilter.addEventListener('change', function () {
                table.ajax.reload();
            });
        }

        // Filter lokasi kantin
        if (canteenFilter) {
            canteenFilter.addEventListener('change', function () {
                table.ajax.reload();
            });
        }

        // Reset semua filter dan pencarian
        if (resetButton) {
            resetButton.addEventListener('click', function () {
                if (statusFilter) {
                    statusFilter.value = '';
                }

                if (canteenFilter) {
                    canteenFilter.value = '';
                }

                table.search('').draw();
            });
        }
    });

    // ==========================================
    // KONFIRMASI AKSI MEJA
    // ==========================================
    document.addEventListener('submit', async (event) => {
        const form = event.target;

        if (form.matches('.deactivate-table-form')) {
            event.preventDefault();

            const result = await Swal.fire({
                title: 'Nonaktifkan meja?',
                text: 'Meja tidak akan dapat digunakan oleh pelanggan selama berstatus nonaktif.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Ya, nonaktifkan',
                cancelButtonText: 'Batal',
                reverseButtons: true,
            });

            if (result.isConfirmed) {
                form.submit();
            }

            return;
        }

        if (form.matches('.activate-table-form')) {
            event.preventDefault();

            const result = await Swal.fire({
                title: 'Aktifkan meja?',
                text: 'Meja akan kembali tersedia untuk digunakan.',
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'Ya, aktifkan',
                cancelButtonText: 'Batal',
                reverseButtons: true,
            });

            if (result.isConfirmed) {
                form.submit();
            }

            return;
        }

        if (form.matches('.restore-table-form')) {
            event.preventDefault();

            const result = await Swal.fire({
                title: 'Pulihkan meja?',
                text: 'Meja akan dikembalikan ke Master Meja.',
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: 'Ya, pulihkan',
                cancelButtonText: 'Batal',
                reverseButtons: true,
            });

            if (result.isConfirmed) {
                form.submit();
            }

            return;
        }

        if (form.matches('.force-delete-table-form')) {
            event.preventDefault();

            const result = await Swal.fire({
                title: 'Hapus permanen?',
                text: 'Data meja ini tidak dapat dipulihkan kembali.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Ya, hapus permanen',
                cancelButtonText: 'Batal',
                reverseButtons: true,
            });

            if (result.isConfirmed) {
                form.submit();
            }
        }
    });

    // ==========================================
    // TOOLTIP BOOTSTRAP
    // ==========================================
    function initializeTooltips() {
        document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach((element) => {
            bootstrap.Tooltip.getOrCreateInstance(element);
        });
    }

    initializeTooltips();

    if (window.jQuery) {
        $('#tables-table').on('draw.dt', function () {
            initializeTooltips();
        });
    }

});