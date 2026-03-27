<?php

namespace app\models;

use Illuminate\Database\Eloquent\Model;

class PrestamoBien extends Model {
    protected $table = 'prestamo_bienes';
    public $timestamps = false;

    protected $fillable = [
        'prestamo_id',
        'bien_id',
        'cantidad',
        'condicion_salida',
        'condicion_retorno',
        'observaciones'
    ];

    public function prestamo() {
        return $this->belongsTo(Prestamo::class, 'prestamo_id');
    }

    // Falta el modelo Bien.php en esta fase, pero dejamos la relación lista para conectar con el trabajo del Dev B
    public function bien() {
        return $this->belongsTo(Bien::class, 'bien_id');
    }
}
