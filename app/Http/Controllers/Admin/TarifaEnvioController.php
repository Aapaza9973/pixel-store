<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreTarifaEnvioRequest;
use App\Http\Requests\Admin\UpdateTarifaEnvioRequest;
use App\Models\TarifaEnvio;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Administración de las tarifas de envío del checkout (T45).
 */
class TarifaEnvioController extends Controller
{
    public function __construct()
    {
        $this->authorizeResource(TarifaEnvio::class, 'tarifaEnvio');
    }

    public function index(): View
    {
        $tarifas = TarifaEnvio::query()
            ->orderByDesc('activo')
            ->orderBy('tipo')
            ->orderBy('nombre')
            ->paginate(15);

        return view('admin.tarifas-envio.index', compact('tarifas'));
    }

    public function create(): View
    {
        return view('admin.tarifas-envio.create');
    }

    public function store(StoreTarifaEnvioRequest $request): RedirectResponse
    {
        TarifaEnvio::create($request->validated());

        return redirect()
            ->route('admin.tarifas-envio.index')
            ->with('success', 'Tarifa de envío creada exitosamente.');
    }

    public function show(TarifaEnvio $tarifaEnvio): RedirectResponse
    {
        return redirect()->route('admin.tarifas-envio.edit', $tarifaEnvio);
    }

    public function edit(TarifaEnvio $tarifaEnvio): View
    {
        return view('admin.tarifas-envio.edit', compact('tarifaEnvio'));
    }

    public function update(UpdateTarifaEnvioRequest $request, TarifaEnvio $tarifaEnvio): RedirectResponse
    {
        $tarifaEnvio->update($request->validated());

        return redirect()
            ->route('admin.tarifas-envio.index')
            ->with('success', 'Tarifa de envío actualizada exitosamente.');
    }

    public function destroy(TarifaEnvio $tarifaEnvio): RedirectResponse
    {
        $tarifaEnvio->delete();

        return redirect()
            ->route('admin.tarifas-envio.index')
            ->with('success', 'Tarifa de envío eliminada exitosamente.');
    }
}
