@extends('layouts.app')

@section('content')

    @if (session('error'))
        <div class="alert alert-warning">{{ session('error') }}</div>
    @endif
    @if (session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    <h2 class="fw-bold mb-5">Panel principal</h2>

    @php($rol = auth()->user()->role ?? 'user')

    <div class="row g-4">
        @if ($rol === 'admin')
        <div class="col-md-4">
            <a href="{{ route('admin.dashboard') }}" class="text-decoration-none">
                <div class="card card-petcare p-4 text-center h-100">
                    <div class="fs-1 mb-3">🛡️</div>
                    <h5 class="fw-bold text-dark">Panel admin</h5>
                    <p class="text-muted small mb-0">Resumen general</p>
                </div>
            </a>
        </div>
        <div class="col-md-4">
            <a href="{{ route('admin.usuarios.index') }}" class="text-decoration-none">
                <div class="card card-petcare p-4 text-center h-100">
                    <div class="fs-1 mb-3">👥</div>
                    <h5 class="fw-bold text-dark">Usuarios</h5>
                    <p class="text-muted small mb-0">Roles y estado</p>
                </div>
            </a>
        </div>
        <div class="col-md-4">
            <a href="{{ route('admin.veterinarios.index') }}" class="text-decoration-none">
                <div class="card card-petcare p-4 text-center h-100">
                    <div class="fs-1 mb-3">🩺</div>
                    <h5 class="fw-bold text-dark">Veterinarios</h5>
                    <p class="text-muted small mb-0">Asignar veterinaria</p>
                </div>
            </a>
        </div>
        <div class="col-md-4">
            <a href="{{ route('admin.veterinarias.index') }}" class="text-decoration-none">
                <div class="card card-petcare p-4 text-center h-100">
                    <div class="fs-1 mb-3">🏥</div>
                    <h5 class="fw-bold text-dark">Veterinarias</h5>
                    <p class="text-muted small mb-0">Agregar y editar</p>
                </div>
            </a>
        </div>
        <div class="col-md-4">
            <a href="{{ route('admin.mascotas.index') }}" class="text-decoration-none">
                <div class="card card-petcare p-4 text-center h-100">
                    <div class="fs-1 mb-3">🐾</div>
                    <h5 class="fw-bold text-dark">Mascotas</h5>
                    <p class="text-muted small mb-0">Administración</p>
                </div>
            </a>
        </div>
        @elseif ($rol === 'vet')
        <div class="col-md-4">
            <a href="{{ route('veterinario.index') }}" class="text-decoration-none">
                <div class="card card-petcare p-4 text-center h-100">
                    <div class="fs-1 mb-3">📅</div>
                    <h5 class="fw-bold text-dark">Agenda</h5>
                    <p class="text-muted small mb-0">Turnos pendientes</p>
                </div>
            </a>
        </div>
        <div class="col-md-4">
            <a href="{{ route('veterinario.buscar') }}" class="text-decoration-none">
                <div class="card card-petcare p-4 text-center h-100">
                    <div class="fs-1 mb-3">📂</div>
                    <h5 class="fw-bold text-dark">Mis pacientes</h5>
                    <p class="text-muted small mb-0">Historial clínico de cualquier mascota de PetCare</p>
                </div>
            </a>
        </div>
        <div class="col-md-4">
            <a href="{{ route('perfil.edit') }}" class="text-decoration-none">
                <div class="card card-petcare p-4 text-center h-100">
                    <div class="fs-1 mb-3">🕒</div>
                    <h5 class="fw-bold text-dark">Mi horario</h5>
                    <p class="text-muted small mb-0">Días y horas de atención</p>
                </div>
            </a>
        </div>
        <div class="col-md-4">
            <a href="/veterinarias" class="text-decoration-none">
                <div class="card card-petcare p-4 text-center h-100">
                    <div class="fs-1 mb-3">🏥</div>
                    <h5 class="fw-bold text-dark">Veterinarias</h5>
                    <p class="text-muted small mb-0">Directorio y mapa</p>
                </div>
            </a>
        </div>
        @else
        <div class="col-md-4">
            <a href="/mascotas" class="text-decoration-none">
                <div class="card card-petcare p-4 text-center h-100">
                    <div class="fs-1 mb-3">🐶</div>
                    <h5 class="fw-bold text-dark">Mis mascotas</h5>
                    <p class="text-muted small mb-0">Perfiles e historial</p>
                </div>
            </a>
        </div>
        <div class="col-md-4">
            <a href="/turnos" class="text-decoration-none">
                <div class="card card-petcare p-4 text-center h-100">
                    <div class="fs-1 mb-3">📅</div>
                    <h5 class="fw-bold text-dark">Turnos</h5>
                    <p class="text-muted small mb-0">Próximos y anteriores</p>
                </div>
            </a>
        </div>
        <div class="col-md-4">
            <a href="/veterinarias" class="text-decoration-none">
                <div class="card card-petcare p-4 text-center h-100">
                    <div class="fs-1 mb-3">🏥</div>
                    <h5 class="fw-bold text-dark">Veterinarias</h5>
                    <p class="text-muted small mb-0">Directorio y mapa</p>
                </div>
            </a>
        </div>
        @endif
        <div class="col-md-4">
            <a href="/foro" class="text-decoration-none">
                <div class="card card-petcare p-4 text-center h-100">
                    <div class="fs-1 mb-3">🗣️</div>
                    <h5 class="fw-bold text-dark">Foro</h5>
                    <p class="text-muted small mb-0">Consultas de la comunidad</p>
                </div>
            </a>
        </div>
    </div>

@endsection
