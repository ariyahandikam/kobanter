<div class="kb-card p-3 h-100">
    <div class="d-flex justify-content-between align-items-center mb-2">
        <span class="small fw-semibold"><i class="bi bi-map me-1"></i>Peta Koordinat &amp; Pratinjau Radius</span>
        <span class="small text-muted">Klik peta untuk memindahkan titik</span>
    </div>
    <div id="locationMap" class="kb-map-box"></div>
    <div id="gpsHelperMsg" class="small text-muted mt-2">
        Peta menggunakan OpenStreetMap (membutuhkan koneksi internet untuk tile peta; input koordinat manual tetap dapat digunakan secara offline).
    </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const latInput = document.getElementById('latInput');
    const lngInput = document.getElementById('lngInput');
    const radiusInput = document.getElementById('radiusInput');
    const gpsMsg = document.getElementById('gpsHelperMsg');

    const initLat = parseFloat(latInput.value) || -6.9175;
    const initLng = parseFloat(lngInput.value) || 107.6191;
    const hasInitial = Boolean(latInput.value && lngInput.value);

    const map = L.map('locationMap').setView([initLat, initLng], hasInitial ? 17 : 12);
    L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
        maxZoom: 19,
        attribution: '&copy; OpenStreetMap'
    }).addTo(map);

    let marker = null;
    let circle = null;

    const renderPoint = (lat, lng, pan = false) => {
        const rad = parseInt(radiusInput.value, 10) || 100;
        if (!marker) {
            marker = L.marker([lat, lng]).addTo(map);
            circle = L.circle([lat, lng], { radius: rad, color: '#0d9488', fillOpacity: 0.18 }).addTo(map);
        } else {
            marker.setLatLng([lat, lng]);
            circle.setLatLng([lat, lng]).setRadius(rad);
        }
        if (pan) map.setView([lat, lng], 17);
    };

    if (hasInitial) {
        renderPoint(initLat, initLng, false);
    }

    map.on('click', (e) => {
        latInput.value = e.latlng.lat.toFixed(7);
        lngInput.value = e.latlng.lng.toFixed(7);
        renderPoint(e.latlng.lat, e.latlng.lng, false);
    });

    const syncFromInputs = () => {
        const lat = parseFloat(latInput.value);
        const lng = parseFloat(lngInput.value);
        if (!Number.isNaN(lat) && !Number.isNaN(lng)) {
            renderPoint(lat, lng, true);
        }
    };

    latInput.addEventListener('change', syncFromInputs);
    lngInput.addEventListener('change', syncFromInputs);
    radiusInput.addEventListener('input', () => {
        if (circle) circle.setRadius(parseInt(radiusInput.value, 10) || 100);
    });

    document.getElementById('btnUseMyGps')?.addEventListener('click', () => {
        if (!navigator.geolocation) {
            gpsMsg.textContent = 'Browser tidak mendukung Geolocation.';
            return;
        }
        gpsMsg.textContent = 'Mengambil koordinat GPS...';
        navigator.geolocation.getCurrentPosition(
            (pos) => {
                latInput.value = pos.coords.latitude.toFixed(7);
                lngInput.value = pos.coords.longitude.toFixed(7);
                renderPoint(pos.coords.latitude, pos.coords.longitude, true);
                gpsMsg.textContent = `Koordinat diperoleh (akurasi ±${Math.round(pos.coords.accuracy)} m).`;
            },
            (err) => {
                gpsMsg.textContent = `Gagal mengambil GPS: ${err.message}. Anda tetap dapat mengklik peta atau mengetik koordinat manual.`;
            },
            { enableHighAccuracy: true, timeout: 15000, maximumAge: 0 }
        );
    });
});
</script>
@endpush
