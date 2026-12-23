@extends('layouts.tenantdashboard')
@section('title', __('Ketersediaan Produk'))
@section('page-title', __('Ketersediaan Produk'))
@section('page-description', __('Kelola status ketersediaan produk di outlet Anda'))
@section('tenant-dashboard-content')
    @section('buttonlist_products')
        <a href="{{ route('dashboard.tenant') }}" class="btn btn-sm btn-secondary bg-gradient">
            <i class="fa-solid fa-arrow-left-long me-1"></i>
            <span>{{ __('Kembali ke Pesanan') }}</span>
        </a>
    @endsection

    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show rounded-3 shadow-sm" role="alert">
            <i class="fa-solid fa-circle-check me-1"></i>
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <div class="container p-0 mb-3">
        <div class="row row-cols-1 row-cols-md-3 g-3">
            <div class="col">
                <div class="card border-0 shadow">
                    <div class="card-header bg-primary-subtle border-0"></div>
                    <div class="card-body d-flex flex-row align-items-start">
                        <span class="bg-primary-subtle px-2 py-1 fs-4 rounded-3 me-3 border-0">
                            <i class="fa-solid fa-boxes-stacked text-secondary fs-5"></i>
                        </span>
                        <div>
                            <span class="small m-0">{{ __('Total Produk') }}</span>
                            <h3 class="m-0">{{ $totalProducts }}</h3>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col">
                <div class="card border-0 shadow">
                    <div class="card-header bg-success-subtle border-0"></div>
                    <div class="card-body d-flex flex-row align-items-start">
                        <span class="bg-success-subtle px-2 py-1 fs-4 rounded-3 me-3 border-0">
                            <i class="fa-solid fa-circle-check text-secondary fs-5"></i>
                        </span>
                        <div>
                            <span class="small m-0">{{ __('Produk Tersedia') }}</span>
                            <h3 class="m-0">{{ $availableProducts }}</h3>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col">
                <div class="card border-0 shadow">
                    <div class="card-header bg-danger-subtle border-0"></div>
                    <div class="card-body d-flex flex-row align-items-start">
                        <span class="bg-danger-subtle px-2 py-1 fs-4 rounded-3 me-3 border-0">
                            <i class="fa-solid fa-circle-xmark text-secondary fs-5"></i>
                        </span>
                        <div>
                            <span class="small m-0">{{ __('Produk Tidak Tersedia') }}</span>
                            <h3 class="m-0">{{ $unavailableProducts }}</h3>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="container p-3 bg-white border-0 rounded-4 shadow">
        <div class="row justify-content-between align-items-center p-3 mb-2 g-3">
            <div class="col-md-5 d-flex align-items-start">
                <span class="text-bg-primary bg-gradient p-2 fs-4 rounded-3">
                    <i class="fa-solid fa-bowl-rice"></i>
                </span>
                <div class="ms-3">
                    <h5 class="m-0" style="font-weight: 800;">{{ __('Daftar Produk') }}</h5>
                    <span class="text-muted small" style="font-size: 12px;">
                        {{ __('Aktifkan atau nonaktifkan produk sesuai ketersediaannya') }}
                    </span>
                </div>
            </div>
            <div class="col-md-7">
                <form method="GET" action="{{ route('tenant.products') }}" class="row g-2 justify-content-end align-items-center">
                    <div class="col-sm-4">
                        <div class="input-group input-group-sm">
                            <span class="input-group-text"><i class="fa-solid fa-magnifying-glass"></i></span>
                            <input
                                type="search"
                                name="search"
                                value="{{ $search }}"
                                class="form-control"
                                placeholder="{{ __('Cari produk...') }}"
                            >
                        </div>
                    </div>

                    @if ($outlets->count() > 1)
                        <div class="col-sm-3">
                            <select name="outlet_id" class="form-select form-select-sm" onchange="this.form.submit()">
                                <option value="">{{ __('Semua Outlet') }}</option>
                                @foreach ($outlets as $outlet)
                                    <option value="{{ $outlet->id }}" @selected($selectedOutletId === $outlet->id)>
                                        {{ $outlet->name }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    @endif

                    <div class="col-sm-2">
                        <select name="category_id" class="form-select form-select-sm" onchange="this.form.submit()">
                            <option value="">{{ __('Semua Kategori') }}</option>
                            @foreach ($categories as $category)
                                <option value="{{ $category->id }}" @selected($categoryId === $category->id)>
                                    {{ $category->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-sm-2">
                        <select name="showcase_id" class="form-select form-select-sm" onchange="this.form.submit()">
                            <option value="">{{ __('Semua Etalase') }}</option>
                            @foreach ($showcases as $showcase)
                                <option value="{{ $showcase->id }}" @selected($showcaseId === $showcase->id)>
                                    {{ $showcase->name }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <div class="col-sm-2">
                        <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
                            <option value="all" @selected($status === 'all')>{{ __('Semua Status') }}</option>
                            <option value="available" @selected($status === 'available')>{{ __('Tersedia') }}</option>
                            <option value="unavailable" @selected($status === 'unavailable')>{{ __('Tidak Tersedia') }}</option>
                        </select>
                    </div>

                    <div class="col-auto">
                        <button type="submit" class="btn btn-sm btn-primary">{{ __('Filter') }}</button>
                        @if ($search !== '' || $status !== 'all' || $categoryId !== '' || $showcaseId !== '' || $selectedOutletId !== '')
                            <a href="{{ route('tenant.products') }}" class="btn btn-sm btn-outline-secondary">{{ __('Reset') }}</a>
                        @endif
                    </div>
                </form>
            </div>
        </div>

        <hr>

        @if ($products->count() > 0)
            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle">
                    <thead>
                        <tr>
                            <th scope="col">{{ __('Produk') }}</th>
                            @if ($outlets->count() > 1)
                                <th scope="col">{{ __('Outlet') }}</th>
                            @endif
                            <th scope="col">{{ __('Kategori') }}</th>
                            <th scope="col">{{ __('Etalase') }}</th>
                            <th scope="col">{{ __('Harga') }}</th>
                            <th scope="col">{{ __('Status Ketersediaan') }}</th>
                            <th scope="col" class="text-end">{{ __('Aksi') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($products as $product)
                            <tr>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        @if ($product->image)
                                            <img
                                                src="{{ asset('storage/' . $product->image) }}"
                                                alt="{{ $product->name }}"
                                                class="rounded-2 object-fit-cover"
                                                style="width: 40px; height: 40px;"
                                            >
                                        @else
                                            <div class="bg-light rounded-2 d-flex align-items-center justify-content-center text-muted" style="width: 40px; height: 40px;">
                                                <i class="fa-solid fa-utensils"></i>
                                            </div>
                                        @endif
                                        <div>
                                            <div class="fw-semibold">{{ $product->name }}</div>
                                            <small class="text-muted">{{ $product->code }}</small>
                                        </div>
                                    </div>
                                </td>
                                @if ($outlets->count() > 1)
                                    <td>{{ $product->outlet?->name ?? '—' }}</td>
                                @endif
                                <td>
                                    <span class="badge bg-light text-dark border">
                                        {{ $product->category?->name ?? '—' }}
                                    </span>
                                </td>
                                <td>
                                    <span class="badge bg-light text-dark border">
                                        {{ $product->showcase?->name ?? '—' }}
                                    </span>
                                </td>
                                <td class="fw-semibold">Rp {{ number_format((float) $product->price, 0, ',', '.') }}</td>
                                <td>
                                    @if ($product->is_active)
                                        <span class="badge bg-success-subtle text-success">{{ __('Tersedia') }}</span>
                                    @else
                                        <span class="badge bg-danger-subtle text-danger">{{ __('Tidak Tersedia') }}</span>
                                    @endif
                                </td>
                                <td class="text-end">
                                    <form method="POST" action="{{ route('tenant.products.toggle', $product) }}" class="d-inline">
                                        @csrf
                                        <button
                                            type="submit"
                                            class="btn btn-sm {{ $product->is_active ? 'btn-outline-danger' : 'btn-outline-success' }}"
                                        >
                                            <i class="fa-solid {{ $product->is_active ? 'fa-ban' : 'fa-check' }} me-1"></i>
                                            {{ $product->is_active ? __('Nonaktifkan') : __('Aktifkan') }}
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <div class="mt-3">
                {{ $products->links('pagination::bootstrap-5') }}
            </div>
        @else
            <div class="container d-flex flex-column justify-content-center align-items-center bg-secondary-subtle rounded-2 py-4">
                <div class="display-6 text-secondary mb-2">
                    <i class="fa-solid fa-cubes-stacked"></i>
                </div>
                <h6 class="m-0">{{ __('Belum ada produk yang sesuai untuk outlet ini') }}</h6>
            </div>
        @endif
    </div>
@endsection
