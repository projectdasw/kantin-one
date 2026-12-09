document.addEventListener('DOMContentLoaded', () => {

    // ==========================================
    // DATATABLES: FILTER LOKASI KANTIN
    // ==========================================
    window.addEventListener('load', function () {
        const table = window.LaravelDataTables?.['inactive-tables-table'];

        if (!table) {
            console.error('DataTables Meja Nonaktif tidak ditemukan.');
            return;
        }

        const canteenFilter = document.getElementById('inactiveTableCanteen');
        const resetButton = document.getElementById('resetInactiveTableFilters');
        const filtersContainer = document.getElementById('inactiveTableFilters');

        const searchContainer = document.querySelector(
            '#inactive-tables-table_wrapper .dt-search'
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

    // Konfirmasi hapus dan nonaktifkan meja
    document.addEventListener('submit', async (event) => {
        const form = event.target;

        // Konfirmasi hapus
        if (form.matches('.delete-table-form')) {
            event.preventDefault();

            const result = await Swal.fire({
                title: 'Hapus meja?',
                text: 'Meja akan dipindahkan ke Recycle Bin.',
                icon: 'warning',
                showCancelButton: true,
                confirmButtonText: 'Ya, hapus',
                cancelButtonText: 'Batal',
                reverseButtons: true,
            });

            if (result.isConfirmed) {
                form.submit();
            }

            return;
        }

        // Konfirmasi aktifkan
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
        }
    });
});