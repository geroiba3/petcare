@extends('layouts.app')

@section('content')

    <div class="d-flex justify-content-between align-items-center mb-5">
        <div class="d-flex align-items-center">
            <a href="/dashboard" class="text-muted text-decoration-none me-3">← Volver</a>
            <h2 class="fw-bold mb-0">Mis turnos</h2>
        </div>
        <a href="/turnos/crear" class="btn btn-petcare">{{ auth()->user()->isVet() ? '+ Agendar turno' : '+ Sacar turno' }}</a>
    </div>

    @if(auth()->user()->isVet())
        <p class="text-muted small mb-4">Acá ves los turnos de tus propias mascotas. Los turnos que agendás para tus pacientes aparecen en tu agenda del Panel Veterinario.</p>
    @endif

    @if(session('success'))
        <div class="alert alert-success mb-4">{{ session('success') }}</div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger mb-4">{{ session('error') }}</div>
    @endif

    @if(count($turnos) === 0)
        <div class="card card-petcare p-5 text-center">
            <div class="fs-1 mb-3">📅</div>
            <h4 class="fw-bold">Todavía no tenés turnos</h4>
            <p class="text-muted">{{ auth()->user()->isVet() ? 'Agendá un turno para una mascota registrada en PetCare.' : 'Sacá tu primer turno para tu mascota.' }}</p>
            <div>
                <a href="/turnos/crear" class="btn btn-petcare">{{ auth()->user()->isVet() ? 'Agendar turno' : 'Sacar turno' }}</a>
            </div>
        </div>
    @else
        <div class="row g-4">
            @foreach($turnos as $id => $turno)
                @php
                    $completado = ($turno['estado'] ?? '') === 'completado';
                    $vencido = !$completado && \Carbon\Carbon::parse($turno['fecha'] . ' ' . $turno['hora'])->isPast();
                @endphp
                <div class="col-md-6">
                    <div class="card card-petcare p-4 h-100 d-flex flex-column">
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <h5 class="fw-bold mb-0">🐾 {{ $turno['mascota_nombre'] }}</h5>
                            @if($completado)
                                <span class="badge bg-success">Completado</span>
                            @elseif($vencido)
                                <span class="badge bg-secondary">Vencido</span>
                            @else
                                <span class="badge bg-warning text-white">{{ ucfirst($turno['estado']) }}</span>
                            @endif
                        </div>
                        <p class="text-muted mb-1">📅 {{ $turno['fecha'] }} - 🕐 {{ $turno['hora'] }}</p>
                        <p class="text-muted mb-3">{{ $turno['motivo'] }}</p>
                        <p class="text-muted mb-1">🏥 {{ $turno['veterinaria_nombre'] ?? 'Sin especificar' }}</p>
                        @if(!empty($turno['veterinaria_direccion']))
                            <p class="text-muted mb-1">📍 {{ $turno['veterinaria_direccion'] }}</p>
                        @endif
                        @if(!empty($turno['veterinaria_telefono']))
                            <p class="text-muted mb-1">📞 {{ $turno['veterinaria_telefono'] }}</p>
                        @endif
                        @if(!empty($turno['veterinario_nombre']))
                            <p class="text-muted mb-3 d-flex align-items-center gap-2">
                                @if(!empty($turno['veterinario_id']))
                                    @include('partials.vet-avatar', ['id' => $turno['veterinario_id'], 'size' => 32])
                                @else
                                    🩺
                                @endif
                                <span>Te atiende: {{ $turno['veterinario_nombre'] }}</span>
                            </p>
                        @endif
                        @if(!$completado && !$vencido)
                            <div class="mt-auto">
                            <div class="d-flex flex-wrap gap-2 mb-3">
                                <a href="{{ \App\Services\CalendarioTurno::googleUrl($turno) }}" target="_blank" rel="noopener" class="btn btn-outline-primary btn-sm">📅 Agregar a Google Calendar</a>
                                <a href="{{ route('turnos.calendario', $id) }}" class="btn btn-outline-secondary btn-sm">Descargar .ics</a>
                            </div>
                            <form method="POST" action="/turnos/{{ $id }}">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-outline-danger btn-sm">Cancelar turno</button>
                            </form>
                            </div>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    @endif

@endsection
