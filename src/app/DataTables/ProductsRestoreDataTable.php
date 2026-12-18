<?php

namespace App\DataTables;

use App\Models\Outlet;
use App\Models\Product;
use Illuminate\Database\Eloquent\Builder as QueryBuilder;
use Yajra\DataTables\Html\Column;

class ProductsRestoreDataTable extends ProductDataTable
{
    public function query(Product $model): QueryBuilder
    {
        $query = $model->newQuery()
            ->onlyTrashed()
            ->with(['outlet' => fn ($query) => $query->withTrashed()])
            ->latest('products.deleted_at');

        $user = auth()->user();

        if (! $user?->isAdministrator()) {
            if ($user?->outlet_id) {
                $query->where('products.outlet_id', $user->outlet_id);
            } else {
                $outletIds = Outlet::query()
                    ->where('tenant_id', $user?->tenant_id)
                    ->pluck('id');

                $query->whereIn('products.outlet_id', $outletIds);
            }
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
            $columns[] = Column::make('outlet.name')->title('Outlet');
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
