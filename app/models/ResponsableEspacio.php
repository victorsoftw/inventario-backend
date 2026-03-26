<?php

namespace app\models;

use Illuminate\Database\Eloquent\Model;

class ResponsableEspacio extends Model {
    protected $table = 'responsables_espacio';
    public $timestamps = false;

    protected $fillable = [
        'usuario_id',
        'espacio_id',
        'rol_en_espacio',
        'fecha_inicio',
        'fecha_fin',
        'activo'
    ];

    protected $casts = [
        'activo' => 'boolean'
    ];

    public function usuario() {
        return $this->belongsTo(Usuario::class, 'usuario_id');
    }

    public function espacio() {
        return $this->belongsTo(Espacio::class, 'espacio_id');
    }
}
