<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PetCare</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="{{ asset('css/app.css') }}" rel="stylesheet">
</head>
<body class="bg-light">

       <!-- Navbar -->
    <nav class="navbar navbar-expand-lg bg-white shadow-sm px-4">
        <a class="navbar-brand fw-bold text-warning" href="/dashboard">🐾 PetCare</a>
        <div class="ms-auto d-flex align-items-center gap-3">
            @auth
                @if (auth()->user()->isAdmin())
                    <a href="{{ route('admin.dashboard') }}" class="btn btn-outline-warning btn-sm">Panel Admin</a>
                @endif
                @if (auth()->user()->isVet())
                    <a href="{{ route('veterinario.index') }}" class="btn btn-outline-warning btn-sm">Panel Veterinario</a>
                @endif
                <a href="/perfil" class="text-muted text-decoration-none d-flex align-items-center gap-2">
                    @if(auth()->user()->foto)
                        <img src="{{ route('perfil.foto', ['u' => auth()->id(), 'v' => substr(md5(auth()->user()->foto), 0, 10)]) }}" alt="" width="32" height="32" class="rounded-circle" style="object-fit: cover;">
                    @endif
                    <span>Hola, {{ auth()->user()->name }}</span>
                </a>
                <form method="POST" action="/logout">
                    @csrf
                    <button type="submit" class="btn btn-warning text-white">Cerrar sesión</button>
                </form>
            @else
                <a href="/login" class="btn btn-warning text-white">Iniciar sesión</a>
            @endauth
        </div>
    </nav>

    <!-- Contenido -->
    <main class="container py-5">
        @yield('content')
    </main>

   <!-- Footer -->
    <footer class="bg-dark text-white py-5 mt-5">
        <div class="container">
            <div class="row">
                <div class="col-md-4">
                    <h5 style="color: var(--color-primary);">🐾 PetCare</h5>
                    <p class="text-white-50">El cuidado que tu mascota merece.</p>
                </div>
                <div class="col-md-4">
                    <h6 class="fw-bold text-white">Links</h6>
                    <ul class="list-unstyled">
                        <li><a href="/" class="text-white-50 text-decoration-none">Inicio</a></li>
                        <li><a href="/membresias" class="text-white-50 text-decoration-none">Membresías</a></li>
                        <li><a href="/servicios" class="text-white-50 text-decoration-none">Servicios</a></li>
                    </ul>
                </div>
                <div class="col-md-4">
                    <h6 class="fw-bold text-white">Contacto</h6>
                    <ul class="list-unstyled text-white-50">
                        <li>📧 petcareee2026@gmail.com</li>
                        <li>📱 Disponible en Android</li>
                    </ul>
                </div>
            </div>
            <div class="text-center text-white-50 mt-4">
                © 2026 PetCare. Todos los derechos reservados.
            </div>
        </div>
    </footer>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

    {{-- Reduce las fotos (perfil y mascotas) antes de enviarlas: las fotos de celular pesan varios MB y el servidor acepta hasta 2 MB. --}}
    <script>
        document.addEventListener('change', function (e) {
            var input = e.target;
            if (!input || input.type !== 'file' || input.name !== 'foto') return;
            var file = input.files && input.files[0];
            if (!file || !/^image\//.test(file.type) || file.size < 400 * 1024) return;
            if (!window.DataTransfer || !window.createImageBitmap && !window.FileReader) return;

            var img = new Image();
            var url = URL.createObjectURL(file);
            img.onload = function () {
                var max = 900;
                var escala = Math.min(1, max / Math.max(img.width, img.height));
                var canvas = document.createElement('canvas');
                canvas.width = Math.round(img.width * escala);
                canvas.height = Math.round(img.height * escala);
                var ctx = canvas.getContext('2d');
                ctx.fillStyle = '#fff';
                ctx.fillRect(0, 0, canvas.width, canvas.height);
                ctx.drawImage(img, 0, 0, canvas.width, canvas.height);
                URL.revokeObjectURL(url);
                canvas.toBlob(function (blob) {
                    if (!blob || blob.size >= file.size) return;
                    try {
                        var nombre = file.name.replace(/\.[^.]+$/, '') + '.jpg';
                        var nuevo = new File([blob], nombre, { type: 'image/jpeg' });
                        var dt = new DataTransfer();
                        dt.items.add(nuevo);
                        input.files = dt.files;
                    } catch (err) { /* si el navegador no lo permite, se envía la original */ }
                }, 'image/jpeg', 0.85);
            };
            img.onerror = function () { URL.revokeObjectURL(url); };
            img.src = url;
        });
    </script>
</body>
</html>