<?php

namespace App\Providers\Filament;

use App\Filament\Auth\Login as FilamentLogin;
use App\Filament\Auth\RequestPasswordReset;
use App\Filament\Auth\ResetPassword;
use App\Filament\Livewire\Sidebar;
use App\Filament\Pages\Dashboard;
use App\Filament\Resources\ActivityLogs\ActivityLogResource;
use App\Filament\Resources\Buildings\BuildingResource;
use App\Filament\Resources\CanteenRelocations\CanteenRelocationResource;
use App\Filament\Resources\Canteens\CanteenResource;
use App\Filament\Resources\Categories\CategoryResource;
use App\Filament\Resources\Outlets\OutletResource;
use App\Filament\Resources\Products\ProductResource;
use App\Filament\Resources\Showcases\ShowcaseResource;
use App\Filament\Resources\Tables\TableResource;
use App\Filament\Resources\Tenants\TenantResource;
use App\Filament\Resources\Users\UserResource;
use App\Http\Middleware\SetLocale;
use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationGroup;
use Filament\Navigation\NavigationItem;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\Support\Facades\Vite;
use Illuminate\Support\HtmlString;
use Illuminate\View\Middleware\ShareErrorsFromSession;

class AdminPanelProvider extends PanelProvider
{
    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login(FilamentLogin::class)
            ->passwordReset(RequestPasswordReset::class, ResetPassword::class)
            ->brandName('Kantin.ONE')
            ->darkMode()
            ->themeSwitcher()
            ->topbar(false)
            ->renderHook('panels::styles.before', fn (): HtmlString => request()->routeIs('filament.admin.*')
                ? new HtmlString('')
                : new HtmlString('<link rel="stylesheet" href="'.Vite::asset('resources/css/app.css').'">'))
            ->renderHook('panels::head.end', fn (): HtmlString => new HtmlString(
                '<link rel="stylesheet" href="'.Vite::asset('resources/css/filament-dashboard.css').'">'
            ))
            ->renderHook('panels::body.end', fn (): HtmlString => request()->routeIs(
                'filament.admin.resources.users.index',
                'filament.admin.resources.buildings.index',
                'filament.admin.resources.buildings.restore-floors',
                'filament.admin.resources.canteens.index',
                'filament.admin.resources.canteens.outlet-placement',
                'filament.admin.resources.canteen-relocations.index',
                'filament.admin.resources.tables.index',
                'filament.admin.resources.tenants.index',
                'filament.admin.resources.tenants.view',
                'filament.admin.resources.outlets.index',
                'filament.admin.resources.products.index',
                'filament.admin.resources.categories.index',
                'filament.admin.resources.showcases.index',
            )
                ? new HtmlString(<<<'HTML'
                    <script>
                        (() => {
                            const moveUserFilters = () => {
                                document.querySelectorAll('.fi-ta-filters-above-content-ctn').forEach((filterContainer) => {
                                    const table = filterContainer.closest('.fi-ta');
                                    const toolbar = table?.querySelector('.fi-ta-header-toolbar');

                                    if (toolbar && filterContainer.parentElement !== toolbar) {
                                        toolbar.prepend(filterContainer);
                                    }
                                });

                                document.querySelectorAll('.fi-ta-header-toolbar .fi-ta-actions.fi-align-start.fi-wrapped').forEach((actions) => {
                                    if (actions.childElementCount === 0) {
                                        actions.remove();
                                    }
                                });
                            };

                            moveUserFilters();
                            new MutationObserver(moveUserFilters).observe(document.documentElement, {
                                childList: true,
                                subtree: true,
                            });
                        })();
                    </script>
                    HTML)
                : new HtmlString(''))
            ->renderHook('panels::body.end', fn (): HtmlString => request()->routeIs('filament.admin.*')
                ? new HtmlString(<<<'HTML'
                    <script>
                        (() => {
                            const prepareUserCreateForm = () => {
                                document.querySelectorAll('form').forEach((form) => {
                                    const isFilamentSubmitForm = Array.from(form.attributes)
                                        .some((attribute) => attribute.name === 'wire:submit');

                                    if (!isFilamentSubmitForm) {
                                        return;
                                    }

                                    form.dataset.bootstrapValidation = 'true';

                                    if (!form.hasAttribute('novalidate')) {
                                        form.setAttribute('novalidate', 'novalidate');
                                    }
                                });
                            };

                            prepareUserCreateForm();
                            new MutationObserver(prepareUserCreateForm).observe(document.documentElement, {
                                childList: true,
                                subtree: true,
                                attributes: true,
                                attributeFilter: ['wire:submit', 'novalidate'],
                            });

                            document.addEventListener('submit', (event) => {
                                const form = event.target.closest('form[data-bootstrap-validation="true"]');

                                if (!form) {
                                    return;
                                }

                                form.classList.add('was-validated');

                                form.querySelectorAll('input, select, textarea').forEach((input) => {
                                    if (input.type === 'hidden' || input.disabled) {
                                        return;
                                    }

                                    input.classList.toggle('is-invalid', !input.checkValidity());
                                });
                            }, true);

                            ['input', 'change'].forEach((eventName) => {
                                document.addEventListener(eventName, (event) => {
                                    const input = event.target;
                                    const form = input.form;

                                    if (!form?.classList.contains('was-validated') || input.type === 'hidden') {
                                        return;
                                    }

                                    input.classList.toggle('is-invalid', !input.checkValidity());
                                }, true);
                            });
                        })();
                    </script>
                    HTML)
                : new HtmlString(''))
            ->renderHook('panels::body.end', fn (): HtmlString => request()->routeIs('filament.admin.resources.users.create', 'filament.admin.resources.users.reset-password', 'filament.admin.auth.*')
                ? new HtmlString(<<<'HTML'
                    <script>
                        (() => {
                            const attachPasswordStrength = () => {
                                const input = document.querySelector('input[id$=".password"], input[id="password"], input[name="data[password]"]');
                                const inputWrapper = input?.closest('.fi-input-wrp');

                                if (!input || !inputWrapper || inputWrapper.nextElementSibling?.classList.contains('users-password-strength')) {
                                    return;
                                }

                                const indicator = document.createElement('div');
                                indicator.className = 'users-password-strength';
                                indicator.setAttribute('aria-live', 'polite');
                                indicator.innerHTML = '<div class="users-password-strength__bars" aria-hidden="true"><span></span><span></span><span></span><span></span><span></span></div><span class="users-password-strength__label">Masukkan password untuk melihat kekuatannya</span>';
                                inputWrapper.insertAdjacentElement('afterend', indicator);

                                const bars = [...indicator.querySelectorAll('.users-password-strength__bars span')];
                                const label = indicator.querySelector('.users-password-strength__label');

                                input.addEventListener('input', () => {
                                    const value = input.value;
                                    const score = [
                                        value.length >= 8,
                                        /\p{Ll}/u.test(value),
                                        /\p{Lu}/u.test(value),
                                        /\p{N}/u.test(value),
                                        /[\p{P}\p{S}]/u.test(value),
                                    ].filter(Boolean).length;

                                    const strength = !value ? 0 : score <= 2 ? 1 : score <= 4 ? 2 : 3;
                                    const labels = ['', 'Lemah', 'Sedang', 'Kuat'];
                                    const levels = ['', 'weak', 'medium', 'strong'];

                                    indicator.dataset.strength = levels[strength];
                                    bars.forEach((bar, index) => {
                                        bar.classList.toggle('is-active', index < score);
                                    });
                                    label.textContent = value
                                        ? `Kekuatan password: ${labels[strength]} (${score}/5 syarat)`
                                        : 'Masukkan password untuk melihat kekuatannya';
                                });
                            };

                            attachPasswordStrength();
                            new MutationObserver(attachPasswordStrength).observe(document.documentElement, {
                                childList: true,
                                subtree: true,
                            });
                        })();
                    </script>
                    HTML)
                : new HtmlString(''))
            ->sidebarCollapsibleOnDesktop()
            ->sidebarWidth('272px')
            ->collapsedSidebarWidth('82px')
            ->sidebarLivewireComponent(Sidebar::class)
            ->renderHook('panels::content.start', fn () => view('filament.livewire.topbar-wrapper'))
            ->maxContentWidth('full')
            ->colors([
                'primary' => Color::Violet,
            ])
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->navigationGroups([
                NavigationGroup::make('Manajemen Pengguna')->icon('heroicon-o-users'),
                NavigationGroup::make('Manajemen Kantin Utama')->icon('heroicon-o-building-office-2'),
                NavigationGroup::make('Manajemen Tenant')->icon('heroicon-o-building-storefront'),
                NavigationGroup::make('Manajemen Outlet')->icon('heroicon-o-map-pin'),
                NavigationGroup::make('Manajemen Produk')->icon('heroicon-o-cube'),
                NavigationGroup::make('Histori Sistem')->icon('heroicon-o-clock'),
            ])
            ->navigationItems($this->navigationItems())
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->middleware([
                DisableBladeIconComponents::class,
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                SetLocale::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                AuthenticateSession::class,
                SubstituteBindings::class,
                DispatchServingFilamentEvent::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ]);
    }

    /**
     * @return array<NavigationItem>
     */
    private function navigationItems(): array
    {
        $administratorOnly = fn (): bool => auth()->user()?->isAdministrator() ?? false;

        $link = function (string $label, string $routeName, string $icon, string $group, array $activeRoutes = []) use ($administratorOnly): NavigationItem {
            $resourceClass = match (true) {
                $routeName === 'canteens.relocation-history' => CanteenRelocationResource::class,
                str_starts_with($routeName, 'activity-logs.') => ActivityLogResource::class,
                str_starts_with($routeName, 'buildings.') => BuildingResource::class,
                str_starts_with($routeName, 'canteens.') => CanteenResource::class,
                str_starts_with($routeName, 'tables.') => TableResource::class,
                str_starts_with($routeName, 'tenants.') => TenantResource::class,
                str_starts_with($routeName, 'outlets.') => OutletResource::class,
                str_starts_with($routeName, 'products.') => ProductResource::class,
                str_starts_with($routeName, 'categories.') => CategoryResource::class,
                str_starts_with($routeName, 'showcases.') => ShowcaseResource::class,
                default => null,
            };
            $resourceSlug = $resourceClass ? $resourceClass::getSlug() : null;
            $page = str_ends_with($routeName, '.create') ? 'create' : 'index';
            $menuKey = match (true) {
                $routeName === 'canteens.relocation-history' => 'history',
                $routeName === 'canteens.relocation.index' => 'relocation',
                str_ends_with($routeName, '.create') => 'create',
                str_ends_with($routeName, '.inactive') => 'inactive',
                str_ends_with($routeName, '.trash'), str_ends_with($routeName, '.restore') => 'deleted',
                default => 'master',
            };
            $parameters = ['menu' => $menuKey];

            if ($menuKey === 'inactive') {
                $parameters['tableFilters'] = ['is_active' => ['value' => false]];
            }

            return NavigationItem::make($label)
                ->label(fn (): string => __($label))
                ->icon($icon)
                ->group($group)
                ->url(fn (): string => $resourceClass::getUrl($page, $parameters, panel: 'admin'))
                ->activeWhen(fn (): bool => (request()->routeIs("filament.admin.resources.{$resourceSlug}.*") && request()->query('menu') === $menuKey)
                    || request()->routeIs($activeRoutes))
                ->visible($administratorOnly);
        };

        $userLink = function (string $label, string $page, string $menuKey, string $icon) use ($administratorOnly): NavigationItem {
            return NavigationItem::make($label)
                ->label(fn (): string => __($label))
                ->icon($icon)
                ->group('Manajemen Pengguna')
                ->url(fn (): string => UserResource::getUrl($page, ['menu' => $menuKey], panel: 'admin'))
                ->activeWhen(fn (): bool => request()->routeIs("filament.admin.resources.users.{$page}")
                    && request()->query('menu') === $menuKey)
                ->visible($administratorOnly);
        };

        $parent = function (string $label, string $icon, string $group, array $children) use ($administratorOnly): NavigationItem {
            return NavigationItem::make($label)
                ->label(fn (): string => __($label))
                ->icon($icon)
                ->group($group)
                ->childItems($children)
                ->visible($administratorOnly);
        };

        $buildingItems = [
            $link('Master Gedung/Lahan', 'buildings.index', 'heroicon-o-list-bullet', 'Manajemen Kantin Utama', ['buildings.index', 'buildings.show', 'buildings.edit']),
            $link('Tambah Gedung/Lahan', 'buildings.create', 'heroicon-o-plus', 'Manajemen Kantin Utama', ['buildings.create']),
            $link('Gedung/Lahan Nonaktif', 'buildings.inactive', 'heroicon-o-no-symbol', 'Manajemen Kantin Utama', ['buildings.inactive']),
        ];

        $placeholder = function (string $label, string $icon, string $group) use ($administratorOnly): NavigationItem {
            return NavigationItem::make($label)
                ->label(fn (): string => __($label))
                ->icon($icon)
                ->group($group)
                ->url('#')
                ->visible($administratorOnly);
        };

        return [
            $userLink('Master Akun', 'index', 'master', 'heroicon-o-users'),
            $userLink('Tambah Akun', 'create', 'create', 'heroicon-o-user-plus'),
            $userLink('Akun Kadaluarsa', 'index', 'deleted', 'heroicon-o-archive-box'),
            $userLink('Reset Password', 'reset-password', 'reset-password', 'heroicon-o-key'),

            $parent('Gedung/Lahan', 'heroicon-o-building-office-2', 'Manajemen Kantin Utama', $buildingItems),
            $link('Pemulihan Gedung/Lahan', 'buildings.restore', 'heroicon-o-arrow-uturn-left', 'Manajemen Kantin Utama', ['buildings.restore'])
                ->parentItem('Gedung/Lahan')
                ->visible(fn (): bool => auth()->user()?->isSuperAdmin() ?? false),
            NavigationItem::make('Pemulihan Lantai')
                ->label(fn (): string => __('Pemulihan Lantai'))
                ->icon('heroicon-o-arrow-uturn-left')
                ->group('Manajemen Kantin Utama')
                ->parentItem('Gedung/Lahan')
                ->url(fn (): string => BuildingResource::getUrl('restore-floors', panel: 'admin'))
                ->activeWhen(fn (): bool => request()->routeIs('filament.admin.resources.buildings.restore-floors'))
                ->visible(fn (): bool => auth()->user()?->isSuperAdmin() ?? false),
            $parent('Kantin', 'heroicon-o-building-storefront', 'Manajemen Kantin Utama', [
                $link('Master Kantin', 'canteens.index', 'heroicon-o-list-bullet', 'Manajemen Kantin Utama', ['canteens.index', 'canteens.show', 'canteens.edit']),
                NavigationItem::make('Relokasi Kantin')
                    ->label(fn (): string => __('Relokasi Kantin'))
                    ->icon('heroicon-o-map-pin')
                    ->group('Manajemen Kantin Utama')
                    ->url(fn (): string => CanteenResource::getUrl('relocation', panel: 'admin'))
                    ->activeWhen(fn (): bool => request()->routeIs('filament.admin.resources.canteens.relocation'))
                    ->visible($administratorOnly),
                NavigationItem::make('Penempatan Outlet')
                    ->label(fn (): string => __('Penempatan Outlet'))
                    ->icon('heroicon-o-building-storefront')
                    ->group('Manajemen Kantin Utama')
                    ->url(fn (): string => CanteenResource::getUrl('outlet-placement', panel: 'admin'))
                    ->activeWhen(fn (): bool => request()->routeIs('filament.admin.resources.canteens.outlet-placement'))
                    ->visible($administratorOnly),
                $link('Tambah Kantin', 'canteens.create', 'heroicon-o-plus', 'Manajemen Kantin Utama', ['canteens.create']),
                $link('Kantin Nonaktif', 'canteens.inactive', 'heroicon-o-no-symbol', 'Manajemen Kantin Utama', ['canteens.inactive']),
                $link('Pemulihan Kantin', 'canteens.restore', 'heroicon-o-arrow-uturn-left', 'Manajemen Kantin Utama', ['canteens.restore'])
                    ->visible(fn (): bool => auth()->user()?->isSuperAdmin() ?? false),
            ]),
            $parent('Meja', 'heroicon-o-table-cells', 'Manajemen Kantin Utama', [
                $link('Master Meja', 'tables.index', 'heroicon-o-list-bullet', 'Manajemen Kantin Utama', ['tables.index', 'tables.show', 'tables.edit']),
                NavigationItem::make('Relokasi Meja')
                    ->label(fn (): string => __('Relokasi Meja'))
                    ->icon('heroicon-o-map-pin')
                    ->group('Manajemen Kantin Utama')
                    ->url(fn (): string => TableResource::getUrl('relocation', panel: 'admin'))
                    ->activeWhen(fn (): bool => request()->routeIs('filament.admin.resources.tables.relocation'))
                    ->visible($administratorOnly),
                $link('Tambah Meja', 'tables.create', 'heroicon-o-plus', 'Manajemen Kantin Utama', ['tables.create']),
                $link('Meja Nonaktif', 'tables.inactive', 'heroicon-o-no-symbol', 'Manajemen Kantin Utama', ['tables.inactive']),
                $link('Pemulihan Meja', 'tables.trash', 'heroicon-o-arrow-uturn-left', 'Manajemen Kantin Utama', ['tables.trash']),
            ]),

            $link('Master Tenant', 'tenants.index', 'heroicon-o-list-bullet', 'Manajemen Tenant', ['tenants.index', 'tenants.show', 'tenants.edit']),
            $link('Tambah Tenant', 'tenants.create', 'heroicon-o-plus', 'Manajemen Tenant', ['tenants.create']),
            $link('Tenant Nonaktif', 'tenants.inactive', 'heroicon-o-no-symbol', 'Manajemen Tenant', ['tenants.inactive']),
            $link('Pemulihan Tenant', 'tenants.trash', 'heroicon-o-arrow-uturn-left', 'Manajemen Tenant', ['tenants.trash'])
                ->visible(fn (): bool => auth()->user()?->isSuperAdmin() ?? false),

            $link('Master Outlet', 'outlets.index', 'heroicon-o-list-bullet', 'Manajemen Outlet', ['outlets.index', 'outlets.show', 'outlets.edit']),
            $link('Tambah Outlet', 'outlets.create', 'heroicon-o-plus', 'Manajemen Outlet', ['outlets.create']),
            $link('Outlet Nonaktif', 'outlets.inactive', 'heroicon-o-no-symbol', 'Manajemen Outlet', ['outlets.inactive']),
            $link('Pemulihan Outlet', 'outlets.trash', 'heroicon-o-arrow-uturn-left', 'Manajemen Outlet', ['outlets.trash'])
                ->visible(fn (): bool => auth()->user()?->isSuperAdmin() ?? false),

            $parent('Menu', 'heroicon-o-cube', 'Manajemen Produk', [
                $link('Master Menu', 'products.index', 'heroicon-o-list-bullet', 'Manajemen Produk', ['products.index', 'products.show', 'products.edit']),
                $link('Tambah Menu', 'products.create', 'heroicon-o-plus', 'Manajemen Produk', ['products.create']),
                $link('Menu Nonaktif', 'products.inactive', 'heroicon-o-no-symbol', 'Manajemen Produk', ['products.inactive']),
                $link('Pemulihan Menu', 'products.trash', 'heroicon-o-arrow-uturn-left', 'Manajemen Produk', ['products.trash'])
                    ->visible(fn (): bool => auth()->user()?->isSuperAdmin() ?? false),
            ]),
            $parent('Etalase', 'heroicon-o-squares-2x2', 'Manajemen Produk', [
                $link('Master Etalase', 'showcases.index', 'heroicon-o-list-bullet', 'Manajemen Produk', ['showcases.index', 'showcases.show', 'showcases.edit']),
                $link('Tambah Etalase', 'showcases.create', 'heroicon-o-plus', 'Manajemen Produk', ['showcases.create']),
                $link('Etalase Nonaktif', 'showcases.inactive', 'heroicon-o-no-symbol', 'Manajemen Produk', ['showcases.inactive']),
                $link('Pemulihan Etalase', 'showcases.trash', 'heroicon-o-arrow-uturn-left', 'Manajemen Produk', ['showcases.trash'])
                    ->visible(fn (): bool => auth()->user()?->isSuperAdmin() ?? false),
            ]),
            $parent('Kategori', 'heroicon-o-tag', 'Manajemen Produk', [
                $link('Master Kategori', 'categories.index', 'heroicon-o-list-bullet', 'Manajemen Produk', ['categories.index', 'categories.show', 'categories.edit']),
                $link('Tambah Kategori', 'categories.create', 'heroicon-o-plus', 'Manajemen Produk', ['categories.create']),
                $link('Kategori Nonaktif', 'categories.inactive', 'heroicon-o-no-symbol', 'Manajemen Produk', ['categories.inactive']),
                $link('Pemulihan Kategori', 'categories.trash', 'heroicon-o-arrow-uturn-left', 'Manajemen Produk', ['categories.trash'])
                    ->visible(fn (): bool => auth()->user()?->isSuperAdmin() ?? false),
            ]),

            $link('Histori Akun', 'activity-logs.index', 'heroicon-o-clock', 'Histori Sistem', ['activity-logs.*']),
            $link('Histori Kantin', 'canteens.relocation-history', 'heroicon-o-clock', 'Histori Sistem', ['canteens.relocation-history']),
        ];
    }
}
