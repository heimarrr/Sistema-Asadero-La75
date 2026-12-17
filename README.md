# Sistema Asadero La 75 — Backend

API REST en **Laravel 12 / PHP 8.2** para el punto de venta del asadero. Autenticación con **Sanctum** (Bearer), autorización por rol mediante `RolMiddleware` y almacenamiento en MySQL/MariaDB.

## Requisitos

- PHP 8.2 con extensiones `pdo_mysql`, `mbstring`.
- Composer 2.
- MySQL 8 / MariaDB 10.4 o superior.
- Node 20+ solo si se construyen assets (la API no lo requiere).

## Instalación

```bash
composer install
cp .env.example .env
php artisan key:generate
# Crear la base de datos indicada en DB_DATABASE e importar el esquema/datos iniciales
php artisan serve
```

El esquema de negocio está versionado en `database/migrations/2026_06_17_000001_create_asadero_business_tables.php` (idempotente) y los índices en `fecha` en la migración posterior. Los datos iniciales realistas se cargan con `Database\Seeders\AsaderoSeeder` (roles, usuarios con nombres con tilde, 18 productos, 3 proveedores, compras y ventas de los últimos 7 días). El dump `Database/asadero_la75.sql` y `database/sql/asadero_ci.sql` se conservan solo como referencia/atajo para CI.

## Variables de entorno

Copiar `.env.example`. Los valores sensibles (`APP_KEY`, contraseñas) no se versionan. Para pruebas locales se usa `.env.testing` (ignorado por Git) con la base `asadero_la75_testing`.

## Autenticación y roles

- `POST /api/login` devuelve un token Bearer con expiración (`SANCTUM_EXPIRATION`, 720 min por defecto).
- `POST /api/logout` revoca el token actual; `GET /api/me` devuelve el usuario autenticado.
- Roles: **1 Administrador**, **2 Cajero**, **3 Compras**.
  - Admin: usuarios, roles, proveedores, categorías, compras, ventas y productos (escritura).
  - Cajero: ventas y lectura de productos.
  - Compras: proveedores, categorías, compras y productos (escritura).
- Las respuestas de error usan `{success:false, message, code, data:null}`. Los errores de validación mantienen el formato estándar de Laravel.

## Endpoints principales

| Método | Ruta | Permiso |
|---|---|---|
| POST | `/api/login`, `/api/logout`, `/api/me` | público / autenticado |
| GET, POST, DELETE | `/api/ventas` | roles 1, 2 |
| GET, POST, DELETE | `/api/compras` | roles 1, 3 |
| GET, POST, PUT, DELETE | `/api/productos` | GET 1,2,3 · escritura 1,3 |
| GET, POST, PUT, DELETE | `/api/usuarios`, `/api/roles` | rol 1 |
| GET, POST, PUT, DELETE | `/api/proveedores`, `/api/categorias` | roles 1, 3 |

Ventas y compras **no exponen** `PUT/PATCH`: no son operaciones editables.

## Reglas de inventario vigentes

- Las compras incrementan el stock del producto comprado; no existe la regla "Pollo crudo → Pollo asado" (fue retirada por inalcanzable).
- La anulación de una compra se rechaza si el stock ya fue consumido; nunca fuerza el saldo a cero.
- Las ventas validan y bloquean stock con `lockForUpdate()` dentro de una transacción.
- Solo se venden productos `tipo='venta'`, activos y con `precio_venta > 0`.
- `stock_actual` no se edita desde el CRUD; las altas de producto nacen con stock 0.
- La fecha de negocio se calcula en servidor en `America/Bogota`.

## Pruebas

```bash
php artisan test                 # 115 pruebas, 694 aserciones
php artisan test --testsuite=Unit
```

La suite completa requiere la base de prueba `asadero_la75_testing`. Para reconstruirla desde cero: crear la base vacía y ejecutar `APP_ENV=testing php artisan migrate --seed --force`. En CI se aprovisiona automáticamente con `database/sql/asadero_ci.sql` (generado desde la BD sembrada, sin tokens ni PII real) y se ejecuta `php artisan test` completo.

## Despliegue y limitaciones conocidas

- `Dockerfile` usa `php -S` (monoproceso); no hay disparador de `schedule:run` verificado: la poda diaria de tokens (`routes/console.php`) requiere que la plataforma ejecute el scheduler.
- Configurar `APP_DEBUG=false` y CORS con los orígenes reales en producción.
- `trustProxies(at: '*')` es una decisión documentada en `docs/DECISIONS.md`: revisar la topología real del proxy antes de cambiarla.
- Documentación adicional: `../docs/DECISIONS.md`, `../docs/PROGRESS.md` y `../auditoria/informes/PROJECT_ASSESSMENT_V2.md` (auditoría).