<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Tarea extends Model
{
    protected $table = 'tareas';

    protected $fillable = [
        'proyecto_id',
        'encargado_id',
        'nombre',
        'descripcion',
        'estado',
        'horas_estimadas',
        'horas_reales',
    ];

    public const ESTADOS = [
        'agendado' => 'Agendado',
        'en_proceso' => 'En proceso',
        'en_revision' => 'En revisión',
        'finalizado' => 'Finalizado',
    ];

    public function proyecto()
    {
        return $this->belongsTo(Proyecto::class, 'proyecto_id');
    }

    public function encargado()
    {
        return $this->belongsTo(Usuario::class, 'encargado_id');
    }

    public function etiquetaEstado(): string
    {
        return self::ESTADOS[$this->estado] ?? $this->estado;
    }

    public function diferenciaHoras(): ?float
    {
        if (is_null($this->horas_reales)) {
            return null;
        }

        return round((float) $this->horas_reales - (float) $this->horas_estimadas, 2);
    }
}
