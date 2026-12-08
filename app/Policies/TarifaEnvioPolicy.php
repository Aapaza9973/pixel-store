<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\TarifaEnvio;
use App\Models\User;

class TarifaEnvioPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('ver tarifas');
    }

    public function view(User $user, TarifaEnvio $tarifaEnvio): bool
    {
        return $user->can('ver tarifas');
    }

    public function create(User $user): bool
    {
        return $user->can('crear tarifas');
    }

    public function update(User $user, TarifaEnvio $tarifaEnvio): bool
    {
        return $user->can('editar tarifas');
    }

    public function delete(User $user, TarifaEnvio $tarifaEnvio): bool
    {
        return $user->can('eliminar tarifas');
    }
}
