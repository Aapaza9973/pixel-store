<?php

declare(strict_types=1);

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Cupón de descuento del catálogo (HU-S3-08).
 *
 * @property int $id
 * @property string $codigo
 * @property string $tipo
 * @property string $valor
 * @property string|null $monto_minimo
 * @property int|null $usos_maximos
 * @property int $usos
 * @property Carbon|null $vigente_desde
 * @property Carbon|null $vigente_hasta
 * @property bool $activo
 */
class Cupon extends Model
{
    /** @use HasFactory<Factory<Cupon>> */
    use HasFactory;

    public const PORCENTAJE = 'porcentaje';

    public const MONTO = 'monto';

    public const TIPOS = [self::PORCENTAJE, self::MONTO];

    protected $table = 'cupones';

    protected $fillable = [
        'codigo', 'tipo', 'valor', 'monto_minimo', 'usos_maximos', 'usos',
        'vigente_desde', 'vigente_hasta', 'activo',
    ];

    protected $casts = [
        'valor' => 'decimal:2',
        'monto_minimo' => 'decimal:2',
        'usos_maximos' => 'integer',
        'usos' => 'integer',
        'vigente_desde' => 'datetime',
        'vigente_hasta' => 'datetime',
        'activo' => 'boolean',
    ];

    /**
     * @return HasMany<Venta, $this>
     */
    public function ventas(): HasMany
    {
        return $this->hasMany(Venta::class);
    }

    public function scopeActivos($query)
    {
        return $query->where('activo', true);
    }

    public function scopeBuscar($query, string $termino)
    {
        return $query->where('codigo', 'ILIKE', "%{$termino}%");
    }

    public function estaVigente(?string $momento = null): bool
    {
        $ahora = $momento === null ? now() : \Illuminate\Support\Carbon::parse($momento);

        if (! $this->activo) {
            return false;
        }

        if ($this->vigente_desde !== null && $ahora->lt($this->vigente_desde)) {
            return false;
        }

        if ($this->vigente_hasta !== null && $ahora->gt($this->vigente_hasta)) {
            return false;
        }

        return ! $this->estaAgotado();
    }

    public function estaAgotado(): bool
    {
        return $this->usos_maximos !== null && $this->usos >= $this->usos_maximos;
    }

    /**
     * Descuento en bolivianos para un subtotal, sin validar reglas de negocio.
     */
    public function descuentoPara(float $subtotal): float
    {
        $bruto = $this->tipo === self::PORCENTAJE
            ? $subtotal * ((float) $this->valor / 100)
            : (float) $this->valor;

        return round(min($bruto, $subtotal), 2);
    }

    public function etiquetaValor(): string
    {
        return $this->tipo === self::PORCENTAJE
            ? rtrim(rtrim(number_format((float) $this->valor, 2, '.', ''), '0'), '.').' %'
            : 'Bs '.number_format((float) $this->valor, 2, ',', '.');
    }
}
