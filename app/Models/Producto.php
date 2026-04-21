<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Producto extends Model
{

protected $table = 'productos';
protected $fillable = ['barcode','name', 'image', 'description', 'price'];

public function albaranLineas(){
    return $this->belongsTo(AlbaranLinea::class, 'producto_id');
}

}
