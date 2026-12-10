<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Exceptions\DomainException;
use App\Http\Controllers\Controller;
use App\Models\ComprobantePago;
use App\Models\Venta;
use App\Services\ComprobantePagoService;
use App\Services\ConciliacionService;
use App\Services\VentaService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Pedidos del catálogo público (origen web).
 *
 * Vive separado del POS para no mezclar el mostrador con el flujo online:
 * acá se cobra un pedido pendiente o se cancela devolviendo el stock.
 */
class PedidoWebController extends Controller
{
    public function index(Request $request): View
    {
        abort_unless($request->user()?->can('ver pedidos'), 403);

        $filtros = $request->validate([
            'estado' => ['nullable', 'string', Rule::in(['Pendiente', 'Pagado', 'Cancelada'])],
            'buscar' => ['nullable', 'string', 'max:100'],
        ]);

        $termino = trim((string) ($filtros['buscar'] ?? ''));

        $pedidos = Venta::query()
            ->with(['cliente', 'detalles'])
            ->where('origen', 'web')
            ->when(filled($filtros['estado'] ?? null), fn ($query) => $query->where('estado', $filtros['estado']))
            ->when($termino !== '', fn ($query) => $query->whereHas(
                'cliente',
                fn ($cliente) => $cliente->buscar($termino)
            ))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $pendientes = Venta::query()
            ->where('origen', 'web')
            ->where('estado', 'Pendiente')
            ->count();

        return view('admin.pedidos-web.index', compact('pedidos', 'filtros', 'pendientes'));
    }

    public function show(Request $request, Venta $venta): View
    {
        abort_unless($request->user()?->can('ver pedidos'), 403);
        abort_unless($venta->origen === 'web', 404);

        $venta->load(['cliente', 'detalles.producto', 'comprobantes.aprobador', 'pagos']);

        return view('admin.pedidos-web.show', compact('venta'));
    }

    /**
     * Descarga el comprobante desde el disco privado (T06/T42).
     *
     * El archivo no tiene URL pública: solo se sirve por acá, con el permiso de
     * pedidos y verificando que el comprobante sea de ese pedido.
     */
    public function comprobante(Request $request, Venta $venta, ComprobantePago $comprobante): StreamedResponse
    {
        abort_unless($request->user()?->can('ver pedidos'), 403);
        abort_unless($comprobante->venta_id === $venta->id, 404);

        $disco = Storage::disk(ComprobantePagoService::DISCO);

        abort_unless($disco->exists($comprobante->archivo), 404);

        return $disco->download(
            $comprobante->archivo,
            $comprobante->nombre_original ?: 'comprobante-'.$venta->id
        );
    }

    /**
     * Aprueba el comprobante de transferencia y acredita el pedido (T08).
     *
     * El cobro y la auditoría viven en `ConciliacionService`: acá solo se
     * valida el permiso, que el comprobante sea de ese pedido y se traduce el
     * error de dominio a un mensaje flash.
     */
    public function aprobarComprobante(
        Request $request,
        Venta $venta,
        ComprobantePago $comprobante,
        ConciliacionService $conciliacion
    ): RedirectResponse {
        abort_unless($request->user()?->can('confirmar pedidos'), 403);
        $this->exigirComprobanteDelPedido($venta, $comprobante);

        try {
            $conciliacion->aprobar($comprobante, $request->user()->id);
        } catch (DomainException $e) {
            return back()->with('error', $e->getUserMessage());
        }

        return back()->with('success', 'Comprobante aprobado: pedido '.$this->numero($venta).' marcado como pagado.');
    }

    /**
     * Rechaza el comprobante con un motivo y deja el pedido listo para reintentar.
     */
    public function rechazarComprobante(
        Request $request,
        Venta $venta,
        ComprobantePago $comprobante,
        ConciliacionService $conciliacion
    ): RedirectResponse {
        abort_unless($request->user()?->can('confirmar pedidos'), 403);
        $this->exigirComprobanteDelPedido($venta, $comprobante);

        $datos = $request->validate([
            'motivo' => ['required', 'string', 'max:255'],
        ], [
            'motivo.required' => 'Escribí el motivo del rechazo: el comprador lo va a leer.',
            'motivo.max' => 'El motivo no puede superar los 255 caracteres.',
        ]);

        try {
            $conciliacion->rechazar($comprobante, $request->user()->id, $datos['motivo']);
        } catch (DomainException $e) {
            return back()->with('error', $e->getUserMessage());
        }

        return back()->with('success', 'Comprobante rechazado: el pedido '.$this->numero($venta).' sigue pendiente de pago.');
    }

    public function pagar(Request $request, Venta $venta, VentaService $ventas): RedirectResponse
    {
        abort_unless($request->user()?->can('confirmar pedidos'), 403);

        try {
            $cobrado = $ventas->pagarPedidoWeb($venta, $request->user()->id);
        } catch (DomainException $e) {
            return back()->with('error', $e->getUserMessage());
        }

        return back()->with('success', 'Pedido '.$this->numero($cobrado).' marcado como pagado.');
    }

    public function cancelar(Request $request, Venta $venta, VentaService $ventas): RedirectResponse
    {
        abort_unless($request->user()?->can('cancelar pedidos'), 403);

        try {
            $cancelado = $ventas->cancelarPedidoWeb(
                $venta,
                $request->user()->id,
                'El equipo de Pixel Store canceló el pedido.'
            );
        } catch (DomainException $e) {
            return back()->with('error', $e->getUserMessage());
        }

        $unidades = (int) $cancelado->detalles->sum('cantidad');

        return back()->with(
            'success',
            'Pedido '.$this->numero($cancelado).' cancelado. '
            ."Se reingresaron {$unidades} unidad(es) al stock."
        );
    }

    /**
     * Un comprobante solo se concilia desde el pedido al que pertenece.
     */
    private function exigirComprobanteDelPedido(Venta $venta, ComprobantePago $comprobante): void
    {
        abort_unless($venta->origen === 'web', 404);
        abort_unless($comprobante->venta_id === $venta->id, 404);
    }

    private function numero(Venta $venta): string
    {
        return '#'.str_pad((string) $venta->id, 6, '0', STR_PAD_LEFT);
    }
}
