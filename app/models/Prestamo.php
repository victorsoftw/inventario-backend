<?php

namespace app\models;

use Illuminate\Database\Eloquent\Model;

class Prestamo extends Model {
    protected $table = 'prestamos';
    public $timestamps = false; // Usa campos manuales

    protected $fillable = [
        'solicitante_id',
        'receptor_id',
        'estado',
        'motivo_rechazo',
        'fecha_aprobacion',
        'fecha_devolucion',
        'pdf_ruta',
        'registrado_por'
    ];

    // --- Relaciones ---
    public function solicitante() {
        return $this->belongsTo(Usuario::class, 'solicitante_id');
    }

    public function receptor() {
        return $this->belongsTo(Usuario::class, 'receptor_id');
    }

    public function registradoPor() {
        return $this->belongsTo(Usuario::class, 'registrado_por');
    }

    public function bienes() {
        return $this->belongsToMany(Bien::class, 'prestamo_bienes', 'prestamo_id', 'bien_id');
    }

    public function notificaciones() {
        return $this->hasMany(Notificacion::class, 'referencia_id')->where('tipo', 'LIKE', 'prestamo_%');
    }
}
