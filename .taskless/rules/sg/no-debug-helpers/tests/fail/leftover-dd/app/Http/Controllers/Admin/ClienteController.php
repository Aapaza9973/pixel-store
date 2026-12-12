<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Cliente;
use Illuminate\View\View;

class ClienteController extends Controller
{
    public function show(Cliente $cliente): View
    {
        dd($cliente->load('ventas'));

        return view('admin.clientes.show', compact('cliente'));
    }
}