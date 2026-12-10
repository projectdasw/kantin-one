<div class="d-flex justify-content-center gap-1">
    <form action="{{ route('tenants.toggle-status') }}" method="POST" class="tenant-status-form"
          data-name="{{ $tenant->name }}" data-status="aktifkan">
        @csrf
        <input type="hidden" name="tenant_id" value="{{ $tenant->id }}">
        <button type="submit" class="btn btn-sm btn-outline-success" title="Aktifkan Tenant">
            <i class="fas fa-check"></i>
        </button>
    </form>

    <form action="{{ route('tenants.destroy') }}" method="POST" class="tenant-delete-form"
          data-name="{{ $tenant->name }}">
        @csrf
        <input type="hidden" name="tenant_id" value="{{ $tenant->id }}">
        <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus Tenant">
            <i class="fas fa-trash-alt"></i>
        </button>
    </form>
</div>
