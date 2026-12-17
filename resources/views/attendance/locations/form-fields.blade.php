<div class="row g-3">
    <div class="col-12">
        <label class="form-label small fw-medium">Nama Lokasi *</label>
        <input type="text" name="name" class="form-control" value="{{ old('name', $location?->name) }}" required placeholder="Contoh: Pool / Terminal / Titik Kumpul">
    </div>
    <div class="col-12">
        <label class="form-label small fw-medium">Alamat Lokasi</label>
        <textarea name="address" rows="2" class="form-control">{{ old('address', $location?->address) }}</textarea>
    </div>
    <div class="col-md-6">
        <label class="form-label small fw-medium">Latitude *</label>
        <input type="number" step="0.0000001" name="latitude" id="latInput" class="form-control font-monospace" value="{{ old('latitude', $location?->latitude) }}" required placeholder="-6.9xxxxxx">
    </div>
    <div class="col-md-6">
        <label class="form-label small fw-medium">Longitude *</label>
        <input type="number" step="0.0000001" name="longitude" id="lngInput" class="form-control font-monospace" value="{{ old('longitude', $location?->longitude) }}" required placeholder="107.6xxxxxx">
    </div>
    <div class="col-md-6">
        <label class="form-label small fw-medium">Radius Absensi (meter) *</label>
        <input type="number" name="radius_meters" id="radiusInput" class="form-control" min="20" max="5000" value="{{ old('radius_meters', $location?->radius_meters ?? $defaultRadius) }}" required>
        <div class="form-text">Default awal: 100 meter. Dapat diubah sesuai kondisi lokasi.</div>
    </div>
    <div class="col-md-6 d-flex align-items-end">
        <button type="button" id="btnUseMyGps" class="btn btn-outline-primary btn-sm w-100 mb-3">
            <i class="bi bi-crosshair me-1"></i> Gunakan Lokasi Perangkat Saat Ini
        </button>
    </div>
    <div class="col-12">
        <label class="form-label small fw-medium">Catatan (opsional)</label>
        <input type="text" name="notes" class="form-control" value="{{ old('notes', $location?->notes) }}">
    </div>
</div>
