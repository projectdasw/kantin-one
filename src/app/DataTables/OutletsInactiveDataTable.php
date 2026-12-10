<?php

namespace App\DataTables;

use App\Models\Outlet;
use Illuminate\Database\Eloquent\Builder as QueryBuilder;

class OutletsInactiveDataTable extends OutletDataTable
{
    public function query(Outlet $model): QueryBuilder
    {
        return parent::query($model)->where('outlets.is_active', false);
    }

    protected function tableId(): string
    {
        return 'outlets-inactive-table';
    }

    protected function ajaxRoute(): string
    {
        return 'outlets.inactive.search';
    }

    protected function actionsView(): string
    {
        return 'outlets.partials.inactive-actions';
    }

    protected function shouldShowActions(Outlet $outlet): bool
    {
        return true;
    }

    protected function filename(): string
    {
        return 'OutletsInactive_'.date('YmdHis');
    }
}
