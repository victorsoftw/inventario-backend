<?php

namespace app\models;

use Illuminate\Database\Eloquent\Model;
use app\models\BaseModel;

class PrestamoBien extends BaseModel {
    protected $table = 'prestamo_bienes';
    public $timestamps = false;

    protected $fillable = [
        'prestamo_id',
        'bien_id'
    ];
}
