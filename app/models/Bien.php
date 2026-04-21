<?php

namespace app\models;

use Illuminate\Database\Eloquent\Model;

class Bien extends Model {
    protected $table = 'bienes';
    public $timestamps = false; // Manejado por bbdd en creado_en y actualizado_en

    protected $fillable = [
        'num_inventario',
        'serie_codigo',
        'familia_codigo',
        'articulo_codigo',
        'num_inventario_interno',
        'articulo_id',
        'descripcion',
        'marca_id',
        'modelo_id',
        'num_serie',
        'costo',
        'num_factura',
        'tipo_bien_id',
        'estado',
        'estado_fisico_oficial',
        'espacio_id',
        'edificio_id',
        'responsable_id',
        'contexto_resguardo',    // <--- V4 Nuevo
        'folio_siia_id',         // <--- V7 Asociado al profesor/contexto
        'num_resguardo',         // Auto-Generado por DB Trigger
        'imagen_ruta',
        'nfc_uid',
        'qr_codigo',
        'codigo_barras',
        'activo',
        'dado_de_baja',
        'registrado_por'
    ];

    protected $casts = [
        'activo' => 'boolean',
        'dado_de_baja' => 'boolean',
        'costo' => 'float',
    ];

    public function articulo() {
        return $this->belongsTo(Articulo::class, 'articulo_id');
    }

    public function marca() {
        return $this->belongsTo(Marca::class, 'marca_id');
    }

    public function modelo() {
        return $this->belongsTo(Modelo::class, 'modelo_id');
    }

    public function tipoBien() {
        return $this->belongsTo(TipoBien::class, 'tipo_bien_id');
    }

    public function espacio() {
        return $this->belongsTo(Espacio::class, 'espacio_id');
    }

    public function edificio() {
        return $this->belongsTo(Edificio::class, 'edificio_id');
    }

    public function responsable() {
        return $this->belongsTo(Usuario::class, 'responsable_id');
    }
}
