<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Historial extends Model
{
    protected $table = 'historiales';

    protected $fillable = [
        'proyecto_id',
        'usuario_id',
        'accion',
        'detalle',
    ];

    public function proyecto()
    {
        return $this->belongsTo(Proyecto::class, 'proyecto_id');
    }

    public function usuario()
    {
        return $this->belongsTo(Usuario::class, 'usuario_id');
    }

    public static function registrar($proyectoId, $usuarioId, string $accion, string $detalle): void
    {
        self::create([
            'proyecto_id' => $proyectoId,
            'usuario_id' => $usuarioId,
            'accion' => $accion,
            'detalle' => $detalle,
        ]);
    }
}
