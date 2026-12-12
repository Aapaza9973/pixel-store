<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Línea de orden de compra (tabla canónica `orden_compra_items`).
 *
 * @property int $id
 * @property int $orden_compra_id
 * @property int $producto_id
 * @property int $cantidad
 * @property string $precio_unitario
 * @property string $subtotal
 */
class OrdenCompraDetalle extends Model
{
    /** @use HasFactory<Factory<OrdenCompraDetalle>> */
    use HasFactory;

    protected $table = 'orden_compra_items';

    protected $fillable = [
        'orden_compra_id', 'producto_id', 'cantidad', 'precio_unitario', 'subtotal',
    ];

    protected $casts = [
        'cantidad' => 'integer',
        'precio_unitario' => 'decimal:2',
        'subtotal' => 'decimal:2',
    ];

    /**
     * Alias de `ordenCompra()` con el nombre que pide el contrato del Día 2.
     *
     * @return BelongsTo<OrdenCompra, $this>
     */
    public function orden(): BelongsTo
    {
        return $this->ordenCompra();
    }

    /**
     * @return BelongsTo<OrdenCompra, $this>
     */
    public function ordenCompra(): BelongsTo
    {
        return $this->belongsTo(OrdenCompra::class, 'orden_compra_id');
    }

    /**
     * @return BelongsTo<Producto, $this>
     */
    public function producto(): BelongsTo
    {
        return $this->belongsTo(Producto::class);
    }

    /**
     * @return HasMany<OrdenCompraRecepcionItem, $this>
     */
    public function recepcionItems(): HasMany
    {
        return $this->hasMany(OrdenCompraRecepcionItem::class, 'orden_compra_item_id');
    }
}
