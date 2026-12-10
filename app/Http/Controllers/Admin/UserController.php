<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreUserRequest;
use App\Http\Requests\Admin\UpdateUserRequest;
use App\Models\LogAuditoria;
use App\Models\User;
use App\Services\AuditoriaService;
use Illuminate\Database\QueryException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;
use Symfony\Component\HttpFoundation\StreamedResponse;

class UserController extends Controller
{
    public function __construct()
    {
        $this->authorizeResource(User::class, 'user');
    }

    /**
     * Listado de usuarios con filtros por término, rol y estado.
     */
    public function index(Request $request): View
    {
        $usuarios = $this->baseQuery($request)
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        $roles = Role::orderBy('name')->get();

        return view('admin.usuarios.index', [
            'usuarios' => $usuarios,
            'roles' => $roles,
        ]);
    }

    /**
     * Exporta el listado filtrado a CSV (HU-1.7).
     */
    public function export(Request $request): StreamedResponse
    {
        $this->authorize('viewAny', User::class);

        $query = $this->baseQuery($request)->with('roles');

        return response()->streamDownload(function () use ($query): void {
            $salida = fopen('php://output', 'w');

            fputcsv($salida, ['Nombre', 'Email', 'Roles', 'Estado', 'Registrado']);

            $query->chunk(200, function ($usuarios) use ($salida): void {
                foreach ($usuarios as $usuario) {
                    fputcsv($salida, [
                        $usuario->name,
                        $usuario->email,
                        $usuario->roles->pluck('name')->implode(', '),
                        $usuario->activo ? 'Activo' : 'Inactivo',
                        $usuario->created_at->format('d/m/Y H:i'),
                    ]);
                }
            });

            fclose($salida);
        }, 'usuarios.csv', ['Content-Type' => 'text/csv']);
    }

    /**
     * Muestra el formulario para crear un nuevo usuario.
     */
    public function create(): View
    {
        $roles = Role::orderBy('name')->get();

        return view('admin.usuarios.create', [
            'roles' => $roles,
        ]);
    }

    /**
     * Almacena un usuario recién creado en la base de datos.
     */
    public function store(StoreUserRequest $request): RedirectResponse
    {
        DB::transaction(function () use ($request): void {
            $datos = $request->safe()->except(['roles', 'password']);

            $user = User::create([
                'name' => (string) $datos['name'],
                'email' => (string) $datos['email'],
                'password' => Hash::make((string) $request->validated('password')),
                'telefono' => $datos['telefono'] ?? null,
                'nit_ci' => $datos['nit_ci'] ?? null,
                'activo' => (bool) ($datos['activo'] ?? true),
            ]);
            $user->syncRoles($request->validated('roles'));
        });

        return redirect()
            ->route('admin.usuarios.index')
            ->with('success', 'Usuario creado exitosamente.');
    }

    /**
     * Muestra el detalle del usuario y sus últimos 20 accesos.
     */
    public function show(User $user): View
    {
        $user->load('roles');

        $ultimosAccesos = LogAuditoria::query()
            ->where('user_id', $user->id)
            ->latest('id')
            ->limit(20)
            ->get();

        return view('admin.usuarios.show', [
            'usuario' => $user,
            'ultimosAccesos' => $ultimosAccesos,
        ]);
    }

    /**
     * Muestra el formulario para editar el usuario especificado.
     */
    public function edit(User $user): View
    {
        $roles = Role::orderBy('name')->get();
        $rolesAsignados = $user->roles()->pluck('name')->all();

        return view('admin.usuarios.edit', [
            'usuario' => $user,
            'roles' => $roles,
            'rolesAsignados' => $rolesAsignados,
        ]);
    }

    /**
     * Actualiza el usuario especificado en la base de datos.
     */
    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        // Estado de roles previo a la edición (syncRoles no dispara eventos Eloquent).
        $rolesAntes = $user->getRoleNames()->sort()->values()->all();

        DB::transaction(function () use ($request, $user): void {
            $datos = $request->safe()->except(['roles', 'password']);

            if ($request->filled('password')) {
                $datos['password'] = Hash::make($request->validated('password'));
            }

            $user->update($datos);
            $user->syncRoles($request->validated('roles'));
        });

