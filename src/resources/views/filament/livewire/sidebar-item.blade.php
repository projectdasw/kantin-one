@php
    $children = collect($item->getChildItems());
    $hasChildren = $children->isNotEmpty();
    $isActive = $item->isActive() || $item->hasActiveChildItems();
    $itemId = 'kantin-nav-' . \Illuminate\Support\Str::slug($item->getKey()) . '-' . $path;
    $itemIcon = $item->getActiveIcon() && $item->isActive() ? $item->getActiveIcon() : $item->getIcon();
@endphp

@if ($hasChildren)
    <div x-data="{ open: @js($isActive) }" class="kantin-filament-nav-node">
        <button
            type="button"
            class="kantin-filament-nav-link kantin-filament-nav-toggle {{ $isActive ? 'is-active' : '' }} {{ $depth > 0 ? 'is-nested' : '' }}"
            x-bind:aria-expanded="open.toString()"
            aria-controls="{{ $itemId }}"
            x-on:click="open = ! open"
            aria-label="{{ $item->getLabel() }}"
            data-tooltip="{{ $item->getLabel() }}"
        >
            @if ($itemIcon)
                <x-filament::icon :icon="$itemIcon" class="kantin-filament-nav-icon" />
            @endif
            <span class="kantin-filament-nav-label">{{ $item->getLabel() }}</span>
            @if ($badge = $item->getBadge())
                <span class="kantin-filament-nav-badge">{{ $badge }}</span>
            @endif
            <i class="fa-solid fa-chevron-down kantin-filament-nav-arrow"></i>
        </button>

        <div id="{{ $itemId }}" x-show="open" class="kantin-filament-nav-children">
            @foreach ($children as $child)
                @include('filament.livewire.sidebar-item', [
                    'item' => $child,
                    'depth' => $depth + 1,
                    'path' => $path . '-' . $loop->index,
                ])
            @endforeach
        </div>
    </div>
@else
    <a
        href="{{ $item->getUrl() ?? '#' }}"
        @if ($item->isActive()) aria-current="page" @endif
        @if ($item->shouldOpenUrlInNewTab()) target="_blank" rel="noopener noreferrer" @endif
        class="kantin-filament-nav-link {{ $item->isActive() ? 'is-active' : '' }} {{ $depth > 0 ? 'is-nested' : '' }}"
        aria-label="{{ $item->getLabel() }}"
        data-tooltip="{{ $item->getLabel() }}"
    >
        @if ($itemIcon)
            <x-filament::icon :icon="$itemIcon" class="kantin-filament-nav-icon" />
        @endif
        <span class="kantin-filament-nav-label">{{ $item->getLabel() }}</span>
        @if ($badge = $item->getBadge())
            <span class="kantin-filament-nav-badge">{{ $badge }}</span>
        @endif
    </a>
@endif
