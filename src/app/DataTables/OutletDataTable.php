<?php

namespace App\DataTables;

use App\Models\Outlet;
use Illuminate\Database\Eloquent\Builder as QueryBuilder;
use Yajra\DataTables\EloquentDataTable;
use Yajra\DataTables\Html\Builder as HtmlBuilder;
use Yajra\DataTables\Html\Column;
use Yajra\DataTables\Services\DataTable;

class OutletDataTable extends DataTable
{
    public function dataTable(QueryBuilder $query): EloquentDataTable
    {
        return (new EloquentDataTable($query))
            ->addIndexColumn()
            ->editColumn('name', fn (Outlet $outlet) => '<span class="fw-semibold">'.e($outlet->name).'</span>')
            ->editColumn('location', fn (Outlet $outlet) => e($outlet->location ?: '-'))
            ->editColumn('phone', fn (Outlet $outlet) => e($outlet->phone ?: '-'))
            ->addColumn('status_label', fn (Outlet $outlet) => $outlet->is_active
                ? '<span class="badge bg-success-subtle text-success">Aktif</span>'
                : '<span class="badge bg-secondary-subtle text-secondary">Nonaktif</span>')
            ->editColumn('deleted_at', fn (Outlet $outlet) => $outlet->deleted_at?->format('d/m/Y H:i') ?? '-')
            ->addColumn('action', function (Outlet $outlet) {
                if (! $this->shouldShowActions($outlet)) {
                    return '-';
                }

                return view($this->actionsView(), compact('outlet'))->render();
            })
            ->filter(function ($query) {
                if (request()->filled('status')) {
                    $query->where('outlets.is_active', request('status'));
                }
            })
            ->rawColumns(['name', 'status_label', 'action'])
            ->setRowId('id');
    }

    public function query(Outlet $model): QueryBuilder
    {
        return $model->newQuery()
            ->with([
                'tenant' => fn ($query) => $query->withTrashed(),
                'canteen' => fn ($query) => $query->withTrashed(),
            ])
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
                    data.status = document.querySelector("#outletStatus")?.value ?? "";
                }',
            ])
            ->orderBy(2)
            ->pageLength(10)
            ->parameters([
                'lengthMenu' => [10, 25, 50, 100],
                'searching' => true,
                'ordering' => true,
                'autoWidth' => false,
                'language' => [
                    'search' => 'Cari:',
                    'searchPlaceholder' => 'Nama, kode, atau tenant...',
                    'lengthMenu' => 'Tampilkan _MENU_ data',
                    'info' => 'Menampilkan _START_–_END_ dari _TOTAL_ outlet',
                    'infoEmpty' => 'Tidak ada data',
                    'zeroRecords' => 'Data tidak ditemukan',
                    'emptyTable' => 'Tidak ada data outlet',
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
            Column::make('code')->title('Kode Outlet'),
            Column::make('name')->title('Nama Outlet'),
            Column::make('tenant.name')->title('Tenant'),
            Column::make('location')->title('Lokasi')->searchable(false),
            Column::make('phone')->title('No. Telp')->searchable(false),
            Column::computed('status_label')->title('Status')->searchable(false)->orderable(false),
            Column::computed('action')->title('Aksi')->exportable(false)->printable(false)
                ->searchable(false)->orderable(false)->width(150)->addClass('text-center'),
        ];
    }

    protected function tableId(): string
    {
        return 'outlets-table';
    }

    protected function ajaxRoute(): string
    {
        return 'outlets.search';
    }

    protected function actionsView(): string
    {
        return 'outlets.partials.actions';
    }

    protected function shouldShowActions(Outlet $outlet): bool
    {
        return $outlet->is_active;
    }

    protected function filename(): string
    {
        return 'Outlets_'.date('YmdHis');
    }
}
