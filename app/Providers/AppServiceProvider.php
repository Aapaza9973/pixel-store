<?php

declare(strict_types=1);

namespace App\Providers;

use App\Contracts\PasarelaPago;
use App\Listeners\FusionarFavoritosAlLogin;
use App\Listeners\LogFailedLogin;
use App\Listeners\LogSuccessfulLogin;
use App\Listeners\LogSuccessfulLogout;
use App\Models\AlertaStock;
use App\Models\Cliente;
use App\Models\Cotizacion;
use App\Models\Cupon;
use App\Models\NumeroSerie;
use App\Models\OrdenCompra;
use App\Models\Producto;
use App\Models\Proveedor;
use App\Models\TarifaEnvio;
use App\Models\Ubicacion;
use App\Models\User;
use App\Observers\UserObserver;
use App\Policies\AlertaStockPolicy;
use App\Policies\ClientePolicy;
use App\Policies\CotizacionPolicy;
use App\Policies\CuponPolicy;
use App\Policies\NumeroSeriePolicy;
use App\Policies\OrdenCompraPolicy;
use App\Policies\ProductoPolicy;
use App\Policies\ProveedorPolicy;
use App\Policies\TarifaEnvioPolicy;
use App\Policies\UbicacionPolicy;
use App\Policies\UserPolicy;
use App\Services\FavoritoService;
use App\Services\PagosYaService;
use App\Services\StripeService;
use App\Support\Pagos\EntornoPagos;
use Illuminate\Auth\Events\Failed;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\Events\Logout;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Borde de cobro: los controladores piden el contrato y reciben la
        // pasarela que diga `pagos.proveedor`. Se resuelve por request, no al
        // arrancar, para que un test pueda cambiar el proveedor con `config()`
        // (y para no leer configuración durante el `composer install`).
        $this->app->bind(PasarelaPago::class, function (): PasarelaPago {
            return (string) config('pagos.proveedor') === StripeService::PROVEEDOR
                ? new StripeService
                : new PagosYaService;
        });
    }

    public function boot(): void
    {
        // T02: PAGOS_MODO=simulado en producción acreditaría pedidos sin cobrar.
        // Se valida en cada request web (no en consola, para no romper migraciones
        // ni despliegues) y corta el arranque con una excepción clara.
        if (! app()->runningInConsole()) {
            EntornoPagos::validarConfiguracionActual();
        }

        // Admin es super-admin: tiene todos los permisos excepto reglas de negocio sobre usuarios
        Gate::before(function ($user, $ability, array $arguments = []) {
            if (isset($arguments[0]) && ($arguments[0] instanceof User || $arguments[0] === User::class)) {
                return null;
            }

            if ($user->hasRole('Admin')) {
                return true;
            }
        });

        // HU-5.11: 5 intentos por minuto para autorizar descuentos. La clave es
        // el vendedor autenticado (la IP solo si no hay sesión).
        RateLimiter::for('autorizar-descuento', function (Request $request) {
            $usuarioId = $request->user()?->id;

            return Limit::perMinute(5)->by((string) ($usuarioId ?? $request->ip()));
        });

        // Paginación con Tailwind
        Paginator::useTailwind();

        Gate::policy(Producto::class, ProductoPolicy::class);
        Gate::policy(AlertaStock::class, AlertaStockPolicy::class);
        Gate::policy(Ubicacion::class, UbicacionPolicy::class);
        Gate::policy(User::class, UserPolicy::class);
        Gate::policy(Proveedor::class, ProveedorPolicy::class);
        Gate::policy(Cliente::class, ClientePolicy::class);
        Gate::policy(OrdenCompra::class, OrdenCompraPolicy::class);
        Gate::policy(Cotizacion::class, CotizacionPolicy::class);
        Gate::policy(NumeroSerie::class, NumeroSeriePolicy::class);
        Gate::policy(TarifaEnvio::class, TarifaEnvioPolicy::class);
        Gate::policy(Cupon::class, CuponPolicy::class);

        // Auditoría de cambios CRUD sobre usuarios (tarea 1.1.15)
        User::observe(UserObserver::class);

        // Contadores del header/navbar: alertas sin leer y favoritos del
        // visitante (usuario autenticado o cookie anónima).
        View::composer(['layouts.app', 'layouts.public'], function ($view) {
            $view->with('alertasNoLeidasCount', auth()->check()
                ? AlertaStock::query()->noLeidas()->count()
                : 0);

            $view->with('favoritosCount', count(app(FavoritoService::class)->listar(
                auth()->user(),
                request()->cookie('favoritos_token')
            )));
        });

        // Auditoría de autenticación
        Event::listen(Login::class, LogSuccessfulLogin::class);
        Event::listen(Login::class, FusionarFavoritosAlLogin::class);
        Event::listen(Failed::class, LogFailedLogin::class);
        Event::listen(Logout::class, LogSuccessfulLogout::class);
    }
}
