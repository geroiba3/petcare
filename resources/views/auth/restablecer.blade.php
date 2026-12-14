@extends('layouts.app')

@section('content')
<div class="row justify-content-center">
    <div class="col-md-5">
        <div class="card card-petcare p-4">
            <div class="text-center mb-4">
                <h2 class="fw-bold text-petcare">🐾 PetCare</h2>
                <p class="text-muted">Elegí tu nueva contraseña</p>
            </div>

            @if ($errors->any())
                <div class="alert alert-danger">
                    @foreach ($errors->all() as $error)
                        <p class="mb-0">{{ $error }}</p>
                    @endforeach
                    @if ($errors->has('token'))
                        <p class="mb-0 mt-2"><a href="{{ route('password.olvide') }}">Pedir un enlace nuevo</a></p>
                    @endif
                </div>
            @endif

            <form method="POST" action="{{ route('password.restablecer.guardar') }}">
                @csrf
                <input type="hidden" name="token" value="{{ $token }}">
                <input type="hidden" name="email" value="{{ $email }}">
                <div class="mb-3">
                    <label class="form-label fw-medium">Nueva contraseña</label>
                    <input type="password" name="password" class="form-control" placeholder="Mínimo 8 caracteres" minlength="8" required>
                </div>
                <div class="mb-4">
                    <label class="form-label fw-medium">Repetí la contraseña</label>
                    <input type="password" name="password_confirmation" class="form-control" placeholder="Repetila" minlength="8" required>
                </div>
                <button type="submit" class="btn btn-petcare w-100">Guardar contraseña</button>
            </form>
        </div>
    </div>
</div>
@endsection
