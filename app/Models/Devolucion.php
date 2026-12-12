<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Cabecera de devolución (idempotente por `operacion_id`).
 *
 * @property int $id
 * @property string $operacion_id
 * @property int $venta_id
 * @property int $user_id
 * @property string $motivo
 * @property string $estado procesada|anulada (5.15 agrega parcial|total)
 * @property string $total_devuelto
 */
class Devolucion extends Model
{
    /** @use HasFactory<Factory<Devolucion>> */
    use HasFactory;

    protected $table = 'devoluciones';

    protected $fillable = [
        'operacion_id', 'venta_id', 'user_id', 'motivo', 'estado', 'total_devuelto',
        'aprobada_por', 'aprobada_en', 'motivo_rechazo',
    ];

    protected $casts = [
        'total_devuelto' => 'decimal:2',
        'aprobada_en' => 'datetime',
    ];

    /**
     * @return BelongsTo<Venta, $this>
     */
    public function venta(): BelongsTo
    {
        return $this->belongsTo(Venta::class, 'venta_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * @return HasMany<DevolucionDetalle, $this>
     */
    public function detalles(): HasMany
    {
        return $this->hasMany(DevolucionDetalle::class, 'devolucion_id');
    }

    public function estaProcesada(): bool
    {
        return $this->estado === 'procesada';
    }

    public function estaAnulada(): bool
    {
        return $this->estado === 'anulada';
    }

    public function estaPendiente(): bool
    {
        return $this->estado === 'pendiente';
    }

    public function fueRechazada(): bool
    {
        return $this->estado === 'rechazada';
    }
}
