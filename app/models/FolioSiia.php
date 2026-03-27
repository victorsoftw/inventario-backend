<?php

namespace app\models;

use Illuminate\Database\Eloquent\Model;

class FolioSiia extends Model {
    protected $table = 'folios_siia';
    public $timestamps = false;
    
    protected $fillable = ['folio', 'activo'];
}
