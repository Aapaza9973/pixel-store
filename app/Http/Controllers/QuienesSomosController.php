<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\View\View;

/**
 * Página institucional «Quiénes somos».
 *
 * El texto vive en la vista para que el dueño lo edite sin tocar código PHP.
 * Los datos de la tienda salen de config/tienda.php, igual que el pie.
 */
class QuienesSomosController extends Controller
{
    public function __invoke(): View
    {
        return view('publico.quienes-somos');
    }
}
