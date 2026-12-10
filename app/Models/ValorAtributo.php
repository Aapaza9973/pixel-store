<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $atributo_id
 * @property string $valor
 * @property int $orden
 * @property-read AtributoTecnico|null $atributo
 */
class ValorAtributo extends Model
{
    protected $table = 'valores_atributo';

    protected $fillable = [
        'atributo_id',
        'valor',
        'orden',
    ];

    /**
     * @return BelongsTo<AtributoTecnico, $this>
     */
    public function atributo(): BelongsTo
    {
        return $this->belongsTo(AtributoTecnico::class, 'atributo_id');
    }
}
