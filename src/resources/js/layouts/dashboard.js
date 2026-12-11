document.addEventListener('DOMContentLoaded', function () {
    const toggle = document.getElementById('sidebarToggle');
    const overlay = document.getElementById('sidebarOverlay');
    // Start expanded on each page so navigation always has the same starting state.
    if (window.innerWidth > 991) {
        document.body.classList.remove('sidebar-collapsed');
    }

    if (toggle) {
        const updateExpandedState = () => {
            const isExpanded = window.innerWidth <= 991
                ? document.body.classList.contains('sidebar-mobile-open')
                : !document.body.classList.contains('sidebar-collapsed');

            toggle.setAttribute(
                'aria-expanded',
                isExpanded ? 'true' : 'false',
            );
        };

        updateExpandedState();

        toggle.addEventListener('click', function () {
            if (window.innerWidth <= 991) {
                document.body.classList.toggle('sidebar-mobile-open');
            } else {
                document.body.classList.toggle('sidebar-collapsed');
            }

            updateExpandedState();
        });
    }

    if (overlay) {
        overlay.addEventListener('click', function () {
            document.body.classList.remove('sidebar-mobile-open');
            toggle?.setAttribute('aria-expanded', 'false');
        });
    }

    window.addEventListener('resize', function () {
        if (window.innerWidth > 991) {
            document.body.classList.remove('sidebar-mobile-open');
            toggle?.setAttribute('aria-expanded', document.body.classList.contains('sidebar-collapsed') ? 'false' : 'true');
        }
    });

});
