<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/**
 * Evento de webhook ya recibido (tabla `pago_eventos`).
 *
 * El UNIQUE `(proveedor, evento_id)` es lo que hace idempotente el reintento
 * del proveedor: el segundo POST choca contra la restricción y no vuelve a
 * acreditar el pedido.
 *
 * @property int $id
 * @property string $proveedor
 * @property string $evento_id
 * @property string|null $tipo
 * @property array<string, mixed>|null $payload
 * @property Carbon|null $procesado_at
 */
class PagoEvento extends Model
{
    protected $table = 'pago_eventos';

    protected $fillable = [
        'proveedor', 'evento_id', 'tipo', 'payload', 'procesado_at',
    ];

    protected $casts = [
        'payload' => 'array',
        'procesado_at' => 'datetime',
    ];
}
