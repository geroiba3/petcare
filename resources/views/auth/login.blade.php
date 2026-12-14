@extends('layouts.app')

@section('content')
<div class="row justify-content-center">
    <div class="col-md-5">
        <div class="card card-petcare p-4">
            <div class="text-center mb-4">
                <h2 class="fw-bold text-petcare">🐾 PetCare</h2>
                <p class="text-muted">Iniciá sesión en tu cuenta</p>
            </div>

            @if (session('success'))
                <div class="alert alert-success">{{ session('success') }}</div>
            @endif

           <form method="POST" action="{{ route('login') }}">
                @csrf
                @if ($errors->any())
            <div class="alert alert-danger mb-3">
                @foreach ($errors->all() as $error)
            <p class="mb-0">{{ $error }}</p>
            @endforeach
            </div>
            @endif
                <div class="mb-3">
                    <label class="form-label fw-medium">Email</label>
                    <input type="email" name="email" class="form-control" placeholder="tu@email.com" required>
                </div>
                <div class="mb-4">
                    <label class="form-label fw-medium">Contraseña</label>
                    <input type="password" name="password" class="form-control" placeholder="••••••••" required>
                </div>
                <button type="submit" class="btn btn-petcare w-100">Iniciar sesión</button>
                <p class="text-center mt-3 mb-0"><a href="{{ route('password.olvide') }}" class="text-petcare small">¿Olvidaste tu contraseña?</a></p>
            </form>

            <p class="text-center text-muted mt-4">
                <div class="text-center my-3">
    <span class="text-muted">— o —</span>
</div>

<a href="/auth/google" class="btn btn-outline-dark w-100 d-flex align-items-center justify-content-center gap-2">
    <img src="https://www.google.com/favicon.ico" width="18" height="18">
    Continuar con Google
</a>
                ¿No tenés cuenta? <a href="/register" class="text-petcare fw-medium">Registrate</a>
            </p>
        </div>
    </div>
</div>
@endsection