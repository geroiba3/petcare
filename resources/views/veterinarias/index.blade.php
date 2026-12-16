@extends('layouts.app')

@section('content')

    <div class="d-flex align-items-center mb-4">
        <a href="/dashboard" class="text-muted text-decoration-none me-3">← Volver</a>
        <h2 class="fw-bold mb-0">Veterinarias</h2>
    </div>

    @if($veterinarias->isEmpty())
        <div class="card card-petcare p-5 text-center">
            <h4 class="fw-bold">No hay veterinarias cargadas</h4>
            <p class="text-muted mb-0">Todavía no se registró ninguna veterinaria.</p>
        </div>
    @else
        {{-- Mapa de veterinarias (Leaflet + OpenStreetMap) --}}
        <div class="card card-petcare p-2 mb-4">
            <div id="mapa-veterinarias" style="height: 380px; border-radius: 12px;"></div>
        </div>
        <p id="mapa-aviso" class="text-muted small mb-4" style="display:none;"></p>

        <div class="row g-3">
            @foreach($veterinarias as $veterinaria)
                <div class="col-md-6">
                    <div class="card card-petcare p-4 h-100">
                        <h5 class="fw-bold mb-2">{{ $veterinaria['nombre'] ?? 'Sin nombre' }}</h5>

                        <p class="text-muted mb-1">
                            <strong>Dirección:</strong> {{ $veterinaria['direccion'] ?? 'No especificada' }}
                        </p>

                        @if(!empty($veterinaria['telefono']))
                            <p class="text-muted mb-1">
                                <strong>Teléfono:</strong> {{ $veterinaria['telefono'] }}
                            </p>
                        @endif

                        <p class="text-muted mb-3">
                            <strong>Horarios:</strong> {{ $veterinaria['horarios'] ?? 'No especificados' }}
                        </p>

                        <div class="mb-3 d-flex flex-wrap gap-2">
                            <button type="button" class="btn btn-outline-petcare btn-sm btn-ver-mapa" data-vet="{{ $veterinaria['id'] }}" disabled>📍 Ver en el mapa</button>
                            <a href="/turnos/crear?veterinaria_id={{ urlencode($veterinaria['id']) }}" class="btn btn-petcare btn-sm">📅 Sacar turno</a>
                        </div>

                        <div>
                            <strong class="d-block mb-1">Médicos asociados:</strong>
                            @if(count($veterinaria['medicos']) > 0)
                                <ul class="mb-0 ps-3">
                                    @foreach($veterinaria['medicos'] as $medico)
                                        <li>{{ $medico }}</li>
                                    @endforeach
                                </ul>
                            @else
                                <span class="text-muted">Sin médicos asignados todavía.</span>
                            @endif
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif

    @if(!$veterinarias->isEmpty())
        <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.css">
        <script src="https://cdn.jsdelivr.net/npm/leaflet@1.9.4/dist/leaflet.js"></script>
        <script>
            (function () {
                const vets = @json($mapaVeterinarias);

                // Vista inicial: Ciudad de Buenos Aires
                const mapa = L.map('mapa-veterinarias').setView([-34.6037, -58.3816], 12);
                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                    maxZoom: 19,
                    attribution: '&copy; Colaboradores de <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a>'
                }).addTo(mapa);

                const marcadores = {};
                const sinUbicar = [];
                const esc = s => String(s).replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));

                function agregar(v, lat, lng) {
                    let html = '<strong>' + esc(v.nombre) + '</strong><br>' + esc(v.direccion);
                    if (v.telefono) html += '<br>Tel: ' + esc(v.telefono);
                    if (v.horarios) html += '<br>' + esc(v.horarios);
                    html += '<br><a target="_blank" rel="noopener" href="https://www.google.com/maps/dir/?api=1&destination=' + lat + ',' + lng + '">Cómo llegar</a>';
                    marcadores[v.id] = L.marker([lat, lng]).addTo(mapa).bindPopup(html);
                    const btn = document.querySelector('.btn-ver-mapa[data-vet="' + v.id + '"]');
                    if (btn) btn.disabled = false;
                    encuadrar();
                }

                function encuadrar() {
                    const pts = Object.values(marcadores).map(m => m.getLatLng());
                    if (pts.length === 1) mapa.setView(pts[0], 15);
                    else if (pts.length > 1) mapa.fitBounds(L.latLngBounds(pts), { padding: [40, 40] });
                }

                function avisar() {
                    const el = document.getElementById('mapa-aviso');
                    if (sinUbicar.length) {
                        el.style.display = 'block';
                        el.textContent = 'No se pudo ubicar en el mapa: ' + sinUbicar.join(', ') + '.';
                    }
                }

                document.querySelectorAll('.btn-ver-mapa').forEach(btn => {
                    btn.addEventListener('click', () => {
                        const m = marcadores[btn.dataset.vet];
                        if (!m) return;
                        document.getElementById('mapa-veterinarias').scrollIntoView({ behavior: 'smooth', block: 'center' });
                        mapa.setView(m.getLatLng(), 16);
                        m.openPopup();
                    });
                });

                // 1) Las que tienen coordenadas guardadas se ubican directo.
                // 2) Las demás se buscan por dirección (OpenStreetMap/Nominatim), una por vez, y se recuerdan en el navegador.
                const pendientes = [];
                vets.forEach(v => {
                    if (v.lat !== null && v.lng !== null) agregar(v, v.lat, v.lng);
                    else pendientes.push(v);
                });

                async function buscarPendientes() {
                    for (const v of pendientes) {
                        const clave = 'petcare_geo_' + v.id + '_' + v.direccion;
                        let coords = null;
                        try { coords = JSON.parse(localStorage.getItem(clave)); } catch (e) {}
                        if (!coords) {
                            const consulta = /argentina/i.test(v.direccion) ? v.direccion : v.direccion + ', Buenos Aires, Argentina';
                            try {
                                const r = await fetch('https://nominatim.openstreetmap.org/search?format=json&limit=1&q=' + encodeURIComponent(consulta));
                                const datos = await r.json();
                                if (datos.length) {
                                    coords = { lat: parseFloat(datos[0].lat), lng: parseFloat(datos[0].lon) };
                                    try { localStorage.setItem(clave, JSON.stringify(coords)); } catch (e) {}
                                }
                            } catch (e) {}
                            await new Promise(res => setTimeout(res, 1100));
                        }
                        if (coords) agregar(v, coords.lat, coords.lng);
                        else sinUbicar.push(v.nombre);
                    }
                    avisar();
                }
                buscarPendientes();
            })();
        </script>
    @endif

@endsection