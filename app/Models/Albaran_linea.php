<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Albaran_linea extends Model
{
    protected $table = 'albaran_lineas';

    protected $fillable = [
        'producto_id',
        'quantity',
        'importe',
        'albaran_id'
    ];

    public function producto(){
        return $this->belongsTo(Producto::class, 'producto_id'); 
    }

    public function albaran(){
        return $this->belongsTo(Albaran::class, 'albaran_id');
    }
}
