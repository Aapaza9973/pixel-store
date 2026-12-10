<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Valor de un atributo técnico para un producto.
 *
 * Un solo registro guarda el valor en la columna que corresponde a su tipo:
 * `valor_string`, `valor_integer`, `valor_decimal`, `valor_boolean` o
 * `valor_enum_id`. Las demás quedan en null.
 *
 * @property int $id
 * @property int $producto_id
 * @property int $atributo_id
 * @property string|null $valor_string
 * @property int|null $valor_integer
 * @property string|null $valor_decimal
 * @property bool|null $valor_boolean
 * @property int|null $valor_enum_id
 * @property-read Producto|null $producto
 * @property-read AtributoTecnico|null $atributo
 * @property-read ValorAtributo|null $valorEnum
 * @property-read mixed $valor
 * @property-read string $valor_legible
 */
class ProductoAtributo extends Model
{
    protected $table = 'producto_atributos';

    protected $fillable = [
        'producto_id',
        'atributo_id',
        'valor_string',
        'valor_integer',
        'valor_decimal',
        'valor_boolean',
        'valor_enum_id',
    ];

    protected $casts = [
        'valor_integer' => 'integer',
        'valor_decimal' => 'decimal:2',
        'valor_boolean' => 'boolean',
    ];

    /**
     * @return BelongsTo<Producto, $this>
     */
    public function producto(): BelongsTo
    {
        return $this->belongsTo(Producto::class, 'producto_id');
    }

    /**
     * @return BelongsTo<AtributoTecnico, $this>
     */
    public function atributo(): BelongsTo
    {
        return $this->belongsTo(AtributoTecnico::class, 'atributo_id');
    }

    /**
     * @return BelongsTo<ValorAtributo, $this>
     */
    public function valorEnum(): BelongsTo
    {
        return $this->belongsTo(ValorAtributo::class, 'valor_enum_id');
    }

    /**
     * Valor crudo según el tipo de dato del atributo.
     */
    public function getValorAttribute(): mixed
    {
        return match ($this->atributo?->tipo_dato) {
            'string' => $this->valor_string,
            'integer' => $this->valor_integer,
            'decimal' => $this->valor_decimal,
            'boolean' => $this->valor_boolean,
            'enum' => $this->valorEnum?->valor,
            default => null,
        };
    }

    /**
     * Valor formateado para mostrar en la interfaz.
     */
    public function getValorLegibleAttribute(): string
    {
        if ($this->atributo?->tipo_dato === 'boolean') {
            return match ($this->valor_boolean) {
                true => 'Sí',
                false => 'No',
                default => '—',
            };
        }

        $valor = $this->valor;

        return ($valor === null || $valor === '') ? '—' : (string) $valor;
    }
}
