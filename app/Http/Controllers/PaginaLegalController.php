<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\View\View;

/**
 * Páginas legales públicas de la tienda (G16).
 *
 * Son estáticas a propósito: el texto vive en las vistas y no depende de la
 * base de datos, así que el checklist de salida puede enlazarlas desde el
 * checkout y el pie aunque el catálogo esté vacío.
 */
class PaginaLegalController extends Controller
{
    public function terminos(): View
    {
        return view('publico.terminos');
    }

    public function privacidad(): View
    {
        return view('publico.privacidad');
    }

    public function devoluciones(): View
    {
        return view('publico.devoluciones');
    }
}
