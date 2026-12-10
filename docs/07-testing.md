# 07 — Testing

Cómo correr, escribir y mantener los tests del proyecto.

---

## 🧪 Framework

| Herramienta | Versión |
|---|---|
| PHPUnit | 12.x |
| RefreshDatabase | `DatabaseTransactions` |
| Faker | Para factories |

---

## 🚀 Comandos básicos

```bash
# Correr TODA la suite
php artisan test

# Solo un archivo específico
php artisan test --filter=ProductoTest

# Solo un método
php artisan test --filter=test_admin_puede_crear_producto

# Con cobertura (requiere xdebug)
php artisan test --coverage

# En paralelo (más rápido)
php artisan test --parallel
```

---

## 📊 Estado actual

```
Tests:    264 passed (890 assertions)
Duration: ~75s
```

### Distribución por módulo

| Archivo | Tests | Cobertura |
|---|:-:|---|
| `Auth/AuthenticationTest` | 5 | Login, logout, credenciales, cuenta inactiva |
| `Auth/LoginRedirectTest` | 9 | Redirección post-login por rol + `intended()` |
| `Auth/LoginValidationTest` | 3 | Validación del form de login (Alpine + servidor) |
| `Auth/RegistrationTest` | 2 | Registro |
| `Auth/PasswordResetTest` | 4 | Reset de contraseña |
| `Auth/PasswordConfirmationTest` | 3 | Confirmación |
| `Auth/PasswordUpdateTest` | 2 | Actualización |
| `Auth/EmailVerificationTest` | 3 | Verificación |
| `AuditoriaLoginTest` | 4 | Auditoría de login/logout/fallos |
| `InventarioAccessTest` | 8 | Acceso exclusivo al módulo + auditoría del 403 |
| `MensajesContextualesTest` | 6 | Los 5 mensajes de error/bloqueo |
| `UserManagementTest` | 13 | CRUD de usuarios y roles |
| `UserHistorialTest` | 3 | Historial de auditoría por usuario |
| `UserObserverTest` | 9 | Observers de auditoría |
| `UserPolicyTest` | 6 | Policy de usuarios |
| `UserPanelHomeTest` | 4 | `User::panelHome()` por rol |
| `StoreUserRequestTest` | 6 | Validación de alta de usuario |
| `UpdateUserRequestTest` | 6 | Validación de edición de usuario |
| `RoleAccessTest` | 5 | Matriz de permisos |
| `ErrorPageTest` | 3 | Vistas de error (403) |
| `DashboardTest` | 2 | Métricas del dashboard |
| `InventoryServiceTest` | 14 | Servicio de inventario |
| `ProductoTest` | 7 | CRUD de productos |
| `ProductoFilterTest` | 10 | Filtros y búsqueda |
| `ProductoStockTest` | 14 | Stock por ubicación |
| `AlertaTest` | 8 | Sistema de alertas |
| `UbicacionTest` | 6 | CRUD de ubicaciones |
| `SessionExtendTest` | 5 | Extensión de sesión |
| `ProfileTest` | 5 | Gestión de perfil |
| `ExampleTest` (Feature + Unit) | 2 | Smoke tests |

## 🚦 Gate de HU-1.1 / HU-RF.4

El gate es una **lista cerrada y auditable** de archivos, declarada en
`phpunit.xml` como `<testsuite name="gate">`.

```bash
php artisan test --testsuite=gate
```

**Corre 92 tests (311 assertions).**

> ⚠️ **El "gate 65" que se venía reportando no existe.** Se ejecutaba
> `--filter="HU-1.1|HU-RF.4"`, un filtro que matchea nombres de clase/método;
> esas cadenas solo viven en docblocks, así que corría **0 tests**. El 65 era
> el conteo de permisos de `RoleSeeder`, no de tests. El número real es **92**.

### Qué cubre y por qué esos archivos

