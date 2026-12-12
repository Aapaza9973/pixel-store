<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

/**
 * Cotización formal para un cliente (HU Fase 2.1).
 *
 * @property int $id
 * @property string $numero
 * @property int|null $cliente_id
 * @property int $user_id
 * @property string $nombre_cliente
 * @property string|null $nit_ci
 * @property string|null $telefono
 * @property string|null $email
 * @property float $subtotal
 * @property float $descuento
 * @property float $total
 * @property int $validez_dias
 * @property \Carbon\Carbon $fecha_emision
 * @property \Carbon\Carbon $fecha_vencimiento
 * @property string $estado
 * @property string $origen
 * @property string|null $token
 * @property string|null $pdf_path
 * @property \Carbon\Carbon|null $aprobada_at
 * @property int|null $aprobada_por_id
 * @property string|null $notas
 * @property \Carbon\Carbon $created_at
 * @property \Carbon\Carbon $updated_at
 *
 * @method static Builder|Cotizacion vigentes()
 * @method static Builder|Cotizacion buscar(string $termino)
 */
class Cotizacion extends Model
{
    protected $table = 'cotizaciones';

    /** Estados posibles de una cotización. */
    public const ESTADOS = ['Vigente', 'Aprobada', 'Vencida', 'Convertida', 'Anulada'];

    /** La solicitud fue aprobada por ventas y el cliente puede pagar. */
    public const ESTADO_APROBADA = 'Aprobada';

    /** Origen de la cotización: la pide el vendedor o llega del catálogo web. */
    public const ORIGEN_MOSTRADOR = 'mostrador';

    public const ORIGEN_WEB = 'web';

    protected $fillable = [
        'numero', 'cliente_id', 'user_id', 'nombre_cliente', 'nit_ci',
        'telefono', 'email', 'subtotal', 'descuento', 'total',
        'validez_dias', 'fecha_emision', 'fecha_vencimiento', 'estado',
        'origen', 'token', 'pdf_path', 'notas', 'aprobada_at', 'aprobada_por_id',
    ];

    protected $casts = [
        'subtotal' => 'decimal:2',
        'descuento' => 'decimal:2',
        'total' => 'decimal:2',
        'validez_dias' => 'integer',
        'fecha_emision' => 'datetime',
        'fecha_vencimiento' => 'datetime',
        'aprobada_at' => 'datetime',
    ];

    // ============ RELACIONES ============

    /**
     * @return HasMany<CotizacionItem, $this>
     */
    public function items(): HasMany
    {
        return $this->hasMany(CotizacionItem::class);
    }

    /**
     * @return BelongsTo<Cliente, $this>
     */
    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function vendedor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /** Quién aprobó la solicitud (null en las que nunca se aprobaron). */
    /**
     * @return BelongsTo<User, $this>
     */
    public function aprobador(): BelongsTo
    {
        return $this->belongsTo(User::class, 'aprobada_por_id');
    }

    /**
     * Venta creada al convertir la cotización. Su token es el que el cliente
     * usa para pagar; sin venta, la cotización todavía no pasó a pago.
     *
     * @return HasOne<Venta, $this>
     */
    public function venta(): HasOne
    {
        return $this->hasOne(Venta::class, 'cotizacion_id');
    }

    // ============ SCOPES ============

    /**
     * @param  Builder<Cotizacion>  $query
     * @return Builder<Cotizacion>
     */
    public function scopeVigentes(Builder $query): Builder
    {
        return $query->where('estado', 'Vigente');
    }

    /**
     * @param  Builder<Cotizacion>  $query
     * @return Builder<Cotizacion>
     */
    public function scopeBuscar(Builder $query, string $termino): Builder
    {
        return $query->where(function (Builder $q) use ($termino): void {
            $q->where('numero', 'ILIKE', "%{$termino}%")
                ->orWhere('nombre_cliente', 'ILIKE', "%{$termino}%");
        });
    }

    // ============ MÉTODOS DE NEGOCIO ============

    public function estaVigente(): bool
    {
        return $this->estado === 'Vigente';
    }

    /** ¿Llegó desde el catálogo público y todavía nadie la tomó? */
    public function esSolicitudWeb(): bool
    {
        return $this->origen === self::ORIGEN_WEB;
    }

    /**
     * Enlace público con token para que el cliente vuelva a ver su cotización.
     * Devuelve null si la cotización todavía no tiene token.
     */
    public function enlacePublico(): ?string
    {
        if (! is_string($this->token) || $this->token === '') {
            return null;
        }

        return route('cotizacion.show', ['cotizacion' => $this->id, 'token' => $this->token]);
    }

    /**
     * Devuelve el token y lo crea si la cotización es anterior al enlace
     * público (las del panel se creaban sin token).
     */
    public function asegurarToken(): string
    {
        if (! is_string($this->token) || $this->token === '') {
            $this->forceFill(['token' => Str::random(48)])->save();
        }

        return (string) $this->token;
    }

    public function estaVencida(): bool
    {
        return $this->estado === 'Vencida' || ($this->estado === 'Vigente' && $this->fecha_vencimiento->isPast());
    }

    /** ¿Ventas la aprobó (o ya pasó a pago)? */
    public function estaAprobada(): bool
    {
        return in_array($this->estado, [self::ESTADO_APROBADA, 'Convertida'], true);
    }

    /**
     * El PDF es el documento formal: recién se entrega cuando ventas aprobó.
     * Mientras sigue en revisión, los precios son referenciales.
     */
    public function puedeDescargarPdf(): bool
    {
        return $this->estaAprobada();
    }

    /**
     * Estado tal como lo lee el cliente, sin el enum interno.
     * Única fuente: lo usan la hoja pública, la de impresión y el PDF.
     */
    public function etiquetaEstadoCliente(): string
    {
        return match ($this->estado) {
            self::ESTADO_APROBADA, 'Convertida' => 'Aprobada',
            'Vencida' => 'Vencida',
            'Anulada' => 'Anulada',
            default => 'En revisión',
        };
    }

    /**
     * Una frase que le dice al cliente qué sigue. El enlace de pago, si lo hay,
     * lo agrega la vista: acá no se arman URLs.
     */
    public function mensajeCliente(): string
    {
        $estadoVenta = $this->venta?->estado;

        if ($estadoVenta === 'Pagado') {
            return 'Tu cotización ya está pagada. Gracias por tu compra.';
        }

        if ($estadoVenta === 'Pendiente') {
            return 'Tu cotización está aprobada. Podés pagar en línea con este enlace:';
        }

        return match ($this->estado) {
            self::ESTADO_APROBADA => 'Ventas aprobó tu cotización. Ya podés pasar a pagar con el botón de abajo.',
            'Convertida' => 'Tu cotización fue aprobada y pasó a pago. Revisá el estado en el botón de pago.',
            'Vencida' => 'La cotización venció. Escribinos y te preparamos una nueva.',
            'Anulada' => 'La cotización fue anulada. Escribinos si querés una nueva.',
            default => 'Un asesor revisa tu solicitud. Cuando la apruebe, esta misma página te lo muestra.',
        };
    }
}
