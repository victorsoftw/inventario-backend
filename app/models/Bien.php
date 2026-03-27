<?php

namespace app\models;

use Illuminate\Database\Eloquent\Model;

class Bien extends Model {
    protected $table = 'bienes';
    
    const CREATED_AT = 'creado_en';
    const UPDATED_AT = 'actualizado_en';

    protected $fillable = [
        'num_inventario', 'serie_codigo', 'familia_codigo', 'articulo_codigo', 
        'num_inventario_interno', 'articulo_id', 'descripcion', 'marca_id', 
        'modelo_id', 'num_serie', 'costo', 'num_factura', 'tipo_bien_id',
        'estado', 'estado_fisico_oficial', 'espacio_id', 'edificio_id', 
        'responsable_id', 'imagen_ruta', 'nfc_uid', 'qr_codigo', 
        'folio_siia_id', 'num_resguardo', 'activo', 'dado_de_baja', 'registrado_por'
    ];

    public function articulo() { return $this->belongsTo(Articulo::class, 'articulo_id'); }
    public function marca() { return $this->belongsTo(Marca::class, 'marca_id'); }
    public function modelo() { return $this->belongsTo(Modelo::class, 'modelo_id'); }
    public function tipoBien() { return $this->belongsTo(TipoBien::class, 'tipo_bien_id'); }
    
    // Asumimos que los modelos de Estructura Física (Espacio, Edificio) fueron creados en el Módulo 4
    public function espacio() { return $this->belongsTo(Espacio::class, 'espacio_id'); }
    public function edificio() { return $this->belongsTo(Edificio::class, 'edificio_id'); }
    
    public function responsable() { return $this->belongsTo(Usuario::class, 'responsable_id'); }
    public function registradoPor() { return $this->belongsTo(Usuario::class, 'registrado_por'); }
    public function folioSiia() { return $this->belongsTo(FolioSiia::class, 'folio_siia_id'); }
}
