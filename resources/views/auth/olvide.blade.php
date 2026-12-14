@extends('layouts.app')

@section('content')
<div class="row justify-content-center">
    <div class="col-md-5">
        <div class="card card-petcare p-4">
            <div class="text-center mb-4">
                <h2 class="fw-bold text-petcare">🐾 PetCare</h2>
                <p class="text-muted">Recuperá tu contraseña</p>
            </div>

            @if (session('success'))
                <div class="alert alert-success">{{ session('success') }}</div>
            @endif
            @if ($errors->any())
                <div class="alert alert-danger">
                    @foreach ($errors->all() as $error)
                        <p class="mb-0">{{ $error }}</p>
                    @endforeach
                </div>
            @endif

            <form method="POST" action="{{ route('password.olvide.enviar') }}">
                @csrf
                <p class="text-muted small">Escribí el correo de tu cuenta y te enviamos un enlace para elegir una nueva contraseña.</p>
                <div class="mb-4">
                    <label class="form-label fw-medium">Email</label>
                    <input type="email" name="email" class="form-control" placeholder="tu@email.com" value="{{ old('email') }}" required>
                </div>
                <button type="submit" class="btn btn-petcare w-100">Enviar enlace</button>
            </form>

            <p class="text-center text-muted mt-4 mb-0">
                <a href="{{ route('login') }}" class="text-petcare fw-medium">Volver a iniciar sesión</a>
            </p>
        </div>
    </div>
</div>
@endsection
