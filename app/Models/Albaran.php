<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Albaran extends Model
{
  use HasFactory;

  protected $table = 'albaranes';

  protected $fillable = ['bill_number', 'date', 'empresa_id', 'user_id', 'total'];

  public function computeTotal()
  {
    $total = $this->lineas()->sum('importe');

    $this->update([
      'total' => $total
    ]); // Así guarda solo el total

    /* $this->total = $total;

    $this->save(); */

    return $total;
  }

  public function lineas()
  {
    return $this->hasMany(AlbaranLinea::class, 'albaran_id');
  }

  public function empresa()
  {
    return $this->belongsTo(Empresa::class);
  }

  public function user()
  {
    return $this->belongsTo(User::class);
  }

}
