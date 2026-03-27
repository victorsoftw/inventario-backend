<?php

namespace app\models;

use Illuminate\Database\Eloquent\Model;

class Prestamo extends Model {
    protected $table = 'prestamos';
    public $timestamps = false;

    protected $fillable = [
        'folio',
        'tipo_prestamo',
        'solicitante_id',
        'receptor_id',
        'autorizado_por_id',
        'espacio_origen_id',
        'espacio_destino_id',
        'edificio_destino_id',
        'destino_externo',
        'destino_descripcion',
        'responsable_externo',
        'descripcion_bienes',
        'lugar_entrega',
        'fecha_solicitud',
        'fecha_prestamo',
        'fecha_devolucion_est',
        'fecha_devolucion_real',
        'estado',
        'pdf_generado',
        'pdf_ruta',
        'observaciones'
    ];

    protected $casts = [
        'destino_externo' => 'boolean',
        'pdf_generado'    => 'boolean',
    ];

    // --- Relaciones ---

    public function solicitante() {
        return $this->belongsTo(Usuario::class, 'solicitante_id');
    }

    public function receptor() {
        return $this->belongsTo(Usuario::class, 'receptor_id');
    }

    public function autorizadoPor() {
        return $this->belongsTo(Usuario::class, 'autorizado_por_id');
    }

    public function espacioOrigen() {
        return $this->belongsTo(Espacio::class, 'espacio_origen_id');
    }

    public function espacioDestino() {
        return $this->belongsTo(Espacio::class, 'espacio_destino_id');
    }

    public function bienes() {
        return $this->hasMany(PrestamoBien::class, 'prestamo_id');
    }

    public function notificaciones() {
        return $this->hasMany(Notificacion::class, 'prestamo_id');
    }
}
