<?php

namespace App\DataTables;

use App\Models\Tenant;
use Illuminate\Database\Eloquent\Builder as QueryBuilder;
use Yajra\DataTables\EloquentDataTable;
use Yajra\DataTables\Html\Builder as HtmlBuilder;
use Yajra\DataTables\Html\Column;
use Yajra\DataTables\Services\DataTable;

class TenantDataTable extends DataTable
{
    public function dataTable(QueryBuilder $query): EloquentDataTable
    {
        return (new EloquentDataTable($query))
            ->addIndexColumn()
            ->editColumn('name', function (Tenant $tenant) {
                $headName = $tenant->head?->name;

                return '<div class="d-flex flex-column">'
                    .'<span class="fw-semibold">'.e($tenant->name).'</span>'
                    .'<small class="text-muted">'.e($headName ?: 'Belum ada kepala tenant').'</small>'
                    .'</div>';
            })
            ->editColumn('location', fn (Tenant $tenant) => e($tenant->location ?: '-'))
            ->editColumn('phone', fn (Tenant $tenant) => e($tenant->phone ?: '-'))
            ->addColumn('status_label', fn (Tenant $tenant) => $tenant->is_active
                ? '<span class="badge bg-success-subtle text-success">Aktif</span>'
                : '<span class="badge bg-secondary-subtle text-secondary">Nonaktif</span>')
            ->editColumn('deleted_at', fn (Tenant $tenant) => $tenant->deleted_at?->format('d/m/Y H:i') ?? '-')
            ->addColumn('action', function (Tenant $tenant) {
                if (! $this->shouldShowActions($tenant)) {
                    return '-';
                }

                return view($this->actionsView(), compact('tenant'))->render();
            })
            ->filter(function ($query) {
                if (request()->filled('status')) {
                    $query->where('is_active', request('status'));
                }
            })
            ->rawColumns(['name', 'status_label', 'action'])
            ->setRowId('id');
    }

    public function query(Tenant $model): QueryBuilder
    {
        return $model->newQuery()
            ->with('head')
            ->withCount(['users', 'outlets'])
            ->latest();
    }

    public function html(): HtmlBuilder
    {
        return $this->builder()
            ->setTableId($this->tableId())
            ->columns($this->getColumns())
            ->postAjax([
                'url' => route($this->ajaxRoute()),
                'headers' => ['X-CSRF-TOKEN' => csrf_token()],
                'data' => 'function(data) {
                    data.status = document.querySelector("#tenantStatus")?.value ?? "";
                }',
            ])
            ->orderBy(1)
            ->pageLength(10)
            ->parameters([
                'lengthMenu' => [10, 25, 50, 100],
                'searching' => true,
                'ordering' => true,
                'autoWidth' => false,
                'language' => [
                    'search' => 'Cari:',
                    'searchPlaceholder' => 'Nama, kode, atau lokasi tenant...',
                    'lengthMenu' => 'Tampilkan _MENU_ data',
                    'info' => 'Menampilkan _START_–_END_ dari _TOTAL_ tenant',
                    'infoEmpty' => 'Tidak ada data',
                    'zeroRecords' => 'Data tidak ditemukan',
                    'emptyTable' => 'Tidak ada data tenant',
                    'processing' => 'Memuat data...',
                    'paginate' => [
                        'first' => 'Pertama',
                        'last' => 'Terakhir',
                        'next' => 'Berikutnya',
                        'previous' => 'Sebelumnya',
                    ],
                ],
            ])
            ->processing(true)
            ->serverSide(true);
    }

    public function getColumns(): array
    {
        return [
            Column::make('DT_RowIndex')->title('#')->searchable(false)->orderable(false)->width(50),
            Column::make('name')->title('Tenant'),
            Column::make('code')->title('Kode Tenant'),
            Column::make('phone')->title('No. Telp')->searchable(false),
            Column::make('location')->title('Lokasi'),
            Column::make('users_count')->title('Jumlah Pegawai')->searchable(false),
            Column::make('outlets_count')->title('Jumlah Outlet')->searchable(false),
            Column::computed('status_label')->title('Status')->searchable(false)->orderable(false),
            Column::computed('action')->title('Aksi')->exportable(false)->printable(false)
                ->searchable(false)->orderable(false)->width(160)->addClass('text-center'),
        ];
    }

    protected function tableId(): string
    {
        return 'tenants-table';
    }

    protected function ajaxRoute(): string
    {
        return 'tenants.search';
    }

    protected function actionsView(): string
    {
        return 'tenants.partials.actions';
    }

    protected function shouldShowActions(Tenant $tenant): bool
    {
        return $tenant->is_active;
    }

    protected function filename(): string
    {
        return 'Tenants_'.date('YmdHis');
    }
}
