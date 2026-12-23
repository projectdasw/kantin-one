@extends('layouts.dashboard')

@section('title', __('Histori Akun'))
@section('page-title', __('Histori Akun'))
@section('page-description', __('Riwayat aktivitas pengguna di Kantin.ONE'))

@section('dashboard-content')
    {{-- Summary KPI Row --}}
    <div class="row row-cols-2 row-cols-md-4 g-3 mb-4">
        <div class="col">
            <div class="card border shadow-sm rounded-4 h-100">
                <div class="card-body d-flex align-items-center gap-3 p-3">
                    <span class="rounded-3 bg-dark-subtle text-dark d-inline-flex align-items-center justify-content-center flex-shrink-0" style="width: 42px; height: 42px;">
                        <i class="fa-solid fa-layer-group"></i>
                    </span>
                    <div>
                        <div class="text-muted small">{{ __('Total Aktivitas') }}</div>
                        <div class="fs-4 fw-bold text-dark lh-sm" style="font-variant-numeric: tabular-nums;">{{ $totalActivities }}</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col">
            <div class="card border shadow-sm rounded-4 h-100">
                <div class="card-body d-flex align-items-center gap-3 p-3">
                    <span class="rounded-3 bg-primary-subtle text-primary d-inline-flex align-items-center justify-content-center flex-shrink-0" style="width: 42px; height: 42px;">
                        <i class="fa-solid fa-calendar-day"></i>
                    </span>
                    <div>
                        <div class="text-muted small">{{ __('Hari Ini') }}</div>
                        <div class="fs-4 fw-bold text-primary lh-sm" style="font-variant-numeric: tabular-nums;">{{ $todayActivities }}</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col">
            <div class="card border shadow-sm rounded-4 h-100">
                <div class="card-body d-flex align-items-center gap-3 p-3">
                    <span class="rounded-3 bg-info-subtle text-info-emphasis d-inline-flex align-items-center justify-content-center flex-shrink-0" style="width: 42px; height: 42px;">
                        <i class="fa-solid fa-right-to-bracket"></i>
                    </span>
                    <div>
                        <div class="text-muted small">{{ __('Aktivitas Login') }}</div>
                        <div class="fs-4 fw-bold text-dark lh-sm" style="font-variant-numeric: tabular-nums;">{{ $loginActivities }}</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col">
            <div class="card border shadow-sm rounded-4 h-100">
                <div class="card-body d-flex align-items-center gap-3 p-3">
                    <span class="rounded-3 bg-success-subtle text-success d-inline-flex align-items-center justify-content-center flex-shrink-0" style="width: 42px; height: 42px;">
                        <i class="fa-solid fa-user-check"></i>
                    </span>
                    <div>
                        <div class="text-muted small">{{ __('Aktivitas Pengguna') }}</div>
                        <div class="fs-4 fw-bold text-success lh-sm" style="font-variant-numeric: tabular-nums;">{{ $userActivities }}</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    {{-- Tabel Histori Akun --}}
    <div class="card border shadow-sm rounded-4 overflow-hidden">
        <div class="card-body p-3 p-md-4">
            <div class="table-responsive" id="activityLogsTableContainer">
                {!! $dataTable->table([
                    'class' => 'table table-hover align-middle mb-0',
                ]) !!}
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    {!! $dataTable->scripts() !!}
@endpush
