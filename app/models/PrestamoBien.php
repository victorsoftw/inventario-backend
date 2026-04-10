<?php

namespace app\models;

use Illuminate\Database\Eloquent\Model;

class PrestamoBien extends Model {
    protected $table = 'prestamo_bienes';
    public $timestamps = false;

    protected $fillable = [
        'prestamo_id',
        'bien_id'
    ];
}
