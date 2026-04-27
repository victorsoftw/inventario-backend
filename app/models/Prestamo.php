<?php

namespace app\models;

use Illuminate\Database\Eloquent\Model;
use app\models\BaseModel;

class Prestamo extends BaseModel {
    protected $table = 'prestamos';
    public $timestamps = false; // Usa campos manuales

    protected $fillable = [
        'folio',
        'tipo_prestamo',
        'motivo_movimiento',
        'solicitante_id',
        'receptor_id',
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
        'pdf_generado'    => 'boolean'
    ];

    // --- Relaciones ---
    public function solicitante() {
        return $this->belongsTo(Usuario::class, 'solicitante_id');
    }

    public function receptor() {
        return $this->belongsTo(Usuario::class, 'receptor_id');
    }

    public function espacioOrigen() {
        return $this->belongsTo(Espacio::class, 'espacio_origen_id');
    }

    public function espacioDestino() {
        return $this->belongsTo(Espacio::class, 'espacio_destino_id');
    }

    public function edificioDestino() {
        return $this->belongsTo(Edificio::class, 'edificio_destino_id');
    }

    public function bienes() {
        return $this->belongsToMany(Bien::class, 'prestamo_bienes', 'prestamo_id', 'bien_id')
                    ->withPivot('cantidad', 'condicion_salida', 'condicion_retorno', 'observaciones');
    }

    public function notificaciones() {
        return $this->hasMany(Notificacion::class, 'prestamo_id');
    }
}
