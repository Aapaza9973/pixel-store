<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Exceptions\DomainException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreCotizacionRequest;
use App\Mail\CotizacionEnviada;
use App\Models\Cliente;
use App\Models\Cotizacion;
use App\Models\Producto;
use App\Services\CotizacionService;
use App\Services\NotificacionCotizacionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;

class CotizacionController extends Controller
{
    public function __construct(
        private readonly CotizacionService $cotizaciones,
        private readonly NotificacionCotizacionService $notificaciones,
    ) {
        $this->authorizeResource(Cotizacion::class, 'cotizacion');
    }

    public function index(Request $request): View
    {
        $query = Cotizacion::query()->with(['items', 'vendedor']);

        if ($request->filled('buscar')) {
            $query->buscar($request->string('buscar')->trim()->toString());
        }

        if ($request->filled('estado')) {
            $query->where('estado', $request->string('estado')->trim()->toString());
        }

        $cotizaciones = $query->orderByDesc('id')->paginate(15)->withQueryString();

        return view('admin.cotizaciones.index', [
            'cotizaciones' => $cotizaciones,
            'estados' => Cotizacion::ESTADOS,
        ]);
    }

    public function create(): View
    {
        return view('admin.cotizaciones.create', [
            'clientes' => Cliente::orderBy('nombre')->get(),
            // `productos` no tiene columna `activo`: filtrar por ella rompía el
            // formulario con un 500. Se listan todos los productos del catálogo.
            'productos' => Producto::query()->orderBy('nombre')->get(),
        ]);
    }

    public function store(StoreCotizacionRequest $request): RedirectResponse
    {
        $cotizacion = $this->cotizaciones->crear(
            $request->validated(),
            $request->validated('items'),
            $request->user()
        );

        return redirect()
            ->route('admin.cotizaciones.show', $cotizacion)
            ->with('success', "Cotización {$cotizacion->numero} creada exitosamente.");
    }

    public function show(Cotizacion $cotizacion): View
    {
        $cotizacion->load(['items.producto', 'vendedor', 'cliente', 'aprobador', 'venta']);

        return view('admin.cotizaciones.show', compact('cotizacion'));
    }

    public function pdf(Cotizacion $cotizacion): Response
    {
        $this->authorize('view', $cotizacion);

        $pdf = $this->cotizaciones->generarPdf($cotizacion);

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'inline; filename="cotizacion-'.$cotizacion->numero.'.pdf"',
        ]);
    }

    /**
     * Aprueba la solicitud con un descuento y la habilita para pago.
     */
    public function aprobar(Request $request, Cotizacion $cotizacion): RedirectResponse
    {
        $this->authorize('aprobar', $cotizacion);

        $datos = $request->validate([
            'descuento' => ['nullable', 'numeric', 'min:0'],
        ], [
            'descuento.numeric' => 'El descuento debe ser un número.',
            'descuento.min' => 'El descuento no puede ser negativo.',
        ]);

        try {
            $cotizacion = $this->cotizaciones->aprobar($cotizacion, $request->user(), (float) ($datos['descuento'] ?? 0));
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        // El aviso al cliente es best-effort: la aprobación ya quedó guardada.
        $aviso = $this->notificaciones->aprobada($cotizacion);

        $mensaje = "Cotización {$cotizacion->numero} aprobada.";

        if (! $aviso && is_string($cotizacion->email) && $cotizacion->email !== '') {
            $mensaje .= ' No se pudo enviar el correo al cliente.';
        }

        return redirect()
            ->route('admin.cotizaciones.show', $cotizacion)
            ->with('success', $mensaje);
    }

    public function convertir(Cotizacion $cotizacion): RedirectResponse
    {
        $this->authorize('convertir', $cotizacion);

        try {
            $venta = $this->cotizaciones->convertirAVenta($cotizacion, request()->user());
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        // El cliente paga con el enlace del correo; el aviso es best-effort.
        $aviso = $this->notificaciones->listaParaPagar($cotizacion, $venta);

        $mensaje = "Cotización {$cotizacion->numero} convertida en venta #{$venta->id}.";

        if (! $aviso && is_string($cotizacion->email) && $cotizacion->email !== '') {
            $mensaje .= ' No se pudo enviar el correo de pago al cliente.';
        }

        return redirect()
            ->route('admin.ventas.show', $venta)
            ->with('success', $mensaje);
    }

    public function anular(Cotizacion $cotizacion): RedirectResponse
    {
        $this->authorize('anular', $cotizacion);

        $this->cotizaciones->anular($cotizacion);

        return redirect()
            ->route('admin.cotizaciones.show', $cotizacion)
            ->with('success', "Cotización {$cotizacion->numero} anulada.");
    }

    /**
     * HU-2.1b: envía la cotización por correo al cliente.
     */
    public function enviar(Request $request, Cotizacion $cotizacion): RedirectResponse
    {
        $this->authorize('view', $cotizacion);

        $datos = $request->validate([
            'email' => ['required', 'email', 'max:255'],
        ], [
            'email.required' => 'Indique el correo del cliente.',
            'email.email' => 'Ingrese un correo válido.',
        ]);

        try {
            // El correo lleva el enlace con token, también para las cotizaciones
            // del panel: se crea el token si la cotización es anterior.
            $cotizacion->asegurarToken();

            Mail::to($datos['email'])->send(new CotizacionEnviada($cotizacion->load('items')));
        } catch (\Throwable $e) {
            report($e);

            return back()->with('error', 'No se pudo programar el correo. Revisá la cola y la configuración de correo.');
        }

        return back()->with('success', "Cotización {$cotizacion->numero} enviada a {$datos['email']}.");
    }
}
