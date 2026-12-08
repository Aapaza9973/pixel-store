<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Cupon;
use App\Models\User;

class CuponPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('ver cupones');
    }

    public function view(User $user, Cupon $cupon): bool
    {
        return $user->can('ver cupones');
    }

    public function create(User $user): bool
    {
        return $user->can('crear cupones');
    }

    public function update(User $user, Cupon $cupon): bool
    {
        return $user->can('editar cupones');
    }

    public function delete(User $user, Cupon $cupon): bool
    {
        return $user->can('eliminar cupones');
    }
}
