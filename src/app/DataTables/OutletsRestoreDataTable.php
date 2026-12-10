<?php

namespace App\DataTables;

use App\Models\Outlet;
use Illuminate\Database\Eloquent\Builder as QueryBuilder;
use Yajra\DataTables\Html\Column;

class OutletsRestoreDataTable extends OutletDataTable
{
    public function query(Outlet $model): QueryBuilder
    {
        return $model->newQuery()
            ->onlyTrashed()
            ->with(['tenant' => fn ($query) => $query->withTrashed()])
            ->latest('outlets.deleted_at');
    }

    public function getColumns(): array
    {
        return [
            Column::make('DT_RowIndex')->title('#')->searchable(false)->orderable(false)->width(50),
            Column::make('code')->title('Kode Outlet'),
            Column::make('name')->title('Nama Outlet'),
            Column::make('tenant.name')->title('Tenant'),
            Column::make('deleted_at')->title('Dihapus Pada')->searchable(false),
            Column::computed('action')->title('Aksi')->exportable(false)->printable(false)
                ->searchable(false)->orderable(false)->width(130)->addClass('text-center'),
        ];
    }

    protected function tableId(): string
    {
        return 'outlets-restore-table';
    }

    protected function ajaxRoute(): string
    {
        return 'outlets.trash.search';
    }

    protected function actionsView(): string
    {
        return 'outlets.partials.restore-actions';
    }

    protected function shouldShowActions(Outlet $outlet): bool
    {
        return true;
    }

    protected function filename(): string
    {
        return 'OutletsRestore_'.date('YmdHis');
    }
}
