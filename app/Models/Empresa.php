<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Empresa extends Model
{

    use HasFactory;

    protected $table = 'empresas';
    protected $fillable = ['name'];

    public function albaranes()
    {
        return $this->hasMany(Albaran::class);
    }

    public function users()
    {
        return $this->hasMany(User::class);
    }
}
