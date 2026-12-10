<div class="d-flex justify-content-center gap-1">
    <form action="{{ route('tenants.select-detail') }}" method="POST">
        @csrf
        <input type="hidden" name="tenant_id" value="{{ $tenant->id }}">
        <button type="submit" class="btn btn-sm btn-outline-info" title="Detail Tenant">
            <i class="fas fa-eye"></i>
        </button>
    </form>

    <form action="{{ route('tenants.select-edit') }}" method="POST">
        @csrf
        <input type="hidden" name="tenant_id" value="{{ $tenant->id }}">
        <button type="submit" class="btn btn-sm btn-outline-primary" title="Edit Tenant">
            <i class="fas fa-edit"></i>
        </button>
    </form>

    <form action="{{ route('tenants.toggle-status') }}" method="POST" class="tenant-status-form"
          data-name="{{ $tenant->name }}" data-status="nonaktifkan">
        @csrf
        <input type="hidden" name="tenant_id" value="{{ $tenant->id }}">
        <button type="submit" class="btn btn-sm btn-outline-warning"
                title="Nonaktifkan Tenant">
            <i class="fas fa-ban"></i>
        </button>
    </form>
</div>
