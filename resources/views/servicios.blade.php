@extends('layouts.app')

@section('content')

    <!-- Encabezado -->
    <div class="text-center py-4">
        <h1 class="title-main mb-3">Servicios</h1>
        <p class="text-muted fs-5">Todo lo que ofrece PetCare para dueños de mascotas y veterinarias, en la web y en la app móvil.</p>
    </div>

    <h2 class="fw-bold mt-4 mb-4">Para dueños de mascotas</h2>
    <div class="row g-4">
        <div class="col-md-4">
            <div class="card card-petcare p-4 text-center h-100">
                <div class="fs-1 mb-3">📅</div>
                <h5 class="fw-bold">Turnos online</h5>
                <p class="text-muted mb-0">Sacá turnos con tu veterinaria favorita sin llamar por teléfono y mirá los horarios disponibles.</p>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card card-petcare p-4 text-center h-100">
                <div class="fs-1 mb-3">📋</div>
                <h5 class="fw-bold">Historial médico</h5>
                <p class="text-muted mb-0">Consultá el historial completo de cada mascota: consultas, vacunas y tratamientos en un solo lugar.</p>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card card-petcare p-4 text-center h-100">
                <div class="fs-1 mb-3">🏥</div>
                <h5 class="fw-bold">Veterinarias</h5>
                <p class="text-muted mb-0">Encontrá veterinarias y sus horarios de atención.</p>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card card-petcare p-4 text-center h-100">
                <div class="fs-1 mb-3">🐶</div>
                <h5 class="fw-bold">Perfil de mascotas</h5>
                <p class="text-muted mb-0">Registrá a todas tus mascotas con sus datos y mantenelos al día.</p>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card card-petcare p-4 text-center h-100">
                <div class="fs-1 mb-3">💬</div>
                <h5 class="fw-bold">Foro de usuarios</h5>
                <p class="text-muted mb-0">Compartí dudas y experiencias con otros dueños en el foro por categorías.</p>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card card-petcare p-4 text-center h-100">
                <div class="fs-1 mb-3">📱</div>
                <h5 class="fw-bold">App móvil</h5>
                <p class="text-muted mb-0">Usá PetCare desde tu celular con la misma cuenta.</p>
            </div>
        </div>
    </div>

    <h2 class="fw-bold mt-5 mb-4">Para veterinarias</h2>
    <div class="row g-4">
        <div class="col-md-4">
            <div class="card card-petcare p-4 text-center h-100">
                <div class="fs-1 mb-3">🩺</div>
                <h5 class="fw-bold">Panel del veterinario</h5>
                <p class="text-muted mb-0">Gestioná los turnos del día, buscá pacientes y registrá cada consulta.</p>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card card-petcare p-4 text-center h-100">
                <div class="fs-1 mb-3">🗓️</div>
                <h5 class="fw-bold">Agenda y horarios</h5>
                <p class="text-muted mb-0">Definí tus horarios de atención y evitá turnos superpuestos.</p>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card card-petcare p-4 text-center h-100">
                <div class="fs-1 mb-3">🗂️</div>
                <h5 class="fw-bold">Historial de pacientes</h5>
                <p class="text-muted mb-0">Accedé al historial clínico de cualquier mascota de PetCare y sumá nuevos registros.</p>
            </div>
        </div>
    </div>

    <div class="text-center mt-5">
        <a href="/register" class="btn btn-petcare fs-5">Empezar ahora</a>
        <a href="/membresias" class="btn btn-outline-warning fs-5 ms-2">Ver membresías</a>
    </div>

@endsection
