@extends('layouts.app')

@section('titulo', 'Iniciar sesión - Gestor de Proyectos')

@section('contenido')
<div class="tarjeta-auth">
    <div class="auth-encabezado">
        <span class="insignia estado-en_proceso">Gestor de Proyectos en Equipo</span>
        <h1>Iniciar sesión</h1>
        <p>Organiza tus proyectos, tareas y colaboradores estilo Trello.</p>
    </div>

    @if (session('exito'))
        <div class="alerta alerta-exito">{{ session('exito') }}</div>
    @endif

    @if ($errors->any())
        <div class="alerta alerta-error">{{ $errors->first() }}</div>
    @endif

    <form action="/login" method="POST">
        @csrf

        <div class="campo-grupo">
            <label for="acceso">Correo electrónico o nombre de usuario</label>
            <input
                type="text"
                id="acceso"
                name="acceso"
                value="{{ old('acceso') }}"
                class="campo-control @error('acceso') campo-invalido @enderror"
                placeholder="ejemplo@correo.com o usuario"
                required
                autofocus
            >
            @error('acceso')
                <span class="error-campo">{{ $message }}</span>
            @enderror
        </div>

        <div class="campo-grupo">
            <label for="contrasena">Contraseña</label>
            <input
                type="password"
                id="contrasena"
                name="contrasena"
                class="campo-control @error('contrasena') campo-invalido @enderror"
                placeholder="Mínimo 6 caracteres"
                minlength="6"
                required
            >
            @error('contrasena')
                <span class="error-campo">{{ $message }}</span>
            @enderror
        </div>

        <button type="submit" class="btn btn-primario btn-bloque">Entrar a la plataforma</button>
    </form>

    <p style="text-align: center; margin: 18px 0 0; font-size: 0.92rem;">
        ¿No tienes cuenta todavía? <a href="/registro">Regístrate aquí</a>
    </p>
</div>
@endsection
