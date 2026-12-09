
@if ($table->is_active)
    <div class="d-flex justify-content-center gap-1">

        {{-- Detail --}}
        <form action="{{ route('tables.select-detail') }}" method="POST">
            @csrf
            <input type="hidden" name="table_id" value="{{ $table->id }}">

            <button type="submit"
                class="btn btn-sm btn-info"
                data-bs-toggle="tooltip"
                title="Detail Meja">
                <i class="fas fa-eye"></i>
            </button>
        </form>

        {{-- Edit --}}
        <form action="{{ route('tables.select-edit') }}" method="POST">
            @csrf
            <input type="hidden" name="table_id" value="{{ $table->id }}">

            <button type="submit"
                class="btn btn-sm btn-warning"
                data-bs-toggle="tooltip"
                title="Edit Meja">
                <i class="fas fa-edit"></i>
            </button>
        </form>

        {{-- Nonaktifkan --}}
        <form action="{{ route('tables.toggle-status') }}"
            method="POST"
            class="deactivate-table-form">
            @csrf
            <input type="hidden" name="table_id" value="{{ $table->id }}">

            <button type="submit"
                class="btn btn-sm btn-secondary"
                data-bs-toggle="tooltip"
                title="Nonaktifkan Meja">
                <i class="fas fa-toggle-off"></i>
            </button>
        </form>

    </div>
@endif
