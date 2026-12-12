<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Lugar físico donde vive el stock.
 *
 * @property int $id
 * @property string $nombre
 * @property string $tipo tienda|almacen|sububicacion
 * @property string|null $direccion
 * @property string|null $pasillo
 * @property string|null $estante
 * @property string|null $anaquel
 * @property bool $activa
 * @property-read string $nombre_completo
 * @property-read Collection<int, StockUbicacion> $stockUbicaciones
 */
class Ubicacion extends Model
{
    protected $table = 'ubicaciones';

    protected $fillable = [
        'nombre',
        'tipo',
        'direccion',
        'pasillo',
        'estante',
        'anaquel',
        'activa',
    ];

    protected $casts = [
        'activa' => 'boolean',
    ];

    /**
     * @return HasMany<StockUbicacion, $this>
     */
    public function stockUbicaciones(): HasMany
    {
        return $this->hasMany(StockUbicacion::class);
    }

    public function estaActiva(): bool
    {
        return (bool) $this->activa;
    }

    /**
     * Nombre legible compuesto: nombre + pasillo + estante + anaquel.
     * Ej: "Tienda · Pasillo A · Estante 1".
     */
    public function getNombreCompletoAttribute(): string
    {
        $partes = [$this->nombre, $this->pasillo, $this->estante, $this->anaquel];

        $partes = array_filter($partes, static fn (?string $valor): bool => $valor !== null && $valor !== '');

        return implode(' · ', $partes);
    }

    /**
     * Ubicaciones que representan una subdivisión física concreta.
     *
     * @param  Builder<Ubicacion>  $query
     * @return Builder<Ubicacion>
     */
    public function scopeSububicaciones(Builder $query): Builder
    {
        return $query->where(function (Builder $q) {
            $q->whereNotNull('pasillo')
                ->orWhereNotNull('estante')
                ->orWhereNotNull('anaquel');
        });
    }
}