        $user->refresh();
        $rolesDespues = $user->getRoleNames()->sort()->values()->all();

        if ($rolesAntes !== $rolesDespues) {
            app(AuditoriaService::class)->registrarCambioRoles($user, $rolesAntes, $rolesDespues);
        }

        return redirect()
            ->route('admin.usuarios.index')
            ->with('success', 'Usuario actualizado exitosamente.');
    }

    /**
     * Elimina el usuario especificado.
     */
    public function destroy(User $user): RedirectResponse
    {
        try {
            DB::transaction(function () use ($user): void {
                $user->delete();
            });

            return redirect()
                ->route('admin.usuarios.index')
                ->with('success', 'Usuario eliminado exitosamente.');
        } catch (QueryException $e) {
            return redirect()
                ->route('admin.usuarios.index')
                ->with('error', 'No se puede eliminar el usuario porque tiene registros asociados en el sistema.');
        }
    }

    /**
     * Desactiva la cuenta del usuario especificado.
     */
    public function desactivar(Request $request, User $user): RedirectResponse
    {
        $this->authorize('desactivar', $user);

        $motivo = $request->input('motivo');

        DB::transaction(function () use ($user): void {
            $user->update(['activo' => false]);
        });

        app(AuditoriaService::class)->registrarCambioEstado(
            $user,
            false,
            is_string($motivo) && $motivo !== '' ? $motivo : null
        );

        return redirect()
            ->route('admin.usuarios.index')
            ->with('success', "Usuario '{$user->name}' desactivado exitosamente.");
    }

    /**
     * Activa la cuenta del usuario especificado.
     */
    public function activar(User $user): RedirectResponse
    {
        $this->authorize('update', $user);

        DB::transaction(function () use ($user): void {
            $user->update(['activo' => true]);
        });

        app(AuditoriaService::class)->registrarCambioEstado($user, true);

        return redirect()
            ->route('admin.usuarios.index')
            ->with('success', "Usuario '{$user->name}' activado exitosamente.");
    }

    /**
     * Envía el correo para restablecer la contraseña del usuario especificado.
     */
    public function resetPassword(User $user): RedirectResponse
    {
        $this->authorize('update', $user);

        $status = Password::sendResetLink(['email' => $user->email]);

        if ($status === Password::RESET_LINK_SENT) {
            return redirect()
                ->route('admin.usuarios.index')
                ->with('success', 'Enlace de restablecimiento de contraseña enviado exitosamente.');
        }

        return redirect()
            ->route('admin.usuarios.index')
            ->with('error', 'No se pudo enviar el enlace de restablecimiento de contraseña.');
    }

    /**
     * Muestra el historial completo de accesos y auditoría del usuario.
     *
     * Filtra por `modelo`/`modelo_id` (evento que afecta al usuario):
     * sus logins y cualquier CRUD o cambio de roles realizado sobre él.
     */
    public function historial(User $user): View
    {
        $this->authorize('view', $user);

        $logs = LogAuditoria::query()
            ->where('modelo', User::class)
            ->where('modelo_id', $user->id)
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        return view('admin.usuarios.historial', [
            'usuario' => $user,
            'logs' => $logs,
        ]);
    }

    /**
     * Construye la consulta base con los filtros de búsqueda, rol y estado.
     */
    private function baseQuery(Request $request)
    {
        $query = User::query();

        if ($request->filled('buscar')) {
            $query->buscar($request->string('buscar')->trim()->toString());
        }

        if ($request->filled('rol')) {
            $rol = $request->string('rol')->trim()->toString();
            $query->whereHas('roles', function ($q) use ($rol): void {
                $q->where('name', $rol);
            });
        }

        if ($request->filled('estado')) {
            $estado = $request->string('estado')->trim()->toString();
            if (in_array($estado, ['activos', 'activo', '1'], true)) {
                $query->activos();
            } elseif (in_array($estado, ['inactivos', 'inactivo', '0'], true)) {
                $query->inactivos();
            }
        }

        return $query;
    }
}
