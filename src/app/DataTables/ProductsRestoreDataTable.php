<?php

namespace App\DataTables;

use App\Models\Product;
use Illuminate\Database\Eloquent\Builder as QueryBuilder;
use Yajra\DataTables\Html\Column;

class ProductsRestoreDataTable extends ProductDataTable
{
    public function query(Product $model): QueryBuilder
    {
        $query = $model->newQuery()
            ->onlyTrashed()
            ->with(['tenant' => fn ($query) => $query->withTrashed()])
            ->latest('products.deleted_at');

        if (! auth()->user()?->isAdministrator()) {
            $query->where('products.tenant_id', auth()->user()?->tenant_id);
        }

        return $query;
    }

    public function getColumns(): array
    {
        $columns = [
            Column::make('DT_RowIndex')->title('#')->searchable(false)->orderable(false)->width(50),
            Column::computed('product')->title('Produk')->name('name'),
        ];

        if (auth()->user()?->isAdministrator()) {
            $columns[] = Column::make('tenant.name')->title('Tenant');
        }

        $columns[] = Column::make('price')->title('Harga')->searchable(false);
        $columns[] = Column::make('deleted_at')->title('Dihapus Pada')->searchable(false);
        $columns[] = Column::computed('action')->title('Aksi')->exportable(false)->printable(false)
            ->searchable(false)->orderable(false)->width(130)->addClass('text-center');

        return $columns;
    }

    protected function tableId(): string
    {
        return 'products-restore-table';
    }

    protected function ajaxRoute(): string
    {
        return 'products.trash.search';
    }

    protected function actionsView(): string
    {
        return 'products.partials.restore-actions';
    }

    protected function shouldShowActions(Product $product): bool
    {
        return true;
    }

    protected function filename(): string
    {
        return 'ProductsRestore_'.date('YmdHis');
    }
}
