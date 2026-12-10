<div class="d-flex justify-content-center gap-1">
    <form action="{{ route('products.toggle-status') }}" method="POST" class="product-status-form"
          data-name="{{ $product->name }}" data-status="aktifkan">
        @csrf
        <input type="hidden" name="product_id" value="{{ $product->id }}">
        <button type="submit" class="btn btn-sm btn-outline-success" title="Aktifkan Menu">
            <i class="fas fa-check"></i>
        </button>
    </form>

    @if (auth()->user()->isAdministrator() || auth()->user()->isTenant())
        <form action="{{ route('products.destroy') }}" method="POST" class="product-delete-form"
              data-name="{{ $product->name }}">
            @csrf
            <input type="hidden" name="product_id" value="{{ $product->id }}">
            <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus Menu">
                <i class="fas fa-trash-alt"></i>
            </button>
        </form>
    @endif
</div>
