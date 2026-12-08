<?php

declare(strict_types=1);

namespace App\Services;

use App\Exceptions\DomainException;
use App\Models\ComprobantePago;
use App\Models\Venta;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Alta de comprobantes de transferencia (HU-S3-02, plan B).
 *
 * El archivo va al disco privado: se sirve solo por la ruta autenticada del
 * panel, nunca por una URL pública. Un pedido puede acumular intentos, pero un
 * solo comprobante queda `Pendiente`: al subir otro, el anterior pasa a
 * `Rechazado` con el motivo, para que la conciliación no apruebe dos veces.
 */
class ComprobantePagoService
{
    public const DISCO = 'local';

    /**
     * @throws DomainException si el pedido no admite comprobantes o el archivo no se guarda
     */
    public function registrar(Venta $venta, UploadedFile $archivo): ComprobantePago
    {
        if ($venta->origen !== 'web') {
            throw new DomainException('Solo los pedidos del catálogo aceptan comprobantes.');
        }

        if ($venta->estado !== 'Pendiente') {
            throw new DomainException('El pedido ya no admite comprobantes: su pago está resuelto.');
        }

        if ($venta->comprobantes()->where('estado', ComprobantePago::APROBADO)->exists()) {
            throw new DomainException('El pedido ya tiene un comprobante aprobado.');
        }

        $ruta = $archivo->store('comprobantes/'.$venta->id, self::DISCO);

        if (! is_string($ruta) || $ruta === '') {
            Log::error('No se pudo guardar el comprobante en el disco privado.', [
                'venta_id' => $venta->id,
            ]);

            throw new DomainException('No pudimos guardar el comprobante. Probá de nuevo en unos minutos.');
        }

        return DB::transaction(function () use ($venta, $archivo, $ruta): ComprobantePago {
            // Solo un comprobante pendiente por pedido: el nuevo reemplaza al
            // anterior y el viejo queda con el motivo para la auditoría.
            $venta->comprobantes()
                ->pendientes()
                ->update([
                    'estado' => ComprobantePago::RECHAZADO,
                    'motivo' => 'Reemplazado por una subida nueva del comprador.',
                ]);

            return $venta->comprobantes()->create([
                'archivo' => $ruta,
                'nombre_original' => $archivo->getClientOriginalName(),
                'mime' => $archivo->getClientMimeType(),
                'tamano' => $archivo->getSize(),
                'estado' => ComprobantePago::PENDIENTE,
            ]);
        });
    }
}