| Archivo | Tests | Motivo |
|---|:-:|---|
| `UserManagementTest` | 13 | HU-1.1: CRUD de usuarios y asignación de roles |
| `UserPolicyTest` | 6 | Autorización por acción sobre usuarios |
| `UserObserverTest` | 9 | Auditoría de crear/editar/eliminar usuario |
| `UserHistorialTest` | 3 | Historial de auditoría por usuario |
| `UserPanelHomeTest` | 4 | `panelHome()` por rol |
| `StoreUserRequestTest` | 6 | Validación de alta de usuario |
| `UpdateUserRequestTest` | 6 | Validación de edición de usuario |
| `RoleAccessTest` | 5 | Matriz de permisos por rol |
| `InventarioAccessTest` | 8 | HU-RF.4: acceso exclusivo + auditoría del 403 |
| `MensajesContextualesTest` | 6 | Los 5 mensajes de bloqueo |
| `AuditoriaLoginTest` | 4 | `login`, `logout` y `login_fallido` |
| `SessionExtendTest` | 5 | Extensión de sesión |
| `Auth/AuthenticationTest` | 5 | Login, logout y cuenta inactiva |
| `Auth/LoginRedirectTest` | 9 | Redirección por rol e `intended()` |
| `Auth/LoginValidationTest` | 3 | Validación del formulario de login |

**Fuera del gate a propósito**: el resto de `Auth/*` (registro, reset,
confirmación y actualización de contraseña, verificación de email) porque es
flujo Breeze y no pertenece a HU-1.1 ni HU-RF.4; y `ErrorPageTest` porque cubre
vistas de error, no autenticación.

### Cómo agregar un archivo al gate

1. Agregarlo como `<file>` en el testsuite `gate` de `phpunit.xml`.
2. Agregarlo también en los `<exclude>` del testsuite `Feature`; si no, la
   suite completa ejecuta esos tests dos veces (una por `Feature` y otra por
   `gate`), duplicando assertions y tiempo sin sumar cobertura.

---

### Cobertura de autenticación y acceso al inventario (HU-RF.4)

| Archivo | Qué verifica |
|---|---|
| `Auth/AuthenticationTest` | Login válido, password incorrecta, **cuenta inactiva no se autentica** y logout |
| `Auth/LoginRedirectTest` | Admin/Vendedor/Cajero → `/dashboard`, Inventario → `/admin/inventario`, `intended()`, expulsión de cuenta desactivada con sesión abierta, usuario sin rol |
| `Auth/LoginValidationTest` | Directivas Alpine presentes, error de servidor y preservación de `old()` |
| `InventarioAccessTest` | Admin e Inventario entran; Vendedor, Cajero, Cliente y sin rol reciben 403; **el 403 queda en `logs_auditoria`** y el acceso permitido no genera log |
| `MensajesContextualesTest` | Los 5 mensajes (403 inventario, 403 sin rol, cuenta desactivada, credenciales inválidas, rate limit) son distintos entre sí |
| `AuditoriaLoginTest` | `login`, `logout` y `login_fallido` con `login_intentado`, sin exponer la contraseña |

---

## 🧵 Concurrencia (manual)

Los tests del gate y de idempotencia son **secuenciales**: PHPUnit no levanta
procesos paralelos, así que no prueban concurrencia real. Cien requests en un
mismo proceso nunca ejercitan dos transacciones simultáneas; llamarlo "test de
concurrencia" sería un falso verde.

### Procedimiento

Con el server levantado (`php artisan serve`) y una sesión autenticada:

1. Obtener un `operacion_id` (UUID) y el `csrf_token` de una venta válida.
2. Disparar N requests simultáneos con el **mismo** `operacion_id`:

```bash
# k6
k6 run --vus 20 --iterations 20 scripts/venta_concurrente.js

# o ab
ab -n 20 -c 20 -p payload.json -T application/json \
   -H "Cookie: $SESSION_COOKIE" \
   -H "X-CSRF-TOKEN: $CSRF" \
   http://localhost:8000/admin/ventas
```

### Criterios de aceptación

