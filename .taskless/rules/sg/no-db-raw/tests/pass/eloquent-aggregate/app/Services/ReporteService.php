<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Venta;
use Illuminate\Support\Collection;

class ReporteService
{
    public function ventasPorDia(string $desde, string $hasta): Collection
    {
        return Venta::query()
            ->whereBetween('created_at', [$desde, $hasta])
            ->selectRaw('DATE(created_at) as dia, SUM(total) as total')
            ->groupBy('dia')
            ->get();
    }
}