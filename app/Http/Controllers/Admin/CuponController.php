<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreCuponRequest;
use App\Http\Requests\Admin\UpdateCuponRequest;
use App\Models\Cupon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Administración de cupones de campaña (T46).
 */
class CuponController extends Controller
{
    public function __construct()
    {
        $this->authorizeResource(Cupon::class, 'cupon');
    }

    public function index(Request $request): View
    {
        $filtros = $request->validate([
            'buscar' => ['nullable', 'string', 'max:40'],
            'estado' => ['nullable', 'string', 'in:activos,inactivos,agotados'],
        ]);

        $termino = trim((string) ($filtros['buscar'] ?? ''));
        $estado = $filtros['estado'] ?? null;

        $cupones = Cupon::query()
            ->when($termino !== '', fn ($query) => $query->buscar($termino))
            ->when($estado === 'activos', fn ($query) => $query->where('activo', true))
            ->when($estado === 'inactivos', fn ($query) => $query->where('activo', false))
            ->when($estado === 'agotados', fn ($query) => $query->whereColumn('usos', '>=', 'usos_maximos'))
            ->orderByDesc('activo')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('admin.cupones.index', compact('cupones', 'filtros'));
    }

    public function create(): View
    {
        return view('admin.cupones.create');
    }

    public function store(StoreCuponRequest $request): RedirectResponse
    {
        Cupon::create($request->validated());

        return redirect()
            ->route('admin.cupones.index')
            ->with('success', 'Cupón creado exitosamente.');
    }

    public function show(Cupon $cupon): RedirectResponse
    {
        return redirect()->route('admin.cupones.edit', $cupon);
    }

    public function edit(Cupon $cupon): View
    {
        return view('admin.cupones.edit', compact('cupon'));
    }

    public function update(UpdateCuponRequest $request, Cupon $cupon): RedirectResponse
    {
        $cupon->update($request->validated());

        return redirect()
            ->route('admin.cupones.index')
            ->with('success', 'Cupón actualizado exitosamente.');
    }

    public function destroy(Cupon $cupon): RedirectResponse
    {
        if ($cupon->ventas()->exists()) {
            // El histórico de ventas no debe perder el cupón que aplicó.
            return redirect()
                ->route('admin.cupones.index')
                ->with('error', 'No se puede eliminar: el cupón ya se usó en ventas. Desactivalo en su lugar.');
        }

        $cupon->delete();

        return redirect()
            ->route('admin.cupones.index')
            ->with('success', 'Cupón eliminado exitosamente.');
    }
}
