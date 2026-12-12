<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Producto extends Model
{
    protected $table = 'productos';

    protected $guarded = [];

    public function categoria()
    {
        return $this->belongsTo(Categoria::class);
    }
}