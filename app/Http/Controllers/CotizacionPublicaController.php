<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Exceptions\DomainException;
use App\Http\Requests\StoreCotizacionPublicaRequest;
use App\Models\Cotizacion;
use App\Services\CotizacionService;
use App\Services\NotificacionCotizacionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\View\View;

/**
 * Cotizaciones pedidas por el cliente desde el catálogo.
 *
 * El carrito de cotización vive en localStorage; acá se recibe la solicitud,
 * se cotiza con los precios del servidor y se devuelve un enlace con token.
 * La consulta posterior no usa sesión: el token es la única credencial.
 */
class CotizacionPublicaController extends Controller
{
    public function __construct(
        private readonly CotizacionService $cotizaciones,
        private readonly NotificacionCotizacionService $notificaciones,
    ) {}

    public function create(): View
    {
        return view('catalogo.cotizacion');
    }

    public function store(StoreCotizacionPublicaRequest $request): JsonResponse|RedirectResponse
    {
        $datos = $request->validated();

        try {
            $cotizacion = $this->cotizaciones->crearSolicitudPublica($datos, $datos['items']);
        } catch (DomainException $e) {
            if ($request->expectsJson()) {
                return response()->json([
                    'message' => $e->getUserMessage(),
                    'code' => 'producto_no_disponible',
                ], 422);
            }

            return back()->withInput()->with('error', $e->getUserMessage());
        }

        // Aviso interno a ventas (número, cliente y enlace) y copia al cliente.
        $this->notificaciones->solicitudInterna($cotizacion);
        $this->notificaciones->copiaCliente($cotizacion);

        $destino = route('cotizacion.show', [
            'cotizacion' => $cotizacion->id,
            'token' => $cotizacion->token,
        ]);

        if ($request->expectsJson()) {
            return response()->json([
                'redirect' => $destino,
                'numero' => $cotizacion->numero,
            ], 201);
        }

        return redirect()->to($destino);
    }

    public function show(Cotizacion $cotizacion, string $token): View
    {
        $cotizacion = $this->conTokenValido($cotizacion, $token);

        $cotizacion->load(['items.producto', 'venta']);

        return view('catalogo.cotizacion-enviada', compact('cotizacion', 'token'));
    }

    /**
     * Copia en PDF para descargar o imprimir. Misma credencial que la vista:
     * sin el token correcto responde 404. Solo se entrega la cotización ya
     * aprobada: antes de eso es una solicitud con precios referenciales.
     */
    public function pdf(Cotizacion $cotizacion, string $token): Response
    {
        $cotizacion = $this->conTokenValido($cotizacion, $token);

        abort_unless($cotizacion->puedeDescargarPdf(), 403);

        $pdf = $this->cotizaciones->generarPdf($cotizacion);

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="cotizacion-'.$cotizacion->numero.'.pdf"',
        ]);
    }

    /**
     * Hoja A4 para imprimir desde el navegador. Sin menú ni fondo oscuro, para
     * que el papel salga limpio; el botón de la vista abre esta ruta.
     *
     * Misma regla que el PDF: es el documento formal, así que solo se entrega
     * con la cotización aprobada. En revisión responde 403.
     */
    public function imprimir(Cotizacion $cotizacion, string $token): View
    {
        $cotizacion = $this->conTokenValido($cotizacion, $token);

        abort_unless($cotizacion->puedeDescargarPdf(), 403);

        $cotizacion->load(['items', 'venta']);

        return view('catalogo.cotizacion-imprimir', compact('cotizacion', 'token'));
    }

    /**
     * Comparación en tiempo constante: no se filtra nada del token.
     */
    private function conTokenValido(Cotizacion $cotizacion, string $token): Cotizacion
    {
        abort_unless(
            is_string($cotizacion->token) && $cotizacion->token !== '' && hash_equals($cotizacion->token, $token),
            404
        );

        return $cotizacion;
    }
}
