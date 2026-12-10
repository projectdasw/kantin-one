<div class="row g-3">
    @if (isset($outlet))
        <div class="col-md-6">
            <label class="form-label">Kode Outlet</label>
            <input type="text" class="form-control" value="{{ $outlet->code }}" disabled>
            <small class="text-muted">Kode dibuat otomatis dan tidak dapat diubah.</small>
        </div>
        <div class="col-md-6">
            <label class="form-label">Status Outlet</label>
            <input type="text" class="form-control" value="{{ $outlet->is_active ? 'Aktif' : 'Nonaktif' }}" disabled>
            <small class="text-muted">Ubah status melalui aksi pada daftar outlet.</small>
        </div>
    @else
        <div class="col-12">
            <label class="form-label">Kode Outlet</label>
            <input type="text" class="form-control" value="Dibuat otomatis oleh sistem" disabled>
            <small class="text-muted">Kode unik dibuat saat outlet disimpan.</small>
        </div>
    @endif

    <div class="col-md-6">
        <label for="tenant_id" class="form-label">Tenant Pemilik <span class="text-danger">*</span></label>
        <select name="tenant_id" id="tenant_id" class="form-select @error('tenant_id') is-invalid @enderror" required>
            <option value="">Pilih tenant</option>
            @foreach ($tenants as $tenant)
                <option value="{{ $tenant->id }}"
                    @selected(old('tenant_id', $outlet->tenant_id ?? '') === $tenant->id)>
                    {{ $tenant->code }} — {{ $tenant->name }}{{ $tenant->trashed() ? ' (Terhapus)' : ($tenant->is_active ? '' : ' (Nonaktif)') }}
                </option>
            @endforeach
        </select>
        @error('tenant_id')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-md-6">
        <label for="name" class="form-label">Nama Outlet <span class="text-danger">*</span></label>
        <input type="text" name="name" id="name" maxlength="255" required
            class="form-control @error('name') is-invalid @enderror"
            value="{{ old('name', $outlet->name ?? '') }}" placeholder="Masukkan nama outlet">
        @error('name')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-md-6">
        <label for="phone" class="form-label">Nomor Telepon</label>
        <input type="text" name="phone" id="phone" maxlength="30"
            class="form-control @error('phone') is-invalid @enderror"
            value="{{ old('phone', $outlet->phone ?? '') }}" placeholder="Contoh: 081234567890">
        @error('phone')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-md-6">
        <label for="email" class="form-label">Email</label>
        <input type="email" name="email" id="email" maxlength="255"
            class="form-control @error('email') is-invalid @enderror"
            value="{{ old('email', $outlet->email ?? '') }}" placeholder="Contoh: outlet@email.com">
        @error('email')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-12">
        <label for="location" class="form-label">Lokasi Outlet</label>
        <input type="text" name="location" id="location" maxlength="255"
            class="form-control @error('location') is-invalid @enderror"
            value="{{ old('location', $outlet->location ?? '') }}" placeholder="Contoh: Gedung A, Lantai 1">
        @error('location')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    <div class="col-12">
        <label for="description" class="form-label">Deskripsi</label>
        <textarea name="description" id="description" rows="4"
            class="form-control @error('description') is-invalid @enderror"
            placeholder="Informasi tambahan tentang outlet">{{ old('description', $outlet->description ?? '') }}</textarea>
        @error('description')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>
</div>