- `select count(*) from ventas where operacion_id = '<uuid>'` devuelve **1**.
- `movimientos_stock` tiene **una** fila de salida por ítem (no N).
- `pagos` tiene exactamente los pagos de la venta creada (no N juegos).
- Las N-1 respuestas restantes son **201 idempotentes** con el mismo
  `venta.id`, o **409** de stock si el stock no alcanzaba para todas.

### Qué mirar si falla

| Síntoma | Causa probable |
|---|---|
| Más de una venta con el mismo `operacion_id` | Falta el UNIQUE o el guard corre fuera de la transacción |
| Stock descontado N veces | El ajuste ocurre fuera del lock |
| 500 por violación de unicidad | La excepción de la DB no se mapea a una respuesta de dominio |

---

## 🏗️ Estructura de tests

```
tests/
├── Feature/                     # Tests de integración (HTTP)
│   ├── Auth/                    # Autenticación (6 archivos)
│   ├── AlertaTest.php
│   ├── AuditoriaLoginTest.php
│   ├── DashboardTest.php
│   ├── ErrorPageTest.php
│   ├── InventarioAccessTest.php
│   ├── InventoryServiceTest.php
│   ├── MensajesContextualesTest.php
│   ├── ProductoFilterTest.php
│   ├── ProductoStockTest.php
│   ├── ProductoTest.php
│   ├── RoleAccessTest.php
│   ├── SessionExtendTest.php
│   ├── StoreUserRequestTest.php
│   ├── UbicacionTest.php
│   ├── UpdateUserRequestTest.php
│   ├── UserHistorialTest.php
│   ├── UserManagementTest.php
│   ├── UserObserverTest.php
│   ├── UserPanelHomeTest.php
│   └── UserPolicyTest.php
├── Unit/                        # Tests de unidades aisladas
│   └── ExampleTest.php
└── TestCase.php                 # Clase base (carga schema)
```

---

## ⚙️ Configuración

### `phpunit.xml`

Configura la BD de tests:

```xml
<php>
    <env name="APP_ENV" value="testing"/>
    <env name="DB_CONNECTION" value="pgsql"/>
    <env name="DB_DATABASE" value="pixel_store_test"/>
    <env name="DB_USERNAME" value="postgres"/>
    <env name="DB_PASSWORD" value="PixelStore2026!"/>
    <env name="CACHE_STORE" value="array"/>
    <env name="QUEUE_CONNECTION" value="sync"/>
    <env name="SESSION_DRIVER" value="array"/>
</php>
```

### `tests/TestCase.php`

Arma la base de tests una sola vez por proceso: carga el schema base si la
base está vacía y después corre todas las migraciones.

```php
abstract class TestCase extends BaseTestCase
{
    private static bool $baseLista = false;

    protected function setUp(): void
    {
        parent::setUp();

        if ($this->app->environment('testing')) {
            $this->prepararBaseDeTests();
        }
    }

    private function prepararBaseDeTests(): void
    {
        if (self::$baseLista) {
            return;
        }

        // 1. Si no hay tablas, carga pgsql-schema.sql con un PDO paralelo.
        //    Ese PDO confirma la carga y DatabaseTransactions no la revierte.
        $this->cargarSchemaSiEstaVacio();

        // 2. Corre las migraciones en una conexión aparte. Con la conexión
        //    por defecto, la transacción del test revertiría el esquema.
        $this->migrar();

        self::$baseLista = true;
    }

    private function migrar(): void
    {
        $porDefecto = config('database.default');

        Config::set('database.connections.pgsql_migraciones', config('database.connections.'.$porDefecto));
        Config::set('database.default', 'pgsql_migraciones');

        try {
            Artisan::call('migrate', [
                '--database' => 'pgsql_migraciones',
                '--force' => true,
                // Las tablas base ya están cargadas: no recargar el dump.
                '--schema-path' => database_path('schema/sin-dump.sql'),
            ]);
        } finally {
            Config::set('database.default', $porDefecto);
            DB::purge('pgsql_migraciones');
        }
    }
}
```

