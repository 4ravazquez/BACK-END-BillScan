<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Albaran extends Model
{
    protected $table = 'albaranes';

    protected $fillable =['billNumber', 'date', 'empresa_id', 'user_id'];

    public function lineas(){
    return $this->hasMany(AlbaranLinea::class, 'albaran_id');
    }

    public function empresa(){
        return $this->belongsTo(Empresa::class);
    }

    public function user(){
        return $this->belongsTo(User::class);
    }

}
