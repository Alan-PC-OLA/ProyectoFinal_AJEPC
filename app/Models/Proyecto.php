<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;

class Proyecto extends Model
{
    protected $table = 'proyectos';

    protected $fillable = [
        'nombre',
        'descripcion',
        'estado',
        'encargado_id',
    ];

    public const ESTADOS = [
        'agendado' => 'Agendado',
        'en_proceso' => 'En proceso',
        'finalizado' => 'Finalizado',
    ];

    public function encargado()
    {
        return $this->belongsTo(Usuario::class, 'encargado_id');
    }

    public function colaboradores()
    {
        return $this->belongsToMany(Usuario::class, 'proyecto_usuario', 'proyecto_id', 'usuario_id')
            ->withTimestamps();
    }

    public function tareas()
    {
        return $this->hasMany(Tarea::class, 'proyecto_id');
    }

    public function historiales()
    {
        return $this->hasMany(Historial::class, 'proyecto_id')
            ->orderByDesc('created_at')
            ->orderByDesc('id');
    }

    public function esEncargado($usuarioId): bool
    {
        return (int) $this->encargado_id === (int) $usuarioId;
    }

    public function esMiembro($usuarioId): bool
    {
        return $this->esEncargado($usuarioId)
            || $this->colaboradores()->where('usuarios.id', $usuarioId)->exists();
    }

    public function tieneAcceso($usuarioId): bool
    {
        if ($this->esMiembro($usuarioId)) {
            return true;
        }

        return Usuario::where('id', $usuarioId)->where('es_admin', true)->exists();
    }

    public function puedeFinalizarse(): bool
    {
        return $this->tareas()->count() > 0
            && ! $this->tareas()->where('estado', '!=', 'finalizado')->exists();
    }

    public function miembros(): Collection
    {
        $encargado = $this->encargado;
        $colaboradores = $this->colaboradores;

        return collect([$encargado])
            ->filter()
            ->merge($colaboradores)
            ->unique('id')
            ->values();
    }

    public function etiquetaEstado(): string
    {
        return self::ESTADOS[$this->estado] ?? $this->estado;
    }
}
