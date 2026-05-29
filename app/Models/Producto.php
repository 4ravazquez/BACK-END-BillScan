<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Producto extends Model
{

    use HasFactory;

    protected $table = 'productos';
    protected $fillable = ['barcode', 'name', 'image', 'description', 'price'];

    public function albaranLineas()
    {
        return $this->hasMany(AlbaranLinea::class, 'producto_id');
    }

}
