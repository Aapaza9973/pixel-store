# 🖥️ Pixel Store — Sistema de Ventas e Inventario

![Laravel](https://img.shields.io/badge/Laravel-13-FF2D20?style=flat-square&logo=laravel&logoColor=white)
![PHP](https://img.shields.io/badge/PHP-8.3-777BB4?style=flat-square&logo=php&logoColor=white)
![PostgreSQL](https://img.shields.io/badge/PostgreSQL-18-4169E1?style=flat-square&logo=postgresql&logoColor=white)
![Tailwind](https://img.shields.io/badge/Tailwind-4-38B2AC?style=flat-square&logo=tailwind-css&logoColor=white)
![Tests](https://img.shields.io/badge/tests-603%20passing-success?style=flat-square)
![License](https://img.shields.io/badge/license-private-red?style=flat-square)

Sistema web de ventas, inventario y catálogo online para **Pixel Store**, tienda de computadoras, laptops, componentes y accesorios tecnológicos en La Paz, Bolivia.

<p align="center">
  <img src="public/images/logo/pixel-logo-horizontal.png" alt="Pixel Store" width="500">
</p>

<p align="center">
  <strong>Todo el mundo tecnológico, pixel a pixel.</strong>
</p>

---

## 📋 Descripción

Plataforma integral que digitaliza la operación completa de la tienda:

- 🛒 **Punto de venta (POS)** con validación de stock en tiempo real
- 📦 **Inventario** con atributos técnicos (socket, RAM, vatios, etc.)
- 🔍 **Trazabilidad** de números de serie vinculados a cliente para garantías
- 📄 **Cotizaciones formales** en PDF con validez configurable
- 🌐 **Catálogo online** con filtros avanzados
- 🧾 **Facturación electrónica** (SIN Bolivia)
- ⚙️ **Motor de compatibilidad** de componentes de PC
- 🎁 **Programa de fidelización** con puntos

---

## 🛠️ Stack Tecnológico

| Capa | Tecnología |
|---|---|
| Backend | PHP 8.3 + Laravel 13 |
| Frontend | Blade + Tailwind CSS + Alpine.js |
| Base de datos | PostgreSQL 18 |
| Build | Vite |
| Permisos | Spatie Laravel-Permission |
| PDF | DomPDF |
| Tests | PHPUnit 12 |

---

## 🚀 Instalación

### Requisitos

| Herramienta | Versión mínima | Versión probada |
|---|:-:|:-:|
| PHP | 8.3 | 8.3.30 |
| Composer | 2.6 | 2.8.x |
| Node.js | 20 | 22.x |
| npm | 10 | 10.x |
| PostgreSQL | 16 | 18.6 |
| Git | 2.40 | 2.4x |

### Pasos

```bash
# 1. Clonar el repositorio
git clone https://github.com/tienda-de-pixeles/pixel-store.git
cd pixel-store

# 2. Instalar dependencias PHP y JS
composer install
npm install

# 3. Configurar entorno
cp .env.example .env
php artisan key:generate
```

**4. Configurar la base de datos** — edita `.env`:

```env
DB_CONNECTION=pgsql
DB_HOST=127.0.0.1
DB_PORT=5432
DB_DATABASE=pixel_store
DB_USERNAME=postgres
DB_PASSWORD=tu_password
```

**5. Crear la base de datos y armar el esquema:**

```bash
# Linux / macOS
psql -U postgres -c "CREATE DATABASE pixel_store WITH ENCODING='UTF8' TEMPLATE=template0;"

# Windows (PowerShell, PostgreSQL 18)
& "C:\Program Files\PostgreSQL\18\bin\psql.exe" -U postgres `
    -c "CREATE DATABASE pixel_store WITH ENCODING='UTF8' TEMPLATE=template0;"

# Armar el esquema (dump + migraciones) y cargar los datos demo
php artisan migrate:fresh --seed
```

> 💡 **Windows**: si `psql` no está en tu PATH, usa la ruta completa como en el ejemplo anterior. Alternativamente, crea la BD desde **pgAdmin** (Query Tool).

> 🗄️ **Cómo se arma el esquema**: en dos partes. `database/schema/pgsql-schema.sql`
> crea las 47 tablas base y las migraciones de `database/migrations/` aplican las
> columnas, los índices y las tablas nuevas. `migrate:fresh` carga el dump y
> después corre todas las migraciones. Ver [docs/03 — Base de datos](docs/03-base-de-datos.md).

**6. Compilar assets:**

```bash
npm run build
```

**7. Levantar el servidor:**

```bash
php artisan serve
```

Acceder a **http://localhost:8000**

---

## 🔐 Autenticación y roles

El panel interno está protegido por login. Cada usuario recibe uno o más roles
(Admin, Vendedor, Cajero, Inventario, Cliente) y los permisos se resuelven con
Spatie Laravel-Permission.

### Roles

| Rol | Puede | Permisos |
|---|---|:-:|
| 👑 **Admin** | Todo el sistema (super-admin vía `Gate::before`) | 75 |
| 💼 **Vendedor** | Ventas, clientes, cotizaciones, caja, pedidos | 17 |
| 💰 **Cajero** | Ventas, clientes, caja | 7 |
| 📦 **Inventario** | Productos, categorías, marcas, atributos, ubicaciones, proveedores, órdenes de compra | 33 |
| 🧑 **Cliente** | Catálogo y sus cotizaciones | 2 |

Se pueden asignar **varios roles** a la vez. La matriz completa rol × permiso está
en [docs/04 — Roles y permisos](docs/04-roles-permisos.md).

### Paneles home

Al iniciar sesión, cada usuario aterriza en el panel de su rol:

| Rol | Panel home |
|---|---|
| 👑 Admin / 💼 Vendedor / 💰 Cajero / 🧑 Cliente | `/dashboard` |
| 📦 Inventario (sin Admin) | `/admin/inventario` |

Un usuario con varios roles que incluya **Admin** siempre va a `/dashboard`.

### Acceso exclusivo al inventario

`/admin/inventario` exige el permiso **`ver inventario`** (middleware
`inventario.access`). Un usuario con rol pero sin ese permiso recibe 403 con un
mensaje propio: `No tiene permisos para acceder al módulo de inventario.`

### Seguridad del login

- Login **email-only**: `email` + `password` (no hay campo usuario).
- **Rate limiting**: 5 intentos / 60 s por `email + IP` (`LoginRequest`).
- Validación en tiempo real en el formulario (Alpine) + mensajes contextuales.
- Tres bloqueos distintos: cuenta desactivada (logout + redirect), sin rol (403)
  y sin permiso de inventario (403).

### Crear un usuario

1. Iniciá sesión como Admin (ver credenciales demo abajo).
2. Entrá a **Admin → Usuarios** (`/admin/usuarios`).
3. **Nuevo usuario** → completá nombre, email, contraseña, teléfono, NIT/CI y roles.
4. El email es único; el usuario puede quedar activo o inactivo.

Desde la ficha de cada usuario podés **editar**, **activar/desactivar**,
**restablecer la contraseña** y abrir su **historial de auditoría**.

> Un usuario **sin ningún rol** no accede a `/admin/*`: recibe 403 (`No tiene
> permisos asignados.`). Sí puede entrar a `/dashboard`, que hoy solo valida
> sesión y cuenta activa (ver `TECH_DEBT.md`). Un usuario **desactivado** no
> puede autenticarse; si se lo desactiva con la sesión abierta, es deslogueado
> en la siguiente request.

### Auditoría

Todas las acciones sensibles quedan en la tabla `logs_auditoria`:

- `login`, `logout` y `login_fallido` (con email intentado e IP)
- `crear_user`, `editar_user`, `eliminar_user` (vía `UserObserver`, sin password)
- `cambiar_roles_user` (roles antes y después)
- `acceso_denegado_sin_rol`

El historial por usuario se ve en `/admin/usuarios/{id}/historial`. El flujo
completo (eventos, listeners y middleware) está en
[docs/02 — Arquitectura](docs/02-arquitectura.md).

### Comandos útiles

```bash
php artisan migrate:fresh --seed   # schema + migraciones + datos demo
php artisan serve                  # servidor de desarrollo
php artisan test                   # suite completa (603 tests)
php artisan test --filter=UserManagementTest
./vendor/bin/pint --dirty          # formateo de código
```

---

## 👤 Usuarios demo

Una vez corridos los seeders (`migrate:fresh --seed`), tendrás estos usuarios disponibles:

| Rol | Email | Password | Panel home |
|---|---|---|---|
| 👑 Admin | `admin@pixelstore.com` | `password` | `/dashboard` |
| 💼 Vendedor | `vendedor@pixelstore.com` | `password` | `/dashboard` |
| 📦 Inventario | `inventario@pixelstore.com` | `password` | `/admin/inventario` |
| 💰 Cajero | `cajero@pixelstore.com` | `password` | `/dashboard` |

> ⚠️ **Solo para desarrollo**. En producción cambiar todas las contraseñas y crear usuarios reales.

---

## 🧪 Tests

```bash
# Correr toda la suite
php artisan test

# Solo un módulo específico
php artisan test --filter=ProductoTest

# Con cobertura (requiere xdebug)
php artisan test --coverage
```

**Estado actual**: ✅ **603 tests passing** (2.427 assertions)

Cobertura por dominio (todos en verde):

| Dominio | Estado |
|---|---|
| Auth (Breeze), login, sesión y verificación | ✅ |
| Usuarios, roles, permisos y auditoría | ✅ |
| Productos (CRUD, filtros, imágenes, similares, alternativas) | ✅ |
| Inventario, ubicaciones y alertas de stock | ✅ |
| POS / Ventas (pagos, descuentos, comprobante, concurrencia) | ✅ |
| Devoluciones | ✅ |
| Cierre de caja y reportes | ✅ |
| Proveedores y órdenes de compra | ✅ |
| Clientes y números de serie | ✅ |
| Catálogo público y favoritos | ✅ |
| Dashboard, perfil y páginas de error | ✅ |

---

## 📊 Estado del proyecto

| Sprint | Módulo | Estado |
|:-:|---|:-:|
| **1** | Inventario completo (productos, categorías, marcas, atributos técnicos, ubicaciones, alertas) | ✅ **100%** |
| **2** | POS, devoluciones, cierre de caja, reportes, cotizaciones, clientes y números de serie | ✅ **100%** |
| **3** | Catálogo público, carrito, checkout y pedidos web (cobro, cupones, envío) | ✅ Implementado · ⏳ SEO/medición y WhatsApp |
| **4** | Proveedores y órdenes de compra | ✅ · Facturación SIN ⏳ |
| **5** | Motor de compatibilidad, IA | ⏳ Pendiente |
