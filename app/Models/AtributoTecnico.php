<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * @property int $id
 * @property string $nombre
 * @property string $tipo_dato
 * @property string|null $unidad
 * @property int|null $categoria_id
 * @property bool $es_filtrable
 * @property bool $es_comparable
 * @property-read Collection<int, ValorAtributo> $valoresPredefinidos
 */
class AtributoTecnico extends Model
{
    protected $table = 'atributos_tecnicos';

    protected $fillable = [
        'nombre',
        'tipo_dato',
        'unidad',
        'categoria_id',
        'es_filtrable',
        'es_comparable',
        'orden',
    ];

    protected $casts = [
        'es_filtrable' => 'boolean',
        'es_comparable' => 'boolean',
    ];

    /**
     * @return HasMany<ValorAtributo, $this>
     */
    public function valoresPredefinidos(): HasMany
    {
        return $this->hasMany(ValorAtributo::class, 'atributo_id');
    }
}
