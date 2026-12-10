<?php

namespace App\DataTables;

use App\Models\Tenant;
use Illuminate\Database\Eloquent\Builder as QueryBuilder;
use Yajra\DataTables\Html\Column;

class TenantsRestoreDataTable extends TenantDataTable
{
    public function query(Tenant $model): QueryBuilder
    {
        return $model->newQuery()
            ->onlyTrashed()
            ->with('head')
            ->withCount('users')
            ->latest('deleted_at');
    }

    public function getColumns(): array
    {
        return [
            Column::make('DT_RowIndex')->title('#')->searchable(false)->orderable(false)->width(50),
            Column::make('name')->title('Tenant'),
            Column::make('code')->title('Kode Tenant'),
            Column::make('location')->title('Lokasi')->searchable(false),
            Column::make('deleted_at')->title('Dihapus Pada')->searchable(false),
            Column::computed('action')->title('Aksi')->exportable(false)->printable(false)
                ->searchable(false)->orderable(false)->width(140)->addClass('text-center'),
        ];
    }

    protected function tableId(): string
    {
        return 'tenants-restore-table';
    }

    protected function ajaxRoute(): string
    {
        return 'tenants.trash.search';
    }

    protected function actionsView(): string
    {
        return 'tenants.partials.restore-actions';
    }

    protected function shouldShowActions(Tenant $tenant): bool
    {
        return true;
    }

    protected function filename(): string
    {
        return 'TenantsRestore_'.date('YmdHis');
    }
}
