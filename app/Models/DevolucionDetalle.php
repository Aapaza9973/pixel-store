<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Línea de devolución (antes tabla `devoluciones`).
 *
 * @property int $id
 * @property int|null $devolucion_id
 * @property int|null $venta_detalle_id
 * @property int $venta_id
 * @property int $producto_id
 * @property int|null $numero_serie_id
 * @property int $cantidad
 * @property string $motivo
 * @property string $estado
 * @property string|null $monto Monto devuelto por esta línea
 */
class DevolucionDetalle extends Model
{
    /** @use HasFactory<Factory<DevolucionDetalle>> */
    use HasFactory;

    protected $table = 'devolucion_detalles';

    protected $fillable = [
        'devolucion_id', 'venta_detalle_id', 'venta_id', 'producto_id', 'numero_serie_id',
        'cantidad', 'motivo', 'estado', 'monto', 'user_id',
    ];

    protected $casts = [
        'cantidad' => 'integer',
        'monto' => 'decimal:2',
    ];

    /**
     * @return BelongsTo<Devolucion, $this>
     */
    public function devolucion(): BelongsTo
    {
        return $this->belongsTo(Devolucion::class, 'devolucion_id');
    }

    /**
     * @return BelongsTo<DetalleVenta, $this>
     */
    public function ventaDetalle(): BelongsTo
    {
        return $this->belongsTo(DetalleVenta::class, 'venta_detalle_id');
    }

    /**
     * @return BelongsTo<Venta, $this>
     */
    public function venta(): BelongsTo
    {
        return $this->belongsTo(Venta::class, 'venta_id');
    }

    /**
     * @return BelongsTo<Producto, $this>
     */
    public function producto(): BelongsTo
    {
        return $this->belongsTo(Producto::class);
    }

    /**
     * @return BelongsTo<NumeroSerie, $this>
     */
    public function numeroSerie(): BelongsTo
    {
        return $this->belongsTo(NumeroSerie::class, 'numero_serie_id');
    }
}
