
<div class="d-flex justify-content-center gap-1">

    {{-- Pulihkan Meja --}}
    <form action="{{ route('tables.restore') }}"
        method="POST"
        class="restore-table-form">
        @csrf
        <input type="hidden" name="table_id" value="{{ $table->id }}">

        <button type="submit"
            class="btn btn-sm btn-success"
            data-bs-toggle="tooltip"
            title="Pulihkan Meja">
            <i class="fas fa-undo"></i>
        </button>
    </form>

    {{-- Hapus Permanen --}}
    <form action="{{ route('tables.force-delete') }}"
        method="POST"
        class="force-delete-table-form">
        @csrf
        <input type="hidden" name="table_id" value="{{ $table->id }}">

        <button type="submit"
            class="btn btn-sm btn-danger"
            data-bs-toggle="tooltip"
            title="Hapus Permanen">
            <i class="fas fa-trash-alt"></i>
        </button>
    </form>

</div>
