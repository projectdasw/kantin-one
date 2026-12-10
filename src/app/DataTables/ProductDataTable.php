<?php

namespace App\DataTables;

use App\Models\Product;
use Illuminate\Database\Eloquent\Builder as QueryBuilder;
use Yajra\DataTables\EloquentDataTable;
use Yajra\DataTables\Html\Builder as HtmlBuilder;
use Yajra\DataTables\Html\Column;
use Yajra\DataTables\Services\DataTable;

class ProductDataTable extends DataTable
{
    public function dataTable(QueryBuilder $query): EloquentDataTable
    {
        return (new EloquentDataTable($query))
            ->addIndexColumn()
            ->addColumn('product', function (Product $product) {
                $image = $product->image
                    ? '<img src="'.e(asset('storage/'.$product->image)).'" alt="'.e($product->name).'" class="rounded" style="width: 2.5rem; height: 2.5rem; object-fit: cover;">'
                    : '<span class="bg-primary-subtle rounded d-flex justify-content-center align-items-center" style="width: 2.5rem; height: 2.5rem;"><i class="fas fa-utensils text-primary"></i></span>';

                return '<div class="d-flex align-items-center gap-2">'.$image.'<div class="d-flex flex-column"><span class="fw-semibold">'.e($product->name).'</span><small class="text-muted">'.e($product->code).'</small></div></div>';
            })
            ->editColumn('tenant.name', fn (Product $product) => e($product->tenant?->name ?? '-'))
            ->editColumn('price', fn (Product $product) => 'Rp '.number_format((float) $product->price, 0, ',', '.'))
            ->addColumn('status_label', fn (Product $product) => $product->is_active
                ? '<span class="badge bg-success-subtle text-success">Tersedia</span>'
                : '<span class="badge bg-secondary-subtle text-secondary">Tidak Tersedia</span>')
            ->editColumn('deleted_at', fn (Product $product) => $product->deleted_at?->format('d/m/Y H:i') ?? '-')
            ->addColumn('action', function (Product $product) {
                if (! $this->shouldShowActions($product)) {
                    return '-';
                }

                return view($this->actionsView(), compact('product'))->render();
            })
            ->filter(function ($query) {
                if (request()->filled('status')) {
                    $query->where('products.is_active', request('status'));
                }

                if (request()->filled('tenant_id')) {
                    $query->where('products.tenant_id', request('tenant_id'));
                }
            })
            ->rawColumns(['product', 'status_label', 'action'])
            ->setRowId('id');
    }

    public function query(Product $model): QueryBuilder
    {
        $query = $model->newQuery()
            ->with(['tenant' => fn ($query) => $query->withTrashed()])
            ->latest();

        if (! auth()->user()?->isAdministrator()) {
            $query->where('products.tenant_id', auth()->user()?->tenant_id);
        }

        return $query;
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
                    data.status = document.querySelector("#productStatus")?.value ?? "";
                    data.tenant_id = document.querySelector("#productTenant")?.value ?? "";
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
                    'searchPlaceholder' => 'Nama, kode, deskripsi, atau tenant...',
                    'lengthMenu' => 'Tampilkan _MENU_ data',
                    'info' => 'Menampilkan _START_–_END_ dari _TOTAL_ produk',
                    'infoEmpty' => 'Tidak ada data',
                    'zeroRecords' => 'Data tidak ditemukan',
                    'emptyTable' => 'Tidak ada data produk',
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
        $columns = [
            Column::make('DT_RowIndex')->title('#')->searchable(false)->orderable(false)->width(50),
            Column::computed('product')->title('Produk')->name('name'),
        ];

        if (auth()->user()?->isAdministrator()) {
            $columns[] = Column::make('tenant.name')->title('Tenant');
        }

        $columns[] = Column::make('price')->title('Harga')->searchable(false);
        $columns[] = Column::computed('status_label')->title('Status')->searchable(false)->orderable(false);
        $columns[] = Column::computed('action')->title('Aksi')->exportable(false)->printable(false)
            ->searchable(false)->orderable(false)->width(150)->addClass('text-center');

        return $columns;
    }

    protected function tableId(): string
    {
        return 'products-table';
    }

    protected function ajaxRoute(): string
    {
        return 'products.search';
    }

    protected function actionsView(): string
    {
        return 'products.partials.actions';
    }

    protected function shouldShowActions(Product $product): bool
    {
        return $product->is_active;
    }

    protected function filename(): string
    {
        return 'Products_'.date('YmdHis');
    }
}
