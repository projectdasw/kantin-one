
document.addEventListener('DOMContentLoaded', () => {

    // ==========================================
    // DATATABLES: FILTER LOKASI KANTIN
    // ==========================================
    window.addEventListener('load', function () {
        const table = window.LaravelDataTables?.['trash-tables-table'];

        if (!table) {
            console.error('DataTables Recycle Bin Meja tidak ditemukan.');
            return;
        }

        const canteenFilter = document.getElementById('trashTableCanteen');
        const resetButton = document.getElementById('resetTrashTableFilters');
        const filtersContainer = document.getElementById('trashTableFilters');

        const searchContainer = document.querySelector(
            '#trash-tables-table_wrapper .dt-search'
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

            searchContainer.appendChild(filtersContainer);
        }

        // Filter lokasi kantin
        if (canteenFilter) {
            canteenFilter.addEventListener('change', function () {
                table.ajax.reload();
            });
        }

        // Reset filter dan pencarian
        if (resetButton) {
            resetButton.addEventListener('click', function () {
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

        // Konfirmasi pulihkan meja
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

        // Konfirmasi hapus permanen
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
        $('#trash-tables-table').on('draw.dt', function () {
            initializeTooltips();
        });
    }

});
