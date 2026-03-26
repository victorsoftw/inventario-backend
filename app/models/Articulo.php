<?php

namespace app\models;

use Illuminate\Database\Eloquent\Model;

class Articulo extends Model {
    protected $table = 'catalogo_articulos';
    public $timestamps = false;
    
    protected $fillable = [
        'familia_id', 'codigo', 'nombre', 'tipo_bien_id', 
        'precio', 'num_factura', 'imagen_ruta'
    ];

    public function familia() {
        return $this->belongsTo(Familia::class, 'familia_id');
    }

    public function tipoBien() {
        return $this->belongsTo(TipoBien::class, 'tipo_bien_id');
    }
}
