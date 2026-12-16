@extends('layouts.app')

@section('content')

    <!-- Encabezado -->
    <div class="text-center py-4">
        <h1 class="title-main mb-3">Membresías</h1>
        <p class="text-muted fs-5">Gratis para los dueños de mascotas. Las veterinarias eligen el plan según su cantidad de profesionales.</p>
    </div>

    <!-- Dueños -->
    <div class="card card-petcare p-4 my-4 text-center">
        <h4 class="fw-bold mb-2">🐶 Dueños de mascotas</h4>
        <p class="display-6 fw-bold mb-2" style="color: var(--color-primary);">Gratis</p>
        <p class="text-muted mb-0">Registrá a tus mascotas, sacá turnos, consultá el historial médico y participá del foro, sin costo.</p>
    </div>

    <!-- Planes para veterinarias -->
    <h2 class="text-center fw-bold mt-5 mb-4">Planes para veterinarias</h2>
    <div class="row g-4">
        <div class="col-md-4">
            <div class="card card-petcare p-4 text-center h-100">
                <h5 class="fw-bold">Profesional</h5>
                <p class="text-muted">Para veterinarios independientes</p>
                <p class="display-6 fw-bold mb-0" style="color: var(--color-primary);">$ 25.000</p>
                <p class="text-muted small mb-3">por mes</p>
                <ul class="list-unstyled text-start text-muted mb-0">
                    <li class="mb-2">✔ 1 veterinario</li>
                    <li class="mb-2">✔ Agenda y turnos online</li>
                    <li class="mb-2">✔ Historial médico de pacientes</li>
                </ul>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card card-petcare p-4 text-center h-100 border-warning">
                <h5 class="fw-bold">Consultorio</h5>
                <p class="text-muted">Para consultorios con varios profesionales</p>
                <p class="display-6 fw-bold mb-0" style="color: var(--color-primary);">$ 50.000</p>
                <p class="text-muted small mb-3">por mes</p>
                <ul class="list-unstyled text-start text-muted mb-0">
                    <li class="mb-2">✔ Hasta 3 profesionales</li>
                    <li class="mb-2">✔ Agenda y turnos online</li>
                    <li class="mb-2">✔ Historial médico de pacientes</li>
                </ul>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card card-petcare p-4 text-center h-100">
                <h5 class="fw-bold">Clínica</h5>
                <p class="text-muted">Para clínicas con equipos más grandes</p>
                <p class="display-6 fw-bold mb-0" style="color: var(--color-primary);">$ 80.000</p>
                <p class="text-muted small mb-3">por mes</p>
                <ul class="list-unstyled text-start text-muted mb-0">
                    <li class="mb-2">✔ Hasta 8 a 10 profesionales</li>
                    <li class="mb-2">✔ Agenda y turnos online</li>
                    <li class="mb-2">✔ Historial médico de pacientes</li>
                </ul>
            </div>
        </div>
    </div>

    <p class="text-center text-muted small mt-4">
        Precios en pesos argentinos, sujetos a ajuste periódico por inflación. Durante el piloto, el uso es gratuito o bonificado.
    </p>

    <div class="text-center mt-4">
        <a href="mailto:petcareee2026@gmail.com?subject=Consulta%20por%20membres%C3%ADa%20para%20mi%20veterinaria" class="btn btn-petcare fs-5">Consultar por mi veterinaria</a>
    </div>

@endsection
