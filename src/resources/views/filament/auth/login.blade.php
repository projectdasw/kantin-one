<div class="filament-auth-login-card">
    <div class="filament-auth-login-controls">
        <div
            class="filament-auth-login-lang-switcher"
            aria-label="{{ __('Pilih bahasa') }}"
            role="group"
        >
            <a
                href="{{ route('locale.switch', 'id') }}"
                title="{{ __('Bahasa Indonesia') }}"
                class="{{ app()->getLocale() === 'id' ? 'is-active' : '' }}"
            >ID</a>
            <a
                href="{{ route('locale.switch', 'en') }}"
                title="{{ __('English') }}"
                class="{{ app()->getLocale() === 'en' ? 'is-active' : '' }}"
            >EN</a>
        </div>

        @if (filament()->hasThemeSwitcher())
            <div
                class="filament-auth-login-theme-switcher"
                x-data="{ theme: null }"
                x-init="theme = localStorage.getItem('filament:theme:mode') || @js(filament()->getDefaultThemeMode()->value)"
            >
                <button
                    type="button"
                    aria-label="{{ __('Mode terang') }}"
                    title="{{ __('Mode terang') }}"
                    x-on:click="theme = 'light'; $dispatch('theme-changed', 'light')"
                    x-bind:aria-pressed="theme === 'light'"
                    x-bind:class="{ 'is-active': theme === 'light' }"
                >
                    <i class="fa-solid fa-sun" aria-hidden="true"></i>
                </button>
                <button
                    type="button"
                    aria-label="{{ __('Mode gelap') }}"
                    title="{{ __('Mode gelap') }}"
                    x-on:click="theme = 'dark'; $dispatch('theme-changed', 'dark')"
                    x-bind:aria-pressed="theme === 'dark'"
                    x-bind:class="{ 'is-active': theme === 'dark' }"
                >
                    <i class="fa-solid fa-moon" aria-hidden="true"></i>
                </button>
            </div>
        @endif
    </div>

    <div class="filament-auth-login-brand">
        <i class="fa-solid fa-utensils" aria-hidden="true"></i>
        <span>Kantin<span>.ONE</span></span>
    </div>
    <h1>{{ __('Masuk ke Kantin.ONE') }}</h1>
    {{ $this->content }}
    <footer>&copy; {{ date('Y') }} Kantin.ONE</footer>
</div>
