<?php

namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class Usuario extends Authenticatable
{
    use Notifiable;

    protected $table = 'usuarios';

    protected $authPasswordName = 'contrasena';

    protected $fillable = [
        'nombre',
        'apellido',
        'correo',
        'nombre_usuario',
        'telefono',
        'contrasena',
    ];

    protected $casts = [
        'es_admin' => 'boolean',
        'esta_restringido' => 'boolean',
    ];

    protected $hidden = [
        'contrasena',
        'remember_token',
    ];

    public function esSuperUsuario(): bool
    {
        return (bool) $this->es_admin;
    }

    public function tieneAccesoActivo(): bool
    {
        return ! (bool) $this->esta_restringido;
    }

    public function proyectosEncargados()
    {
        return $this->hasMany(Proyecto::class, 'encargado_id');
    }

    public function proyectosColaborando()
    {
        return $this->belongsToMany(Proyecto::class, 'proyecto_usuario', 'usuario_id', 'proyecto_id')
            ->withTimestamps();
    }

    public function tareasAsignadas()
    {
        return $this->hasMany(Tarea::class, 'encargado_id');
    }

    public function historiales()
    {
        return $this->hasMany(Historial::class, 'usuario_id');
    }

    public function nombreCompleto(): string
    {
        return trim("{$this->nombre} {$this->apellido}");
    }

    public function iniciales(): string
    {
        $letraNombre = mb_substr($this->nombre, 0, 1);
        $letraApellido = mb_substr($this->apellido, 0, 1);

        return mb_strtoupper($letraNombre . $letraApellido);
    }
}
