<?php

namespace app\models;

use Illuminate\Database\Eloquent\Model;
use app\models\BaseModel;

class ProfesorIdentificador extends BaseModel {
    protected $table = 'profesor_identificadores';
    public $timestamps = false;

    protected $fillable = [
        'usuario_id',
        'contexto',
        'num_profesor',
        'adscripcion_id',
        'folio_siia_id',
        'activo'
    ];

    protected $casts = [
        'num_profesor' => 'integer',
        'activo' => 'boolean'
    ];

    public function usuario() {
        return $this->belongsTo(Usuario::class, 'usuario_id');
    }

    public function adscripcion() {
        return $this->belongsTo(Adscripcion::class, 'adscripcion_id');
    }

    public function folioSiia() {
        return $this->belongsTo(FolioSiia::class, 'folio_siia_id');
    }
}
