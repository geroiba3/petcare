@extends('layouts.app')

@section('content')

@php $editando = isset($registro); @endphp

<div class="row justify-content-center">
    <div class="col-md-7">

        <div class="d-flex align-items-center gap-3 mb-4">
            <a href="{{ route('veterinario.historial', ['userId' => $userId, 'mascotaId' => $mascotaId]) }}" class="btn btn-outline-secondary btn-sm rounded-circle" style="width: 38px; height: 38px;" title="Volver">←</a>
            <div>
                <h2 class="fw-bold mb-0">{{ $editando ? 'Editar registro' : 'Agregar registro' }}</h2>
                <p class="text-muted mb-0 small">Historial médico de {{ $mascota['nombre'] }}</p>
            </div>
        </div>

        <div class="card card-petcare p-4">
            <form method="POST" action="{{ $editando
                    ? route('veterinario.registro.actualizar', ['userId' => $userId, 'mascotaId' => $mascotaId, 'registroId' => $registroId])
                    : route('veterinario.registro.guardar', ['userId' => $userId, 'mascotaId' => $mascotaId]) }}">
                @csrf
                @if($editando)
                    @method('PUT')
                    <div class="alert alert-warning small">Al guardar, queda registrado que este registro fue editado por vos, con la fecha y hora.</div>
                @endif

                @if ($errors->any())
                    <div class="alert alert-danger mb-3">
                        @foreach ($errors->all() as $error)
                            <p class="mb-0">{{ $error }}</p>
                        @endforeach
                    </div>
                @endif

                <div class="mb-4">
                    <label class="form-label fw-medium mb-2">Tipo de registro</label>
                    <div class="d-flex flex-wrap gap-2">
                        @php
                            $tipos = [
                                'vacuna' => 'Vacuna',
                                'consulta' => 'Consulta general',
                                'tratamiento' => 'Tratamiento',
                                'desparasitacion' => 'Desparasitación',
                                'enfermedad' => 'Enfermedad',
                            ];
                        @endphp
                        @foreach ($tipos as $valor => $label)
                            <input type="radio" class="btn-check" name="tipo" id="tipo-{{ $valor }}" value="{{ $valor }}"
                                   {{ old('tipo', $registro['tipo'] ?? null) === $valor ? 'checked' : '' }} required>
                            <label class="btn btn-outline-secondary rounded-pill px-3 py-2" for="tipo-{{ $valor }}">{{ $label }}</label>
                        @endforeach
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-medium">Nombre</label>
                    <input type="text" name="nombre" class="form-control" maxlength="255" value="{{ old('nombre', $registro['nombre'] ?? '') }}"
                           placeholder="Ej.: Antirrábica, control anual..." required>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-medium">Fecha</label>
                    <input type="date" name="fecha" class="form-control" max="{{ now()->toDateString() }}"
                           value="{{ old('fecha', $registro['fecha'] ?? now()->toDateString()) }}" required>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-medium">Próximo vencimiento <span class="text-muted small fw-normal">(opcional — para vacunas y desparasitaciones)</span></label>
                    <input type="date" name="proximo_vencimiento" class="form-control" value="{{ old('proximo_vencimiento', $registro['proximo_vencimiento'] ?? '') }}">
                </div>

                <div class="mb-4">
                    <label class="form-label fw-medium">Descripción / notas <span class="text-muted small fw-normal">(opcional)</span></label>
                    <textarea name="descripcion" class="form-control" rows="4" maxlength="500"
                              placeholder="Detalles, dosis, indicaciones...">{{ old('descripcion', $registro['descripcion'] ?? '') }}</textarea>
                </div>

                <button type="submit" class="btn btn-petcare w-100 py-2 fw-bold">{{ $editando ? 'Guardar cambios' : 'Guardar registro' }}</button>
            </form>
        </div>

    </div>
</div>

<style>
    .btn-check:checked + .btn-outline-secondary {
        background: #F97316;
        border-color: #F97316;
        color: #fff;
    }
</style>

@endsection
