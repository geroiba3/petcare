@extends('layouts.app')

@section('content')

    <div class="d-flex align-items-center justify-content-between mb-4">
        <div class="d-flex align-items-center">
            <a href="{{ route('veterinario.buscar') }}" class="text-muted text-decoration-none me-3">← Volver a la búsqueda</a>
            <h2 class="fw-bold mb-0">Historial de {{ $mascota['nombre'] }}</h2>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('veterinario.registro.crear', ['userId' => $userId, 'mascotaId' => $mascotaId]) }}" class="btn btn-petcare">+ Agregar registro</a>
            <a href="{{ route('veterinario.historial.pdf', ['userId' => $userId, 'mascotaId' => $mascotaId]) }}" class="btn btn-outline-petcare">⬇ Exportar PDF</a>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    <div class="d-flex align-items-center gap-3 mb-4">
        @if(!empty($mascota['foto']))
            <img src="{{ $mascota['foto'] }}" class="rounded-circle" width="60" height="60" style="object-fit: cover;">
        @endif
        <p class="mb-0 text-muted">{{ ucfirst($mascota['especie']) }} — {{ $mascota['raza'] ?? '' }}</p>
    </div>

    @if(count($historial) === 0)
        <div class="card card-petcare p-5 text-center">
            <h4 class="fw-bold">Sin registros médicos</h4>
            <p class="text-muted mb-0">Esta mascota todavía no tiene historial cargado.</p>
        </div>
    @else
        <div class="row g-3">
            @foreach($historial as $id => $consulta)
                <div class="col-12">
                    <div class="card card-petcare p-4">
                        <span class="badge mb-2
                            @if($consulta['tipo'] === 'vacuna') bg-primary
                            @elseif($consulta['tipo'] === 'enfermedad') bg-danger
                            @elseif($consulta['tipo'] === 'tratamiento') bg-warning text-dark
                            @elseif($consulta['tipo'] === 'desparasitacion') bg-success
                            @else bg-secondary
                            @endif">
                            @if($consulta['tipo'] === 'vacuna') Vacuna
                            @elseif($consulta['tipo'] === 'enfermedad') Enfermedad
                            @elseif($consulta['tipo'] === 'tratamiento') Tratamiento
                            @elseif($consulta['tipo'] === 'desparasitacion') Desparasitación
                            @else Consulta
                            @endif
                        </span>
                        <h5 class="fw-bold mb-1">{{ $consulta['nombre'] }}</h5>
                        <p class="text-muted small mb-1">{{ $consulta['fecha'] }}</p>
                        @if(!empty($consulta['proximo_vencimiento']))
                            @php
                                $venc = \Carbon\Carbon::parse($consulta['proximo_vencimiento']);
                                $estaVencido = $venc->isPast();
                                $diasRestantes = abs($venc->diffInDays(now()));
                            @endphp
                            <p class="small mb-1
                                @if($estaVencido) text-danger fw-bold
                                @elseif($diasRestantes <= 30) text-warning fw-bold
                                @else text-muted
                                @endif">
                                 Próximo: {{ $consulta['proximo_vencimiento'] }}
                                @if($estaVencido)
                                    — <strong>VENCIDO</strong>
                                @elseif($diasRestantes <= 30)
                                    — Vence pronto
                                @endif
                            </p>
                        @endif
                        @if(!empty($consulta['editado_at']))
                            <p class="text-muted small fst-italic mb-1 d-flex align-items-center gap-2">
                                @if(!empty($consulta['editado_por']))
                                    @include('partials.vet-avatar', ['id' => $consulta['editado_por'], 'size' => 24])
                                @endif
                                <span>Editado por {{ $consulta['editado_por_nombre'] ?? 'un veterinario' }} el {{ $consulta['editado_at'] }}</span>
                            </p>
                        @endif
                        <div class="d-flex gap-2 mt-3">
                            <a href="{{ route('veterinario.historial.detalle', ['userId' => $userId, 'mascotaId' => $mascotaId, 'registroId' => $id]) }}" class="btn btn-outline-secondary btn-sm">Ver detalle</a>
                            <a href="{{ route('veterinario.registro.editar', ['userId' => $userId, 'mascotaId' => $mascotaId, 'registroId' => $id]) }}" class="btn btn-outline-petcare btn-sm">✏️ Editar</a>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
    @endif

@endsection