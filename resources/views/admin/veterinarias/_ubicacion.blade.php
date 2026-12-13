{{-- Ubicación en el mapa (opcional). Variables: $lat, $lng --}}
<div class="mb-3">
    <label class="form-label">Ubicación en el mapa <span class="text-muted small">(opcional)</span></label>
    <div class="row g-2">
        <div class="col-5">
            <input type="text" name="lat" id="vet_lat" class="form-control @error('lat') is-invalid @enderror"
                   value="{{ old('lat', $lat ?? '') }}" placeholder="Latitud, ej: -34.6037">
            @error('lat') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>
        <div class="col-5">
            <input type="text" name="lng" id="vet_lng" class="form-control @error('lng') is-invalid @enderror"
                   value="{{ old('lng', $lng ?? '') }}" placeholder="Longitud, ej: -58.3816">
            @error('lng') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>
        <div class="col-2 d-grid">
            <button type="button" class="btn btn-outline-secondary" id="btn_ubicar" title="Buscar las coordenadas según la dirección">📍</button>
        </div>
    </div>
    <div class="form-text" id="ubicar_msg">Si lo dejás vacío, el mapa intenta ubicar la veterinaria por su dirección. El botón 📍 completa las coordenadas a partir de la dirección.</div>
</div>

<script>
    document.getElementById('btn_ubicar').addEventListener('click', async function () {
        const dir = document.querySelector('input[name="direccion"]').value.trim();
        const msg = document.getElementById('ubicar_msg');
        if (!dir) { msg.textContent = 'Primero escribí la dirección.'; return; }
        const consulta = /argentina/i.test(dir) ? dir : dir + ', Buenos Aires, Argentina';
        msg.textContent = 'Buscando…';
        try {
            const r = await fetch('https://nominatim.openstreetmap.org/search?format=json&limit=1&q=' + encodeURIComponent(consulta));
            const datos = await r.json();
            if (!datos.length) { msg.textContent = 'No se encontró esa dirección. Probá agregando la ciudad o cargá las coordenadas a mano.'; return; }
            document.getElementById('vet_lat').value = parseFloat(datos[0].lat).toFixed(6);
            document.getElementById('vet_lng').value = parseFloat(datos[0].lon).toFixed(6);
            msg.textContent = 'Ubicación encontrada: ' + datos[0].display_name;
        } catch (e) {
            msg.textContent = 'No se pudo consultar el mapa. Probá de nuevo o cargá las coordenadas a mano.';
        }
    });
</script>
