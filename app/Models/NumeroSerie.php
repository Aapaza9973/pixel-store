<?php

declare(strict_types=1);

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Número de serie de un producto.
 *
 * Estados canónicos: disponible, vendido, reservado, devuelto, defectuoso, baja.
 *
 * @property int $id
 * @property int $producto_id
 * @property string $numero_serie
 * @property string $estado
 * @property int|null $venta_id
 * @property int|null $cliente_id
 * @property string|null $costo_unitario
 * @property Carbon $fecha_ingreso
 * @property Carbon|null $fecha_venta
 * @property Carbon|null $garantia_hasta
 * @property int|null $ubicacion_id
 */
class NumeroSerie extends Model
{
    /** @use HasFactory<Factory<NumeroSerie>> */
    use HasFactory;

    /**
     * Estados canónicos del enum `enum_numero_serie_estado`.
     *
     * @var list<string>
     */
    public const ESTADOS = ['disponible', 'vendido', 'reservado', 'devuelto', 'defectuoso', 'baja'];

    protected $table = 'numeros_serie';

    protected $fillable = [
        'producto_id', 'numero_serie', 'estado', 'venta_id', 'cliente_id',
        'costo_unitario', 'fecha_ingreso', 'fecha_venta', 'garantia_hasta',
        'ubicacion_id', 'notas',
    ];

    protected $casts = [
        'costo_unitario' => 'decimal:2',
        'fecha_ingreso' => 'datetime',
        'fecha_venta' => 'datetime',
        'garantia_hasta' => 'date',
    ];

    /**
     * @return BelongsTo<Producto, $this>
     */
    public function producto(): BelongsTo
    {
        return $this->belongsTo(Producto::class);
    }

    /**
     * @return BelongsTo<Venta, $this>
     */
    public function venta(): BelongsTo
    {
        return $this->belongsTo(Venta::class, 'venta_id');
    }

    /**
     * @return BelongsTo<Cliente, $this>
     */
    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class);
    }

    /**
     * @return BelongsTo<Ubicacion, $this>
     */
    public function ubicacion(): BelongsTo
    {
        return $this->belongsTo(Ubicacion::class);
    }

    /**
     * @param  Builder<NumeroSerie>  $query
     * @return Builder<NumeroSerie>
     */
    public function scopeDisponibles(Builder $query): Builder
    {
        return $query->where('estado', 'disponible');
    }

    /**
     * Búsqueda por serie exacta, nombre o SKU del producto.
     */
    public function scopeBuscar($query, string $termino)
    {
        return $query->where(function ($query) use ($termino) {
            $query->where('numero_serie', 'ILIKE', "%{$termino}%")
                ->orWhereHas('producto', function ($producto) use ($termino) {
                    $producto->where('nombre', 'ILIKE', "%{$termino}%")
                        ->orWhere('sku', 'ILIKE', "%{$termino}%");
                });
        });
    }

    public function estaDisponible(): bool
    {
        return $this->estado === 'disponible';
    }
}
