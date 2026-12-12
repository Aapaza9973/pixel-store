<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Pago de una venta (tabla canónica `pagos`).
 *
 * @property int $id
 * @property int $venta_id
 * @property string $monto
 * @property string $metodo Efectivo|Tarjeta|Transferencia|QR|Otro
 * @property string $estado Completado|Pendiente|Cancelado
 * @property string|null $referencia Referencia externa (checkout_id del proveedor)
 * @property string|null $proveedor Proveedor externo (pagosya); null si no pasó por pasarela
 * @property string|null $estado_externo Último estado informado por el proveedor
 */
class Pago extends Model
{
    /** @use HasFactory<Factory<Pago>> */
    use HasFactory;

    protected $table = 'pagos';

    protected $fillable = [
        'venta_id', 'monto', 'metodo', 'estado', 'referencia',
        'proveedor', 'estado_externo',
    ];

    protected $casts = [
        'monto' => 'decimal:2',
    ];

    /**
     * @return BelongsTo<Venta, $this>
     */
    public function venta(): BelongsTo
    {
        return $this->belongsTo(Venta::class, 'venta_id');
    }
}
