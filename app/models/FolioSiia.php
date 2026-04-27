<?php

namespace app\models;

use Illuminate\Database\Eloquent\Model;
use app\models\BaseModel;

class FolioSiia extends BaseModel {
    protected $table = 'folios_siia';
    public $timestamps = false;

    protected $fillable = [
        'folio',
        'usuario_id',
        'contexto',
        'activo'
    ];

    protected $casts = [
        'activo' => 'boolean'
    ];

    public function usuario() {
        return $this->belongsTo(Usuario::class, 'usuario_id');
    }
}
