<div class="d-flex justify-content-center gap-1">
    <form action="{{ route('products.select-detail') }}" method="POST">
        @csrf
        <input type="hidden" name="product_id" value="{{ $product->id }}">
        <button type="submit" class="btn btn-sm btn-outline-info" title="Detail Menu">
            <i class="fas fa-eye"></i>
        </button>
    </form>

    @if (auth()->user()->isAdministrator() || auth()->user()->isTenant())
        <form action="{{ route('products.select-edit') }}" method="POST">
            @csrf
            <input type="hidden" name="product_id" value="{{ $product->id }}">
            <button type="submit" class="btn btn-sm btn-outline-primary" title="Edit Menu">
                <i class="fas fa-edit"></i>
            </button>
        </form>
    @endif

    <form action="{{ route('products.toggle-status') }}" method="POST" class="product-status-form"
          data-name="{{ $product->name }}" data-status="nonaktifkan">
        @csrf
        <input type="hidden" name="product_id" value="{{ $product->id }}">
        <button type="submit" class="btn btn-sm btn-outline-warning" title="Nonaktifkan Menu">
            <i class="fas fa-ban"></i>
        </button>
    </form>
</div>
