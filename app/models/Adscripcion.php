<?php

namespace app\models;

use Illuminate\Database\Eloquent\Model;

class Adscripcion extends Model {
    // Nombre exacto de la tabla en base de datos
    protected $table = 'adscripciones';
    
    // Desactivamos los timestamps porque la BD usa `fecha_hora_registro`
    public $timestamps = false; 

    protected $fillable = [
        'clave',
        'descripcion',
        'adscripcion_padre_id',
        'nivel',
        'es_hoja',
        'activo'
    ];

    // Casts recomendados para que la API devuelva tipos corectos
    protected $casts = [
        'es_hoja' => 'boolean',
        'activo' => 'boolean',
        'nivel' => 'integer'
    ];

    // ============================================
    // RELACIONES RECURSIVAS
    // ============================================

    /**
     * Obtener el nodo padre en la jerarquía (Ej: De un departamento a su dirección)
     */
    public function padre() {
        return $this->belongsTo(self::class, 'adscripcion_padre_id');
    }

    /**
     * Obtener todos los nodos hijos bajo esta adscripción
     */
    public function hijos() {
        return $this->hasMany(self::class, 'adscripcion_padre_id');
    }
    
    /**
     * Edificios asignados a esta adscripción (solo relevante si es nivel 3 o 4)
     */
    public function edificios() {
        return $this->hasMany(Edificio::class, 'adscripcion_id');
    }
}