> El schema base (`database/schema/pgsql-schema.sql`) solo crea las tablas:
> las migraciones son las que dejan el esquema al día. Por eso se corren
> siempre después de la carga, y no se cargan dos veces.

---

## 📝 Cómo escribir un test

### Estructura básica

```php
<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Tests\TestCase;

class MiNuevoTest extends TestCase
{
    use DatabaseTransactions;  // Rollback automático

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\RoleSeeder::class);
    }

    public function test_algo_especifico(): void
    {
        // Arrange
        $admin = User::where('email', 'admin@pixelstore.com')->first();

        // Act
        $response = $this->actingAs($admin)->get('/dashboard');

        // Assert
        $response->assertOk();
        $response->assertSee('Dashboard');
    }
}
```

### Reglas

1. **Usar `DatabaseTransactions`** en lugar de `RefreshDatabase` (más rápido, no carga schema cada vez)
2. **Seedear en `setUp()`** solo los seeders necesarios
3. **Un test = una verificación** (idealmente)
4. **Nombres descriptivos**: `test_admin_puede_crear_producto` (no `testCreate`)
5. **No usar `dd()` ni `dump()`** en los tests

---

## 🎯 Tipos de tests

### 1. Feature tests (HTTP)

Prueban una petición HTTP end-to-end:

```php
public function test_admin_puede_crear_producto(): void
{
    $admin = User::where('email', 'admin@pixelstore.com')->first();

    $response = $this->actingAs($admin)->post(route('admin.productos.store'), [
        'nombre' => 'Producto Test',
        'categoria_id' => 1,
        'precio_unitario' => 100,
        'stock' => 10,
        'umbral_alerta' => 3,
    ]);

    $response->assertRedirect(route('admin.productos.index'));
    $this->assertDatabaseHas('productos', ['nombre' => 'Producto Test']);
}
```

### 2. Unit tests (aislados)

Prueban una clase o método específico:

```php
public function test_inventory_service_rechaza_stock_negativo(): void
{
    $this->expectException(StockInsuficienteException::class);

    $producto = Producto::factory()->create(['stock' => 5]);
    app(InventoryService::class)->ajustarStock($producto, -10, 'salida');
}
```

### 3. Tests de autorización

```php
public function test_vendedor_no_puede_crear_producto(): void
{
    $vendedor = User::where('email', 'vendedor@pixelstore.com')->first();

    $response = $this->actingAs($vendedor)->post(route('admin.productos.store'), [...]);

    $response->assertForbidden();  // 403
}
```

---

## 🐛 Debugging

### Ver la respuesta completa

```php
$response->dump();
$response->dumpHeaders();
$response->dumpSession();
```

### Detener en un punto

```php
$this->withoutExceptionHandling();  // Muestra excepciones reales
```

### Ver la sesión

```php
$response->assertSessionHas('success');
$response->assertSessionHasErrors('nombre');
```

---

## 📋 Checklist antes de commitear

- [ ] `php artisan test` pasa todo
- [ ] `./vendor/bin/pint --dirty` sin errores
- [ ] Los tests nuevos cubren el caso de éxito
- [ ] Los tests nuevos cubren el caso de error (403, validación)
- [ ] Sin `dd()`, `dump()`, `var_dump()` en el código
- [ ] Sin tests comentados

---

## 🎯 Comandos útiles

```bash
# Tests en paralelo (más rápido)
php artisan test --parallel

# Detener al primer fallo
php artisan test --stop-on-failure

# Solo tests que fallaron la última vez
php artisan test --only-failures

# Con cobertura HTML
php artisan test --coverage-html coverage/

# Filtrar por nombre de grupo
php artisan test --group=slow
```

---

## ➡️ Siguiente paso

- [05 — Sprint 1](05-sprint-01.md) para ver qué se ha testeado
- [08 — Despliegue](08-despliegue.md) para ver cómo desplegar con confianza
