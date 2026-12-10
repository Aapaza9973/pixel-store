<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Cantidad de un producto en una ubicación.
 *
 * @property int $id
 * @property int $producto_id
 * @property int $ubicacion_id
 * @property int $cantidad
 * @property-read Producto|null $producto
 * @property-read Ubicacion|null $ubicacion
 */
class StockUbicacion extends Model
{
    protected $table = 'stock_ubicacion';

    protected $fillable = [
        'producto_id',
        'ubicacion_id',
        'cantidad',
    ];

    protected $casts = [
        'cantidad' => 'integer',
    ];

    /**
     * @return BelongsTo<Producto, $this>
     */
    public function producto(): BelongsTo
    {
        return $this->belongsTo(Producto::class);
    }

    /**
     * @return BelongsTo<Ubicacion, $this>
     */
    public function ubicacion(): BelongsTo
    {
        return $this->belongsTo(Ubicacion::class);
    }
}
