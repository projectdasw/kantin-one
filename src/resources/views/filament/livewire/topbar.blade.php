@php
    $user = filament()->auth()->user();
    $role = $user?->role ?? '';
@endphp

<div
    x-data="filamentSidebarBackground"
    x-bind:inert="$store.sidebar.isOpenMobile && ! hasOpenModal"
    class="fi-topbar-ctn"
>
    <nav class="fi-topbar dashboard-filament-topbar" aria-label="Navigasi halaman">
        <div class="dashboard-filament-topbar-inner">
            <div class="dashboard-filament-topbar-start">
                <button
                    type="button"
                    class="dashboard-filament-menu-toggle"
                    aria-label="Buka atau tutup sidebar"
                    aria-controls="fi-main-sidebar"
                    x-data="{}"
                    x-bind:aria-expanded="$store.sidebar.isOpen.toString()"
                    x-on:click="$store.sidebar.isOpen ? $store.sidebar.close() : $store.sidebar.open($event.currentTarget)"
                >
                    <i class="fa-solid fa-bars"></i>
                </button>
                <nav class="dashboard-filament-breadcrumb" aria-label="breadcrumb">
                    <span>Pages</span>
                    <i class="fa-solid fa-chevron-right" aria-hidden="true"></i>
                    <strong>{{ $pageTitle }}</strong>
                </nav>
            </div>

            <div class="dashboard-filament-topbar-actions">
                <time class="dashboard-filament-date" datetime="{{ $todayDateTime }}" aria-label="Tanggal hari ini">
                    <i class="fa-regular fa-calendar" aria-hidden="true"></i>
                    <span>{{ $todayDate }}</span>
                </time>
                <button
                    class="dashboard-filament-theme-toggle"
                    type="button"
                    aria-label="Ganti tema terang atau gelap"
                    x-data="{}"
                    x-bind:title="$store.theme === 'dark' ? 'Gunakan tema terang' : 'Gunakan tema gelap'"
                    x-on:click="window.dispatchEvent(new CustomEvent('theme-changed', { detail: $store.theme === 'dark' ? 'light' : 'dark' }))"
                >
                    <i class="fa-solid fa-sun" x-show="$store.theme === 'dark'" aria-hidden="true"></i>
                    <i class="fa-solid fa-moon" x-show="$store.theme !== 'dark'" aria-hidden="true"></i>
                </button>

                <div class="dashboard-filament-user-menu" x-data="{ open: false }" x-on:click.outside="open = false">
                    <button
                        class="dashboard-filament-profile"
                        type="button"
                        aria-label="Menu akun"
                        x-bind:aria-expanded="open.toString()"
                        x-on:click="open = ! open"
                    >
                        <span class="profile-avatar">{{ strtoupper(substr($user?->name ?? 'U', 0, 1)) }}</span>
                        <span class="profile-info">
                            <strong>{{ $user?->name }}</strong>
                            <small>{{ ucwords(str_replace('_', ' ', $role)) }}</small>
                        </span>
                        <i class="fa-solid fa-chevron-down" aria-hidden="true"></i>
                    </button>

                    <div class="dashboard-filament-profile-menu" x-cloak x-show="open">
                        <form action="{{ filament()->getLogoutUrl() }}" method="POST">
                            @csrf
                            <button type="submit" class="dashboard-filament-logout">
                                <i class="fa-solid fa-right-from-bracket" aria-hidden="true"></i>
                                Keluar
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </nav>
</div>

<script>
    document.addEventListener('livewire:navigated', initializeBootstrapTooltips);
    document.addEventListener('DOMContentLoaded', initializeBootstrapTooltips);

    function initializeBootstrapTooltips() {
        if (! window.bootstrap?.Tooltip) return;

        document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach((element) => {
            window.bootstrap.Tooltip.getOrCreateInstance(element);
        });
    }
</script>
