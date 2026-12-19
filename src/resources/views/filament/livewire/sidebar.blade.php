<div
    x-data="{
        tooltipLabel: '',
        tooltipLeft: 0,
        tooltipTop: 0,
        setTooltip(event) {
            const item = event.target.closest('.kantin-filament-nav-link')
            const sidebar = document.getElementById('fi-main-sidebar')

            if (! item || window.innerWidth < 1024 || sidebar?.classList.contains('fi-sidebar-open')) {
                this.tooltipLabel = ''
                return
            }

            const icon = item.querySelector('.kantin-filament-nav-icon')
            const bounds = (icon ?? item).getBoundingClientRect()

            this.tooltipLabel = item.dataset.tooltip ?? item.getAttribute('aria-label') ?? ''
            this.tooltipLeft = bounds.right + 4
            this.tooltipTop = bounds.top + (bounds.height / 2)
        },
    }"
    x-on:mouseover="setTooltip($event)"
    x-on:focusin="setTooltip($event)"
    x-on:mouseout="if ($event.target.closest('.kantin-filament-nav-link') && ! $event.relatedTarget?.closest('.kantin-filament-nav-link')) tooltipLabel = ''"
    x-on:focusout="if ($event.target.closest('.kantin-filament-nav-link') && ! $event.relatedTarget?.closest('.kantin-filament-nav-link')) tooltipLabel = ''"
>
    <template x-teleport="body">
        <div
            x-cloak
            x-show="tooltipLabel"
            x-transition.opacity.scale.95.duration.150ms
            class="kantin-sidebar-hover-label"
            x-bind:style="`top: ${tooltipTop}px; left: ${tooltipLeft}px;`"
            x-text="tooltipLabel"
        ></div>
    </template>

    <aside
        id="fi-main-sidebar"
        x-data="filamentSidebar({
            hasTopNavigation: @js(filament()->hasTopNavigation()),
            isSidebarCollapsibleOnDesktop: @js(filament()->isSidebarCollapsibleOnDesktop()),
            isSidebarFullyCollapsibleOnDesktop: @js(filament()->isSidebarFullyCollapsibleOnDesktop()),
        })"
        @if (filament()->isSidebarCollapsibleOnDesktop() || filament()->isSidebarFullyCollapsibleOnDesktop())
            x-cloak
        @else
            x-cloak="-lg"
        @endif
        x-bind:class="{ 'fi-sidebar-open': $store.sidebar.isOpen }"
        x-bind:inert="isHidden"
        x-init="if (! $store.sidebar.isMobile) { $store.sidebar.open() }"
        x-effect="focusInitialNavigation()"
        x-on:keydown.tab="handleTab($event)"
        x-on:keydown.escape.document="handleEscape($event)"
        class="fi-sidebar fi-main-sidebar kantin-filament-sidebar"
    >
        <div class="kantin-filament-sidebar-inner">
            <a class="kantin-filament-brand" href="{{ route('filament.admin.pages.dashboard') }}">
                <span class="kantin-filament-brand-mark"><i class="fa-solid fa-utensils"></i></span>
                <span class="kantin-filament-brand-copy">
                    <strong>Kantin<span>.ONE</span></strong>
                    <small>{{ __('Ekosistem Kantin') }}</small>
                </span>
            </a>

            <nav class="kantin-filament-navigation" aria-label="{{ __('Menu utama') }}">
                @foreach ($navigation as $group)
                    <section class="kantin-filament-nav-group">
                        @if ($group->getLabel())
                            <h2 class="sidebar-section-label">{{ __($group->getLabel()) }}</h2>
                        @endif

                        <div class="kantin-filament-nav-items">
                            @foreach ($group->getItems() as $item)
                                @include('filament.livewire.sidebar-item', [
                                    'item' => $item,
                                    'depth' => 0,
                                    'path' => $loop->index,
                                ])
                            @endforeach
                        </div>
                    </section>
                @endforeach
            </nav>

            <div class="sidebar-footer">
                <span class="status-dot"></span><span>{{ __('Sistem beroperasi') }}</span>
            </div>
        </div>
    </aside>

    <x-filament-actions::modals />
</div>
