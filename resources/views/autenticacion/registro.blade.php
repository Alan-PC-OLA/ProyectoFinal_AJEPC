@extends('layouts.app')

@section('titulo', 'Registro - Gestor de Proyectos')

@section('contenido')
<div class="tarjeta-auth">
    <div class="auth-encabezado">
        <span class="insignia estado-en_proceso">Nueva cuenta</span>
        <h1>Crear cuenta</h1>
        <p>Completa todos los campos para unirte al equipo.</p>
    </div>

    @if ($errors->any())
        <div class="alerta alerta-error">
            <strong>Por favor corrige los errores del formulario:</strong>
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form action="/registro" method="POST">
        @csrf

        <div class="campo-fila">
            <div class="campo-grupo">
                <label for="nombre">Nombre</label>
                <input
                    type="text"
                    id="nombre"
                    name="nombre"
                    value="{{ old('nombre') }}"
                    class="campo-control @error('nombre') campo-invalido @enderror"
                    minlength="2"
                    maxlength="100"
                    required
                >
                @error('nombre')
                    <span class="error-campo">{{ $message }}</span>
                @enderror
            </div>

            <div class="campo-grupo">
                <label for="apellido">Apellido</label>
                <input
                    type="text"
                    id="apellido"
                    name="apellido"
                    value="{{ old('apellido') }}"
                    class="campo-control @error('apellido') campo-invalido @enderror"
                    minlength="2"
                    maxlength="100"
                    required
                >
                @error('apellido')
                    <span class="error-campo">{{ $message }}</span>
                @enderror
            </div>
        </div>

        <div class="campo-grupo">
            <label for="correo">Correo electrónico</label>
            <input
                type="email"
                id="correo"
                name="correo"
                value="{{ old('correo') }}"
                class="campo-control @error('correo') campo-invalido @enderror"
                maxlength="150"
                required
            >
            @error('correo')
                <span class="error-campo">{{ $message }}</span>
            @enderror
        </div>

        <div class="campo-fila">
            <div class="campo-grupo">
                <label for="nombre_usuario">Nombre de usuario</label>
                <input
                    type="text"
                    id="nombre_usuario"
                    name="nombre_usuario"
                    value="{{ old('nombre_usuario') }}"
                    class="campo-control @error('nombre_usuario') campo-invalido @enderror"
                    minlength="3"
                    maxlength="60"
                    required
                >
                @error('nombre_usuario')
                    <span class="error-campo">{{ $message }}</span>
                @enderror
            </div>

            <div class="campo-grupo">
                <label for="telefono">Teléfono</label>
                <input
                    type="text"
                    id="telefono"
                    name="telefono"
                    value="{{ old('telefono') }}"
                    class="campo-control @error('telefono') campo-invalido @enderror"
                    minlength="7"
                    maxlength="20"
                    placeholder="Ej. 5512345678"
                    required
                >
                @error('telefono')
                    <span class="error-campo">{{ $message }}</span>
                @enderror
            </div>
        </div>

        <div class="campo-fila">
            <div class="campo-grupo">
                <label for="contrasena">Contraseña</label>
                <input
                    type="password"
                    id="contrasena"
                    name="contrasena"
                    class="campo-control @error('contrasena') campo-invalido @enderror"
                    minlength="6"
                    maxlength="100"
                    required
                >
                @error('contrasena')
                    <span class="error-campo">{{ $message }}</span>
                @enderror
            </div>

            <div class="campo-grupo">
                <label for="contrasena_confirmation">Confirmar contraseña</label>
                <input
                    type="password"
                    id="contrasena_confirmation"
                    name="contrasena_confirmation"
                    class="campo-control"
                    minlength="6"
                    maxlength="100"
                    required
                >
            </div>
        </div>

        <button type="submit" class="btn btn-primario btn-bloque">Registrarme</button>
    </form>

    <p style="text-align: center; margin: 18px 0 0; font-size: 0.92rem;">
        ¿Ya tienes cuenta? <a href="/login">Inicia sesión</a>
    </p>
</div>
@endsection
