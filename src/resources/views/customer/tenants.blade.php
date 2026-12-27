@extends('layouts.customerorders')

@section('title', __('Pilih Outlet'))

@section('customer-content')
    @php
        $featuredOutlets = $tenants->filter(fn ($t) => $t->products_count > 0)->take(6);
    @endphp

    <form action="{{ route('customer.tenants.store') }}" method="POST" id="tenantsSelectForm">
        @csrf

        {{-- Heading --}}
        <div class="mb-2">
            <h4 class="fw-bold mb-0 text-dark" style="letter-spacing: -0.02em;">
                {{ __('Mau makan apa hari ini?') }}
            </h4>
            <p class="text-muted small mb-0">
                {{ __('Pilih outlet favoritmu dan pesan langsung tanpa antri.') }}
            </p>
        </div>

        {{-- Pill Search Bar --}}
        <div class="cust-search-wrap my-3">
            <i class="fa-solid fa-magnifying-glass cust-search-icon"></i>
            <input
                type="search"
                id="tenantSearchInput"
                class="form-control cust-search-input"
                placeholder="{{ __('Lagi pengin makan apa? Cari outlet...') }}"
                aria-label="{{ __('Cari nama outlet') }}"
                autocomplete="off"
            >
            <button
                type="button"
                id="tenantSearchClear"
                class="cust-search-clear d-none"
                aria-label="{{ __('Hapus pencarian') }}"
            >
                <i class="fa-solid fa-xmark"></i>
            </button>
        </div>

        {{-- Compact Promo / Info Banner --}}
        <div class="cust-promo-banner mb-3 d-flex align-items-center justify-content-between gap-3" id="outletBanner">
            <div class="position-relative" style="z-index: 1;">
                <div class="fw-bold mb-1" style="font-size: 0.98rem;">
                    {{ __('Pesan praktis dari Kantin.ONE') }}
                </div>
                <div class="small" style="opacity: 0.88;">
                    {{ __(':count outlet buka sekarang · Pilih & langsung checkout', ['count' => $tenants->count()]) }}
                </div>
            </div>
            <div class="cust-promo-icon position-relative" style="z-index: 1;">
                <i class="fa-solid fa-bowl-food"></i>
            </div>
        </div>

        {{-- Scrollable Filter Chips --}}
        <div class="cust-chips-scroll mb-4">
            <button type="button" class="cust-chip tenant-filter-btn active" data-tenant-filter="all">
                {{ __('Semua') }} ({{ $tenants->count() }})
            </button>
            <button type="button" class="cust-chip tenant-filter-btn" data-tenant-filter="has-menu">
                <i class="fa-solid fa-utensils me-1"></i>{{ __('Ada Menu') }}
            </button>
            <button type="button" class="cust-chip tenant-filter-btn" data-tenant-filter="open">
                <i class="fa-solid fa-circle text-success me-1" style="font-size: 7px;"></i>{{ __('Buka Sekarang') }}
            </button>
        </div>

        @if ($errors->has('tenant_ids'))
            <div class="alert alert-danger rounded-4 border-0 shadow-sm mb-3">
                <i class="fa-solid fa-circle-exclamation me-1"></i>
                {{ $errors->first('tenant_ids') }}
            </div>
        @endif

        {{-- Horizontal Carousel: Outlet Pilihan --}}
        @if ($featuredOutlets->isNotEmpty())
            <section class="mb-4" id="featuredSection">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <h5 class="cust-section-title">{{ __('Outlet Pilihan') }}</h5>
                    <span class="text-muted small">{{ __('Geser untuk lihat lainnya') }}</span>
                </div>

                <div class="cust-carousel">
                    @foreach ($featuredOutlets as $tenant)
                        <button
                            type="submit"
                            name="tenant_ids[]"
                            value="{{ $tenant->id }}"
                            class="cust-featured-card"
                        >
                            <div class="cust-featured-media">
                                <img
                                    src="{{ $tenant->logo ?? null ? asset('storage/' . $tenant->logo) : asset('img-dummy/supermarket.png') }}"
                                    alt="{{ $tenant->name }}"
                                    loading="lazy"
                                >
                                <span class="position-absolute top-0 start-0 m-2 cust-status-pill">
                                    <span class="cust-status-dot"></span>
                                    {{ __('Buka') }}
                                </span>
                            </div>

                            <div class="p-2 px-3 pb-3">
                                <div class="fw-bold text-dark text-truncate mb-1" style="font-size: 0.9rem;">
                                    {{ $tenant->name }}
                                </div>
                                <div class="text-muted text-truncate" style="font-size: 0.74rem;">
                                    <i class="fa-solid fa-bowl-food text-primary me-1"></i>{{ __(':count menu', ['count' => $tenant->products_count]) }}
                                </div>
                            </div>
                        </button>
                    @endforeach
                </div>
            </section>
        @endif

        {{-- Vertical List: Semua Outlet (GrabFood / GoFood Merchant Row) --}}
        <section>
            <div class="d-flex justify-content-between align-items-center mb-2">
                <h5 class="cust-section-title">{{ __('Semua Outlet') }}</h5>
                <span class="text-muted small" id="visibleOutletCount">{{ __(':count outlet', ['count' => $tenants->count()]) }}</span>
            </div>

            <div class="row row-cols-1 row-cols-lg-2 g-2 g-md-3" id="tenantsGrid">
                @forelse ($tenants as $tenant)
                    <div
                        class="col tenant-grid-item"
                        data-name="{{ mb_strtolower($tenant->name . ' ' . ($tenant->description ?? '') . ' ' . ($tenant->location ?? '')) }}"
                        data-menu-count="{{ (int) $tenant->products_count }}"
                    >
                        <button
                            type="submit"
                            name="tenant_ids[]"
                            value="{{ $tenant->id }}"
                            class="cust-merchant-row h-100"
                        >
                            <div class="cust-merchant-thumb">
                                <img
                                    src="{{ $tenant->logo ?? null ? asset('storage/' . $tenant->logo) : asset('img-dummy/supermarket.png') }}"
                                    alt="{{ $tenant->name }}"
                                    loading="lazy"
                                >
                                <span class="position-absolute bottom-0 start-0 m-1 cust-status-pill">
                                    <span class="cust-status-dot"></span>
                                    {{ __('Buka') }}
                                </span>
                            </div>

                            <div class="d-flex flex-column justify-content-between flex-grow-1 min-w-0 py-1">
                                <div>
                                    <div class="fw-bold text-dark text-truncate mb-1" style="font-size: 0.98rem;">
                                        {{ $tenant->name }}
                                    </div>

                                    <div class="d-flex flex-wrap align-items-center gap-2 text-muted mb-1" style="font-size: 0.76rem;">
                                        <span class="fw-semibold {{ $tenant->products_count > 0 ? 'text-success' : 'text-muted' }}">
                                            <i class="fa-solid fa-bowl-food me-1"></i>{{ __(':count menu tersedia', ['count' => $tenant->products_count]) }}
                                        </span>
                                        @if ($tenant->location)
                                            <span>•</span>
                                            <span class="text-truncate">
                                                <i class="fa-solid fa-location-dot text-primary me-1"></i>{{ $tenant->location }}
                                            </span>
                                        @endif
                                    </div>

                                    <p class="text-muted mb-0" style="font-size: 0.78rem; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; line-height: 1.4;">
                                        {{ $tenant->description ?: __('Berbagai pilihan menu segar siap dipesan dari outlet ini.') }}
                                    </p>
                                </div>

                                <div class="d-flex justify-content-between align-items-center mt-2">
                                    <span class="badge bg-primary-subtle text-primary rounded-pill px-2 py-1" style="font-size: 0.7rem;">
                                        {{ __('Siap dipesan') }}
                                    </span>
                                    <i class="fa-solid fa-chevron-right text-muted" style="font-size: 0.75rem;"></i>
                                </div>
                            </div>
                        </button>
                    </div>
                @empty
                    <div class="col-12">
                        <div class="cust-empty">
                            <div class="cust-empty-icon">
                                <i class="fa-solid fa-store-slash"></i>
                            </div>
                            <h6 class="fw-bold text-dark mb-1">{{ __('Belum ada outlet tersedia') }}</h6>
                            <p class="text-muted small mb-0">{{ __('Silakan coba lagi beberapa saat lagi.') }}</p>
                        </div>
                    </div>
                @endforelse
            </div>

            <div class="cust-empty d-none mt-3" id="tenantsNoMatch">
                <div class="cust-empty-icon">
                    <i class="fa-solid fa-magnifying-glass"></i>
                </div>
                <h6 class="fw-bold text-dark mb-1">{{ __('Outlet tidak ditemukan') }}</h6>
                <p class="text-muted small mb-3">{{ __('Coba kata kunci pencarian atau filter lain.') }}</p>
                <button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-3 fw-semibold" id="tenantsResetFilter">
                    <i class="fa-solid fa-rotate-left me-1"></i>{{ __('Reset Pencarian') }}
                </button>
            </div>
        </section>
    </form>

    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const searchInput = document.getElementById('tenantSearchInput');
            const searchClear = document.getElementById('tenantSearchClear');
            const resetButton = document.getElementById('tenantsResetFilter');
            const filterButtons = document.querySelectorAll('.tenant-filter-btn');
            const items = document.querySelectorAll('.tenant-grid-item');
            const noMatch = document.getElementById('tenantsNoMatch');
            const featuredSection = document.getElementById('featuredSection');
            const outletBanner = document.getElementById('outletBanner');
            const visibleOutletCount = document.getElementById('visibleOutletCount');

            let activeFilter = 'all';

            const setActiveFilter = (filter) => {
                activeFilter = filter;
                filterButtons.forEach(btn => {
                    btn.classList.toggle('active', (btn.dataset.tenantFilter || 'all') === filter);
                });
            };

            const applyFilter = () => {
                const keyword = (searchInput?.value || '').trim().toLowerCase();
                let visibleCount = 0;

                searchClear?.classList.toggle('d-none', keyword === '');

                // Sembunyikan banner & carousel saat user aktif mencari agar hasil langsung terlihat
                const isFiltering = keyword !== '' || activeFilter !== 'all';
                featuredSection?.classList.toggle('d-none', isFiltering);
                outletBanner?.classList.toggle('d-none', keyword !== '');

                items.forEach(item => {
                    const name = item.dataset.name || '';
                    const menuCount = Number(item.dataset.menuCount || 0);
                    const matchesSearch = keyword === '' || name.includes(keyword);
                    const matchesFilter = activeFilter === 'all'
                        || activeFilter === 'open'
                        || (activeFilter === 'has-menu' && menuCount > 0);
                    const visible = matchesSearch && matchesFilter;

                    item.classList.toggle('d-none', !visible);
                    if (visible) visibleCount++;
                });

                if (visibleOutletCount) {
                    visibleOutletCount.textContent = `${visibleCount} outlet`;
                }

                if (noMatch) {
                    noMatch.classList.toggle('d-none', visibleCount > 0 || items.length === 0);
                }
            };

            searchInput?.addEventListener('input', applyFilter);

            searchClear?.addEventListener('click', () => {
                if (searchInput) {
                    searchInput.value = '';
                    searchInput.focus();
                }
                applyFilter();
            });

            resetButton?.addEventListener('click', () => {
                if (searchInput) {
                    searchInput.value = '';
                }
                setActiveFilter('all');
                applyFilter();
            });

            filterButtons.forEach(btn => {
                btn.addEventListener('click', () => {
                    setActiveFilter(btn.dataset.tenantFilter || 'all');
                    applyFilter();
                });
            });
        });
    </script>
@endsection
