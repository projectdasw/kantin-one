<div class="d-flex justify-content-center gap-1">
    <form action="{{ route('outlets.select-detail') }}" method="POST">
        @csrf
        <input type="hidden" name="outlet_id" value="{{ $outlet->id }}">
        <button type="submit" class="btn btn-sm btn-outline-info" title="Detail Outlet">
            <i class="fas fa-eye"></i>
        </button>
    </form>

    <form action="{{ route('outlets.select-edit') }}" method="POST">
        @csrf
        <input type="hidden" name="outlet_id" value="{{ $outlet->id }}">
        <button type="submit" class="btn btn-sm btn-outline-primary" title="Edit Outlet">
            <i class="fas fa-edit"></i>
        </button>
    </form>

    <form action="{{ route('outlets.toggle-status') }}" method="POST" class="outlet-status-form"
          data-name="{{ $outlet->name }}" data-status="nonaktifkan">
        @csrf
        <input type="hidden" name="outlet_id" value="{{ $outlet->id }}">
        <button type="submit" class="btn btn-sm btn-outline-warning" title="Nonaktifkan Outlet">
            <i class="fas fa-ban"></i>
        </button>
    </form>
</div>
