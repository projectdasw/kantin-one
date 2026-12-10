<div class="d-flex justify-content-center gap-1">
    <form action="{{ route('outlets.restore') }}" method="POST" class="outlet-restore-form"
          data-name="{{ $outlet->name }}">
        @csrf
        <input type="hidden" name="outlet_id" value="{{ $outlet->id }}">
        <button type="submit" class="btn btn-sm btn-outline-success" title="Pulihkan Outlet">
            <i class="fas fa-rotate-left"></i>
        </button>
    </form>

    <form action="{{ route('outlets.force-delete') }}" method="POST" class="outlet-force-delete-form"
          data-name="{{ $outlet->name }}">
        @csrf
        <input type="hidden" name="outlet_id" value="{{ $outlet->id }}">
        <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus Outlet Permanen">
            <i class="fas fa-trash-alt"></i>
        </button>
    </form>
</div>
