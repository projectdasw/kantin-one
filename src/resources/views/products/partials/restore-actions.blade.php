<div class="d-flex justify-content-center gap-1">
    <form action="{{ route('products.restore') }}" method="POST" class="product-restore-form"
          data-name="{{ $product->name }}">
        @csrf
        <input type="hidden" name="product_id" value="{{ $product->id }}">
        <button type="submit" class="btn btn-sm btn-outline-success" title="Pulihkan Menu">
            <i class="fas fa-rotate-left"></i>
        </button>
    </form>

    <form action="{{ route('products.force-delete') }}" method="POST" class="product-force-delete-form"
          data-name="{{ $product->name }}">
        @csrf
        <input type="hidden" name="product_id" value="{{ $product->id }}">
        <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus Menu Permanen">
            <i class="fas fa-trash-alt"></i>
        </button>
    </form>
</div>
