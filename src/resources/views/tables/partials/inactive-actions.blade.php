
<div class="d-flex justify-content-center gap-1">

    {{-- Aktifkan Meja --}}
    <form action="{{ route('tables.toggle-status') }}"
        method="POST"
        class="activate-table-form">
        @csrf
        <input type="hidden" name="table_id" value="{{ $table->id }}">
        <input type="hidden" name="from_inactive" value="1">

        <button type="submit"
            class="btn btn-sm btn-success"
            data-bs-toggle="tooltip"
            title="Aktifkan Meja">
            <i class="fas fa-toggle-on"></i>
        </button>
    </form>

    {{-- Hapus (Soft Delete) --}}
    <form action="{{ route('tables.destroy') }}"
        method="POST"
        class="delete-table-form">
        @csrf
        <input type="hidden" name="table_id" value="{{ $table->id }}">

        <button type="submit"
            class="btn btn-sm btn-danger"
            data-bs-toggle="tooltip"
            title="Hapus Meja">
            <i class="fas fa-trash"></i>
        </button>
    </form>

</div>