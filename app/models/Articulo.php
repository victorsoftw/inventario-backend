<?php

namespace app\models;

use Illuminate\Database\Eloquent\Model;
use app\models\BaseModel;

class Articulo extends BaseModel {
    protected $table = 'catalogo_articulos';
    public $timestamps = false;

    // catalogo_articulos NO tiene columna 'activo' ni 'timestamps'
    protected $fillable = [
        'familia_id',
        'codigo',
        'nombre',
        'tipo_bien_id',
        'precio',
        'num_factura',
        'imagen_ruta'
        // 'activo' NO existe en esta tabla
    ];

    public function familia() {
        return $this->belongsTo(Familia::class, 'familia_id');
    }

    public function tipoBien() {
        // catalogo_articulos en v4.0 ya no tiene tipo_bien_id directo;
        // se hereda por la familia. Se deja por compatibilidad si existe el campo.
        return $this->belongsTo(TipoBien::class, 'tipo_bien_id');
    }
}
