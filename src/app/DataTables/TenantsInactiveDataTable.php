<?php

namespace App\DataTables;

use App\Models\Tenant;
use Illuminate\Database\Eloquent\Builder as QueryBuilder;

class TenantsInactiveDataTable extends TenantDataTable
{
    public function query(Tenant $model): QueryBuilder
    {
        return parent::query($model)->where('is_active', false);
    }

    protected function tableId(): string
    {
        return 'tenants-inactive-table';
    }

    protected function ajaxRoute(): string
    {
        return 'tenants.inactive.search';
    }

    protected function actionsView(): string
    {
        return 'tenants.partials.inactive-actions';
    }

    protected function shouldShowActions(Tenant $tenant): bool
    {
        return true;
    }

    protected function filename(): string
    {
        return 'TenantsInactive_'.date('YmdHis');
    }
}
