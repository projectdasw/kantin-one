<div class="d-flex justify-content-center gap-1">
    <form action="{{ route('tenants.restore') }}" method="POST" class="tenant-restore-form"
          data-name="{{ $tenant->name }}">
        @csrf
        <input type="hidden" name="tenant_id" value="{{ $tenant->id }}">
        <button type="submit" class="btn btn-sm btn-outline-success" title="Pulihkan Tenant">
            <i class="fas fa-rotate-left"></i>
        </button>
    </form>

    <form action="{{ route('tenants.force-delete') }}" method="POST" class="tenant-force-delete-form"
          data-name="{{ $tenant->name }}">
        @csrf
        <input type="hidden" name="tenant_id" value="{{ $tenant->id }}">
        <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus Tenant Permanen">
            <i class="fas fa-trash-alt"></i>
        </button>
    </form>
</div>
