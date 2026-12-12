<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Tarifa de envío del checkout (T45).
 *
 * @property int $id
 * @property string $nombre
 * @property string $tipo
 * @property string $monto
 * @property string|null $monto_minimo
 * @property string|null $zona
 * @property bool $activo
 */
class TarifaEnvio extends Model
{
    /** @use HasFactory<Factory<TarifaEnvio>> */
    use HasFactory;

    public const FIJA = 'fija';

    public const ZONA = 'zona';

    public const GRATIS_DESDE = 'gratis_desde';

    public const TIPOS = [self::FIJA, self::ZONA, self::GRATIS_DESDE];

    protected $table = 'tarifas_envio';

    protected $fillable = [
        'nombre', 'tipo', 'monto', 'monto_minimo', 'zona', 'activo',
    ];

    protected $casts = [
        'monto' => 'decimal:2',
        'monto_minimo' => 'decimal:2',
        'activo' => 'boolean',
    ];

    public function scopeActivas($query)
    {
        return $query->where('activo', true);
    }

    /**
     * Costo para un subtotal: `gratis_desde` cobra 0 desde el mínimo; el resto
     * cobra siempre su monto.
     */
    public function costoPara(float $subtotal): float
    {
        if ($this->tipo === self::GRATIS_DESDE
            && $this->monto_minimo !== null
            && $subtotal >= (float) $this->monto_minimo) {
            return 0.0;
        }

        return (float) $this->monto;
    }

    public function etiquetaTipo(): string
    {
        return match ($this->tipo) {
            self::ZONA => 'Por zona',
            self::GRATIS_DESDE => 'Gratis desde monto',
            default => 'Fija',
        };
    }
}
