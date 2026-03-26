<?php

namespace app\models;

use Illuminate\Database\Eloquent\Model;

class Espacio extends Model {
    protected $table = 'espacios';
    public $timestamps = false;

    protected $fillable = [
        'edificio_id',
        'nombre',
        'clave',
        'tipo',
        'capacidad',
        'descripcion',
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
                    ->where('activo', true); // Solo listamos los vigentes de primera vista
    }
    
    // Relación que trae a los usuarios mismos mediante la tabla pivote de responsables
    public function usuariosResponsables() {
        return $this->belongsToMany(Usuario::class, 'responsables_espacio', 'espacio_id', 'usuario_id')
                    ->withPivot(['rol_en_espacio', 'fecha_inicio', 'fecha_fin', 'activo'])
                    ->wherePivot('activo', true);
    }
}
