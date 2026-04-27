<?php

namespace app\models;

use Illuminate\Database\Eloquent\Model;
use app\models\BaseModel;

class Espacio extends BaseModel {
    protected $table = 'espacios';
    public $timestamps = false;

    protected $fillable = [
        'edificio_id',
        'nombre',
        'tipo',
        'capacidad',
        'activo'
    ];

    protected $casts = [
        'capacidad' => 'integer',
        'activo' => 'boolean'
    ];

    public function edificio() {
        return $this->belongsTo(Edificio::class, 'edificio_id');
    }

    public function responsables() {
        return $this->hasMany(ResponsableEspacio::class, 'espacio_id')
                    ->where('activo', true); 
    }
    
    // Relación que trae a los usuarios mismos mediante la tabla pivote de responsables
    // v4.0: rol_en_espacio fue eliminado de responsables_espacio
    public function usuariosResponsables() {
        return $this->belongsToMany(Usuario::class, 'responsables_espacio', 'espacio_id', 'usuario_id')
                    ->withPivot(['fecha_inicio', 'fecha_fin', 'activo'])
                    ->wherePivot('activo', true);
    }
}
