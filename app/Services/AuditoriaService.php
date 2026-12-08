<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\ComprobantePago;
use App\Models\LogAuditoria;
use App\Models\User;

class AuditoriaService
{
    /**
     * Registra un inicio de sesión exitoso.
     */
    public function registrarLoginExitoso(User $user): LogAuditoria
    {
        $ip = request()->ip();

        return LogAuditoria::create([
            'user_id' => $user->id,
            'accion' => 'login',
            'modelo' => User::class,
            'modelo_id' => $user->id,
            'datos_anteriores' => null,
            'datos_nuevos' => [
                'email' => $user->email,
                'ip' => $ip,
            ],
            'ip' => $ip,
            'user_agent' => request()->userAgent(),
        ]);
    }

    /**
     * Registra el cierre de sesión de un usuario.
     */
    public function registrarLogout(?User $user): ?LogAuditoria
    {
        $ip = request()->ip();

        return LogAuditoria::create([
            'user_id' => $user?->id,
            'accion' => 'logout',
            'modelo' => $user !== null ? User::class : null,
            'modelo_id' => $user?->id,
            'datos_anteriores' => null,
            'datos_nuevos' => [
                'email' => $user?->email,
                'ip' => $ip,
            ],
            'ip' => $ip,
            'user_agent' => request()->userAgent(),
        ]);
    }

    /**
     * Registra un intento fallido de autenticación.
     *
     * Guarda el identificador **tal como se intentó** bajo `login_intentado`
     * (no `email`): hoy es siempre un email, pero la clave no debe mentir si
     * más adelante se admite otro identificador de login.
     */
    public function registrarIntentoFallido(string $loginIntentado, string $ip): LogAuditoria
    {
        return LogAuditoria::create([
            'user_id' => null,
            'accion' => 'login_fallido',
            'modelo' => null,
            'modelo_id' => null,
            'datos_anteriores' => null,
            'datos_nuevos' => [
                'login_intentado' => $loginIntentado,
                'ip' => $ip,
            ],
            'ip' => $ip !== '' ? $ip : request()->ip(),
            'user_agent' => request()->userAgent(),
        ]);
    }

    /**
     * Registra un cambio de roles en la auditoría.
     *
     * `syncRoles()` no dispara eventos de Eloquent, por lo que este método
     * cubre la subtarea 1.1.15.6 (cambio de rol queda en `logs_auditoria`).
     *
     * @param  array<int, string>  $rolesAntes
     * @param  array<int, string>  $rolesDespues
     */
    public function registrarCambioRoles(User $user, array $rolesAntes, array $rolesDespues): void
    {
        $ip = request()->ip();

        try {
            LogAuditoria::create([
                'user_id' => auth()->id(),
                'accion' => 'cambiar_roles_user',
                'modelo' => User::class,
                'modelo_id' => $user->id,
                'datos_anteriores' => ['roles' => $rolesAntes],
                'datos_nuevos' => ['roles' => $rolesDespues],
                'ip' => $ip,
                'user_agent' => request()->userAgent(),
            ]);
        } catch (\Throwable $e) {
            report($e);
        }
    }

    /**
     * Registra la aprobación o el rechazo de un comprobante de transferencia.
     *
     * Va dentro de la transacción de la conciliación: si la auditoría falla,
     * el comprobante no queda aprobado ni rechazado sin rastro de quién lo hizo.
     *
     * @param  array<string, mixed>  $datosAnteriores
     * @param  array<string, mixed>  $datosNuevos
     */
    public function registrarConciliacionComprobante(
        ComprobantePago $comprobante,
        int $userId,
        string $accion,
        array $datosAnteriores,
        array $datosNuevos
    ): LogAuditoria {
        return LogAuditoria::create([
            'user_id' => $userId,
            'accion' => $accion,
            'modelo' => ComprobantePago::class,
            'modelo_id' => $comprobante->id,
            'datos_anteriores' => $datosAnteriores,
            'datos_nuevos' => $datosNuevos,
            'ip' => request()->ip(),
            'user_agent' => request()->userAgent(),
        ]);
    }

    /**
     * Registra la activación/desactivación de una cuenta en la auditoría.
     *
     * Complementa al `UserObserver` (que ya registra el diff de `activo` como
     * `editar_user`): aquí se guarda la **acción semántica** y el motivo
     * opcional de la desactivación (HU-1.8).
     */
    public function registrarCambioEstado(User $user, bool $activo, ?string $motivo = null): void
    {
        $ip = request()->ip();

        try {
            LogAuditoria::create([
                'user_id' => auth()->id(),
                'accion' => $activo ? 'activar_user' : 'desactivar_user',
                'modelo' => User::class,
                'modelo_id' => $user->id,
                'datos_anteriores' => ['activo' => ! $activo],
                'datos_nuevos' => array_filter([
                    'activo' => $activo,
                    'motivo' => $motivo,
                ], fn ($v) => $v !== null),
                'ip' => $ip,
                'user_agent' => request()->userAgent(),
            ]);
        } catch (\Throwable $e) {
            report($e);
        }
    }
}
