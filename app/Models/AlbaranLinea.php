<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class AlbaranLinea extends Model
{
    use HasFactory;
    
    protected $table = 'albaran_lineas';

    protected $fillable = [
        'producto_id',
        'quantity',
        'importe',
        'albaran_id'
    ];

    protected $casts = [
        'importe' => 'decimal:2',
    ];

    public function producto(){
        return $this->belongsTo(Producto::class, 'producto_id'); 
    }

    public function albaran(){
        return $this->belongsTo(Albaran::class, 'albaran_id');
    }
}
