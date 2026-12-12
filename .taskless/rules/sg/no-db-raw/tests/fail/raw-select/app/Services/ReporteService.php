<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ReporteService
{
    public function rankingVendedores(): Collection
    {
        return User::query()
            ->select([DB::raw('users.name as vendedor'), DB::raw('COUNT(ventas.id) as cantidad')])
            ->join('ventas', 'ventas.user_id', '=', 'users.id')
            ->groupBy('users.name')
            ->get();
    }
}