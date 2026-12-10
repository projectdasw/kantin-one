<?php

namespace App\DataTables;

use App\Models\Product;
use Illuminate\Database\Eloquent\Builder as QueryBuilder;

class ProductsInactiveDataTable extends ProductDataTable
{
    public function query(Product $model): QueryBuilder
    {
        return parent::query($model)->where('products.is_active', false);
    }

    protected function tableId(): string
    {
        return 'products-inactive-table';
    }

    protected function ajaxRoute(): string
    {
        return 'products.inactive.search';
    }

    protected function actionsView(): string
    {
        return 'products.partials.inactive-actions';
    }

    protected function shouldShowActions(Product $product): bool
    {
        return true;
    }

    protected function filename(): string
    {
        return 'ProductsInactive_'.date('YmdHis');
    }
}
