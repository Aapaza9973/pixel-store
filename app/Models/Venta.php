<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Venta (cabecera). La confirmación atómica vive en VentaService.
 *
 * @property int $id
 * @property string|null $operacion_id
 * @property \Carbon\Carbon $fecha
 * @property int|null $user_id null en pedidos web de invitados
 * @property int|null $cliente_id
 * @property string $total
 * @property string $descuento
 * @property string $descuento_porcentaje
 * @property int|null $autorizado_por
 * @property int $puntos_canjeados
 * @property string $estado
 * @property string $origen pos|web
 * @property int|null $cotizacion_id
 * @property string|null $token_confirmacion
 * @property \Carbon\Carbon|null $confirmado_en
 * @property \Carbon\Carbon|null $recordatorio_enviado_en
 * @property \Carbon\Carbon $created_at
 * @property \Carbon\Carbon $updated_at
 * @property-read Cliente|null $cliente
 * @property-read User|null $vendedor
 * @property-read Cupon|null $cupon
 * @property-read \Illuminate\Database\Eloquent\Collection<int, DetalleVenta> $detalles
 * @property-read \Illuminate\Database\Eloquent\Collection<int, Pago> $pagos
 * @property-read \Illuminate\Database\Eloquent\Collection<int, ComprobantePago> $comprobantes
 */
class Venta extends Model
{
    /** @use HasFactory<\Illuminate\Database\Eloquent\Factories\Factory<Venta>> */
    use HasFactory;

    protected $table = 'ventas';

    protected $fillable = [
        'operacion_id', 'fecha', 'user_id', 'cliente_id', 'total',
        'descuento', 'descuento_porcentaje', 'autorizado_por',
        'puntos_canjeados', 'estado', 'origen', 'cotizacion_id',
        'token_confirmacion', 'confirmado_en', 'recordatorio_enviado_en',
        'tipo_entrega', 'costo_envio', 'cupon_id', 'descuento_cupon',
        // HU-S3-07: atribución del pedido web.
        'utm_source', 'utm_medium', 'utm_campaign', 'utm_term', 'utm_content',
    ];

    protected $casts = [
        'fecha' => 'datetime',
        'total' => 'decimal:2',
        'descuento' => 'decimal:2',
        'descuento_porcentaje' => 'decimal:2',
        'puntos_canjeados' => 'integer',
        'confirmado_en' => 'datetime',
        'recordatorio_enviado_en' => 'datetime',
        'costo_envio' => 'decimal:2',
        'descuento_cupon' => 'decimal:2',
    ];

    /**
     * @return BelongsTo<Cliente, $this>
     */
    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class);
    }

    /**
     * @return BelongsTo<Cupon, $this>
     */
    public function cupon(): BelongsTo
    {
        return $this->belongsTo(Cupon::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function vendedor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function autorizador(): BelongsTo
    {
        return $this->belongsTo(User::class, 'autorizado_por');
    }

    /**
     * @return HasMany<DetalleVenta, $this>
     */
    public function detalles(): HasMany
    {
        return $this->hasMany(DetalleVenta::class, 'venta_id');
    }

    /**
     * @return HasMany<Pago, $this>
     */
    public function pagos(): HasMany
    {
        return $this->hasMany(Pago::class, 'venta_id');
    }

    /**
     * @return HasMany<ComprobantePago, $this>
     */
    public function comprobantes(): HasMany
    {
        return $this->hasMany(ComprobantePago::class, 'venta_id');
    }

    /**
     * @return HasMany<Devolucion, $this>
     */
    public function devoluciones(): HasMany
    {
        return $this->hasMany(Devolucion::class, 'venta_id');
    }

    public function scopeDelDia($query)
    {
        return $query->whereDate('fecha', now()->toDateString());
    }

    // OJO: una venta 'totalmente_devuelta' o 'parcialmente_devuelta' NO se
    // considera pagada por esta función, aunque el dinero se haya cobrado.
    // Si se necesita "fue cobrada", usar estado !== 'Cancelada' && estado !==
    // 'Pendiente'. Reportes/cierre de caja (Día 6+) deben usar esa condición.
    public function estaPagada(): bool
    {
        return $this->estado === 'Pagado';
    }
}
