<?php

namespace App\DataTables;

use App\Models\Table;
use Illuminate\Database\Eloquent\Builder as QueryBuilder;
use Yajra\DataTables\EloquentDataTable;
use Yajra\DataTables\Html\Builder as HtmlBuilder;
use Yajra\DataTables\Html\Column;
use Yajra\DataTables\Services\DataTable;

class TrashTableDataTable extends DataTable
{
    public function dataTable(QueryBuilder $query): EloquentDataTable
    {
        return (new EloquentDataTable($query))
            ->addIndexColumn()
            ->editColumn('table_number', function (Table $table) {
                return '<span class="badge bg-primary">'
                    .e($table->table_number).
                    '</span>';
            })
            ->editColumn('name', function (Table $table) {
                return '<span class="fw-semibold">'
                    .e($table->name).
                    '</span>';
            })
            ->editColumn('capacity', function (Table $table) {
                return '<i class="fas fa-users text-muted me-1"></i>'
                    .$table->capacity.' orang';
            })
            ->editColumn('deleted_at', function (Table $table) {
                return $table->deleted_at
                    ? $table->deleted_at->format('d M Y, H:i')
                    : '-';
            })
            ->addColumn('action', function (Table $table) {
                return view(
                    'tables.partials.trash-actions',
                    compact('table')
                )->render();
            })
            ->rawColumns([
                'table_number',
                'name',
                'capacity',
                'action',
            ])
            ->setRowId('id');
    }

    public function query(Table $model): QueryBuilder
    {
        return $model->newQuery()
            ->onlyTrashed()
            ->with('canteen')
            ->when(
                request()->filled('canteen_id'),
                function ($query) {
                    $query->where('canteen_id', request('canteen_id'));
                }
            )
            ->latest('deleted_at');
    }

    public function html(): HtmlBuilder
    {
        return $this->builder()
            ->setTableId('trash-tables-table')
            ->columns($this->getColumns())
            ->postAjax([
                'url' => route('tables.trash.search'),
                'headers' => [
                    'X-CSRF-TOKEN' => csrf_token(),
                ],
                'data' => 'function(data) {
                    data.canteen_id = document.querySelector("#trashTableCanteen")?.value ?? "";
                }',
            ])
            ->orderBy(5, 'desc')
            ->pageLength(10)
            ->parameters([
                'lengthMenu' => [10, 25, 50, 100],
                'searching' => true,
                'ordering' => true,
                'autoWidth' => false,
                'language' => [
                    'search' => 'Cari:',
                    'searchPlaceholder' => 'Nomor meja atau nama meja...',
                    'lengthMenu' => 'Tampilkan _MENU_ data',
                    'info' => 'Menampilkan _START_–_END_ dari _TOTAL_ meja',
                    'infoEmpty' => 'Tidak ada data',
                    'zeroRecords' => 'Data tidak ditemukan',
                    'emptyTable' => 'Recycle Bin masih kosong',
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
            Column::make('DT_RowIndex')
                ->title('#')
                ->searchable(false)
                ->orderable(false)
                ->width(50),

            Column::make('table_number')
                ->title('Nomor Meja'),

            Column::make('name')
                ->title('Nama Meja'),

            Column::make('capacity')
                ->title('Kapasitas'),

            Column::make('canteen.name')
                ->title('Lokasi Kantin'),

            Column::make('deleted_at')
                ->title('Dihapus Pada'),

            Column::computed('action')
                ->title('Aksi')
                ->exportable(false)
                ->printable(false)
                ->searchable(false)
                ->orderable(false)
                ->width(120)
                ->addClass('text-center'),
        ];
    }

    protected function filename(): string
    {
        return 'Trash_Tables_'.date('YmdHis');
    }
}
