<?php

declare(strict_types=1);

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Ingreso económico de una venta (HU-5.13.9).
 *
 * @property int $id
 * @property int $venta_id
 * @property int $user_id
 * @property string $monto
 * @property Carbon $fecha
 * @property string $tipo
 */
class Ingreso extends Model
{
    /** @use HasFactory<Factory<Ingreso>> */
    use HasFactory;

    protected $table = 'ingresos';

    protected $fillable = [
        'venta_id', 'user_id', 'monto', 'fecha', 'tipo',
    ];

    protected $casts = [
        'monto' => 'decimal:2',
        'fecha' => 'datetime',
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
}
