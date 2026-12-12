<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Comprobante de transferencia que sube el comprador (HU-S3-02, plan B).
 *
 * @property int $id
 * @property int $venta_id
 * @property string $archivo ruta relativa en el disco privado
 * @property string|null $nombre_original
 * @property string|null $mime
 * @property int|null $tamano bytes
 * @property string $estado Pendiente|Aprobado|Rechazado
 * @property int|null $aprobado_por
 * @property Carbon|null $aprobado_en
 * @property string|null $motivo
 */
class ComprobantePago extends Model
{
    public const PENDIENTE = 'Pendiente';

    public const APROBADO = 'Aprobado';

    public const RECHAZADO = 'Rechazado';

    public const ESTADOS = [self::PENDIENTE, self::APROBADO, self::RECHAZADO];

    protected $table = 'comprobantes_pago';

    protected $fillable = [
        'venta_id', 'archivo', 'nombre_original', 'mime', 'tamano',
        'estado', 'aprobado_por', 'aprobado_en', 'motivo',
    ];

    protected $casts = [
        'tamano' => 'integer',
        'aprobado_en' => 'datetime',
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
    public function aprobador(): BelongsTo
    {
        return $this->belongsTo(User::class, 'aprobado_por');
    }

    /**
     * @param  Builder<ComprobantePago>  $query
     * @return Builder<ComprobantePago>
     */
    public function scopePendientes(Builder $query): Builder
    {
        return $query->where('estado', self::PENDIENTE);
    }

    public function estaPendiente(): bool
    {
        return $this->estado === self::PENDIENTE;
    }

    public function estaAprobado(): bool
    {
        return $this->estado === self::APROBADO;
    }
}
