<div class="d-flex justify-content-center gap-1">
    <form action="{{ route('outlets.toggle-status') }}" method="POST" class="outlet-status-form"
          data-name="{{ $outlet->name }}" data-status="aktifkan">
        @csrf
        <input type="hidden" name="outlet_id" value="{{ $outlet->id }}">
        <button type="submit" class="btn btn-sm btn-outline-success" title="Aktifkan Outlet">
            <i class="fas fa-check"></i>
        </button>
    </form>

    <form action="{{ route('outlets.destroy') }}" method="POST" class="outlet-delete-form"
          data-name="{{ $outlet->name }}">
        @csrf
        <input type="hidden" name="outlet_id" value="{{ $outlet->id }}">
        <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus Outlet">
            <i class="fas fa-trash-alt"></i>
        </button>
    </form>
</div>
