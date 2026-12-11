@push('scripts')
    @vite('resources/js/app.js')
@endpush

<x-filament-panels::layout>
    @if (session('success'))
        <meta name="flash-success" content="{{ session('success') }}">
    @endif
    @if (session('error'))
        <meta name="flash-error" content="{{ session('error') }}">
    @endif

    <div class="fi-page kantin-legacy-page">
        <div class="fi-page-header-main-ctn">
            <header class="fi-header {{ View::hasSection('page-description') ? 'fi-header-has-subheading' : '' }}">
                <div>
                    @if (View::hasSection('page-title'))
                        <h1 class="fi-header-heading">@yield('page-title')</h1>
                    @endif

                    @if (View::hasSection('page-description'))
                        <p class="fi-header-subheading">@yield('page-description')</p>
                    @endif
                </div>

                @hasSection('page-actions')
                    <div class="fi-header-actions-ctn">
                        @yield('page-actions')
                    </div>
                @endif
            </header>

            <div class="fi-page-main">
                <div class="fi-page-content">
                    @yield('button-list')
                    @yield('dashboard-content')
                </div>
            </div>
        </div>
    </div>
</x-filament-panels::layout>
