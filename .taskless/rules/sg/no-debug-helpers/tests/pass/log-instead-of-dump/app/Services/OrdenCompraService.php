<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\OrdenCompra;
use Illuminate\Support\Facades\Log;

class OrdenCompraService
{
    public function recibir(OrdenCompra $orden): OrdenCompra
    {
        Log::debug('Recibiendo orden de compra', ['orden' => $orden->id]);

        return $orden;
    }
}