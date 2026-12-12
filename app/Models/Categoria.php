<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $nombre
 * @property string $tipo
 * @property array<int, string>|null $atributos_aplicables
 * @property-read Collection<int, Producto> $productos
 */
class Categoria extends Model
{
    protected $table = 'categorias';

    protected $fillable = [
        'nombre',
        'tipo',
        'atributos_aplicables',
    ];

    protected $casts = [
        'atributos_aplicables' => 'array',
    ];

    /**
     * @return HasMany<Producto, $this>
     */
    public function productos(): HasMany
    {
        return $this->hasMany(Producto::class, 'categoria_id');
    }

    /**
     * @return HasMany<AtributoTecnico, $this>
     */
    public function atributos(): HasMany
    {
        return $this->hasMany(AtributoTecnico::class, 'categoria_id');
    }
}
