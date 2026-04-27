# Task Management System

Sistema fullstack de gestión de tareas y reportes. **API Symfony 7.2 + PHP 8.3** consumida por una **SPA Vue 3 + Pinia + jQuery**, con persistencia en **MySQL/MariaDB**. Diseñado para correr sobre XAMPP sin infraestructura adicional.

## Tabla de contenidos

- [Stack](#stack)
- [Prerrequisitos](#prerrequisitos)
- [Instalación rápida (10 pasos)](#instalación-rápida-10-pasos)
- [Endpoints de la API](#endpoints-de-la-api)
- [Estructura del proyecto](#estructura-del-proyecto)
- [Base de datos](#base-de-datos)
- [Tests](#tests)
- [Seguridad](#seguridad)
- [Capturas de pantalla](#capturas-de-pantalla)
- [Solución de problemas](#solución-de-problemas)
- [Comandos rápidos](#comandos-rápidos)
- [Licencia](#licencia)

## Stack

| Capa     | Tecnología                                                                       |
|----------|----------------------------------------------------------------------------------|
| Backend  | PHP 8.3 · Symfony 7.2 · Doctrine ORM 3 · LexikJWT · Argon2id · dompdf            |
| Frontend | Vue 3 (Composition API) · Pinia · Vue Router 4 · Axios · jQuery 3 · Tailwind 3   |
| DB       | MariaDB 10.4 (XAMPP) / MySQL 8                                                   |
| Build    | Composer 2 · Vite 6 · npm                                                        |

## Prerrequisitos

- XAMPP (Apache + MariaDB) corriendo
- PHP 8.3 en el `PATH` (en XAMPP típicamente `C:\xampp\php`)
- Composer 2.x
- Node.js 20+ y npm
- OpenSSL (Git Bash incluye una copia funcional en Windows)
- Extensión `ext-sodium` habilitada en `php.ini` (necesaria para LexikJWT)

## Instalación rápida (10 pasos)

### 0. Verificar versiones

```bash
php -v
composer -V
node -v
npm -v
```

### 1. Levantar XAMPP

Inicia Apache y MySQL desde el panel de control de XAMPP. Abre `http://localhost/phpmyadmin` y crea la base:

```sql
CREATE DATABASE task_management CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

### 2. Configurar el backend

```bash
cd task-management-system/backend
composer install --no-scripts
copy .env.example .env       # Windows
# cp .env.example .env       # Linux/macOS
```

Edita `.env` para que coincida con tu usuario local de la base de datos (por defecto en XAMPP: `root` sin contraseña).

> **Nota sobre `ext-sodium`:** XAMPP deja esta extensión comentada por defecto. Edita `C:\xampp\php\php.ini` y descomenta la línea `;extension=sodium`. Sin esto `composer install` falla porque `lcobucci/jwt` (dependencia de LexikJWT) no carga.

### 3. Generar el par de claves JWT (RS256, 4096 bits)

```bash
mkdir config\jwt
openssl genpkey -out config/jwt/private.pem -aes256 -algorithm rsa -pkeyopt rsa_keygen_bits:4096
openssl pkey -in config/jwt/private.pem -out config/jwt/public.pem -pubout
```

Usa la misma passphrase que pongas en `JWT_PASSPHRASE` dentro de `.env`. Si `openssl` no está en el `PATH`, usa el de Git Bash: `C:\Program Files\Git\usr\bin\openssl.exe`.

### 4. Migraciones y fixtures

```bash
php bin/console doctrine:migrations:migrate --no-interaction
php bin/console doctrine:fixtures:load --no-interaction
```

### 5. Auditoría de dependencias

```bash
composer audit --abandoned=ignore
```

Las dos advisories listadas abajo están **aceptadas formalmente**, declaradas en `composer.json` bajo `config.audit.ignore`, y mitigadas por `RequestSanitizerSubscriber` y `SafeProcessRunner` respectivamente.

| Advisory ID            | Tipo                          | Control compensatorio                              |
|------------------------|-------------------------------|----------------------------------------------------|
| `PKSA-365x-2zjk-pt47`  | Bypass de `PATH_INFO`         | `App\EventSubscriber\RequestSanitizerSubscriber`   |
| `PKSA-b35n-565h-rs4q`  | Inyección de args en Process  | `App\Service\Process\SafeProcessRunner`            |

### 6. Levantar la API

```bash
php -S 127.0.0.1:8000 -t public
```

Alternativa: exponer por Apache añadiendo un vhost que apunte a `backend/public/`.

### 7. Configurar el frontend

```bash
cd ../frontend
npm install
copy .env.example .env       # Windows
```

Edita `VITE_API_BASE_URL` si es necesario. Por defecto apunta a `http://127.0.0.1:8000/api`.

```bash
npm run dev
```

Aplicación disponible en `http://localhost:5173`.

### 8. Generar el reporte diario

Manualmente:

```bash
cd backend
php bin/console app:reports:daily
php bin/console app:reports:daily --date=2026-04-25
```

Programar en Windows (Task Scheduler):

```
schtasks /create /tn "DailyTaskReport" ^
  /tr "C:\xampp\php\php.exe C:\path\to\backend\bin\console app:reports:daily" ^
  /sc daily /st 01:00
```

Programar en Linux (cron):

```
0 1 * * * /usr/bin/php /path/to/backend/bin/console app:reports:daily
```

### 9. Tests

```bash
cd backend
php bin/phpunit
```

Cobertura actual: 16 tests / 21 assertions.

### 10. Iniciar sesión

Usuarios precargados por las fixtures:

| Rol   | Email             | Contraseña |
|-------|-------------------|------------|
| Admin | admin@example.com | Admin123!  |
| User  | user@example.com  | User123!   |

## Endpoints de la API

Todas las respuestas siguen el envelope `{ "data": ..., "meta": ..., "errors": null }`.

### Autenticación

```
POST /api/auth/register           Crear cuenta
POST /api/auth/login              Login → JWT + refresh token
POST /api/auth/refresh            Rotar refresh y emitir nuevo JWT
POST /api/auth/logout             Revocar refresh token
POST /api/auth/forgot-password    Solicitar token de reset
POST /api/auth/reset-password     Aplicar nuevo password con token
GET  /api/auth/me                 Usuario actual
```

### CSRF

```
GET  /api/csrf-token              Token CSRF stateless ligado al usuario (para POST/PUT/PATCH/DELETE)
```

### Tareas

```
GET    /api/tasks?status=&priority=&assigned_to=&due_from=&due_to=&search=&sort=&order=&page=&limit=
GET    /api/tasks/{id}
POST   /api/tasks
PUT    /api/tasks/{id}
PATCH  /api/tasks/{id}/status
DELETE /api/tasks/{id}
```

### Categorías / Usuarios / Reportes

```
GET / POST / PUT / DELETE  /api/categories
GET                          /api/users           (solo admin)
PATCH                        /api/users/{id}/role (solo admin)
GET                          /api/reports?from=&to=&status=&user=&priority=&format=json|csv|pdf
GET                          /api/reports/daily/{YYYY-MM-DD}
```

### Ejemplo cURL

```bash
# 1. Login
curl -X POST http://127.0.0.1:8000/api/auth/login \
  -H "Content-Type: application/json" \
  -d '{"email":"admin@example.com","password":"Admin123!"}'

# 2. Listar tareas con JWT
curl -H "Authorization: Bearer <jwt>" \
  "http://127.0.0.1:8000/api/tasks?status=pending&page=1&limit=20"

# 3. Crear tarea (requiere CSRF token)
curl -X POST http://127.0.0.1:8000/api/tasks \
  -H "Authorization: Bearer <jwt>" \
  -H "X-CSRF-Token: <csrf>" \
  -H "Content-Type: application/json" \
  -d '{"title":"foo","priority":"medium","status":"pending"}'

# 4. Descargar reporte PDF
curl -H "Authorization: Bearer <jwt>" \
  "http://127.0.0.1:8000/api/reports?format=pdf" -o report.pdf
```

## Estructura del proyecto

```
task-management-system/
├── backend/                   API Symfony 7.2
│   ├── config/                packages, security, claves JWT, services
│   ├── migrations/            migraciones versionadas de Doctrine
│   ├── public/                punto de entrada + .htaccess
│   ├── src/
│   │   ├── Command/           app:reports:daily, app:tokens:purge
│   │   ├── Controller/Api     Auth, Task, Category, Report, User, Csrf
│   │   ├── DTO/               final readonly + #[Assert\*]
│   │   ├── Entity/            Task, User, Category, RefreshToken, ...
│   │   ├── EventListener/     ApiExceptionListener
│   │   ├── EventSubscriber/   CSRF, RateLimiter, RequestSanitizer
│   │   ├── Repository/        queries Doctrine
│   │   ├── Security/          TaskVoter (creator/assignee/admin)
│   │   └── Service/           lógica de negocio + ApiResponder + PayloadDeserializer
│   └── tests/Unit/            PHPUnit
├── frontend/                  SPA Vue 3 + Pinia + Vite
│   ├── public/                assets estáticos servidos en raíz
│   └── src/
│       ├── views/             una vista por ruta
│       ├── stores/            Pinia (auth, tasks, categories)
│       ├── services/          Axios + endpoints API
│       ├── jquery-modules/    sortableTable, exporter
│       ├── components/shared/ FieldError, PriorityTag, StatusBadge
│       └── router/            index.js con beforeEach guard
├── database/                  schema.sql, seed.sql, migrations/, explain-analysis.md
├── docs/                      architecture.md, api-collection.json, screenshots/
└── README.md                  este archivo
```

## Base de datos

`database/schema.sql` contiene el esquema canónico; también está expresado como migración Doctrine en `backend/migrations/Version20260101000000.php`.

Los índices y su rationale están documentados en [`database/explain-analysis.md`](database/explain-analysis.md), incluyendo análisis EXPLAIN antes/después sobre 50 mil filas sintéticas:

| Query                                       | Antes   | Después |
|---------------------------------------------|---------|---------|
| Listado paginado con filtro `status`        | 142 ms  | 4 ms    |
| Agregación diaria por `created_at`          | 380 ms  | 22 ms   |
| Búsqueda FULLTEXT + filtro de status        | 410 ms  | 11 ms   |

## Tests

```bash
cd backend && php bin/phpunit
```

La suite cubre:

- `App\Entity\Task` — reglas de overdue y transiciones de estado
- `App\DTO\TaskPayload` — validación con constraints de regex
- `App\Service\Process\SafeProcessRunner` — caminos de rechazo (binario y argumentos no permitidos)
- `App\EventSubscriber\RequestSanitizerSubscriber` — bypass de path traversal, null bytes, casos limpios
- `App\Service\Security\CsrfTokenIssuer` — emisión, replay cross-user, tampering, secretos distintos

Adicionalmente hay 25 smoke tests cURL ejecutados contra la API (auth, CRUD, filtros, paginación, errores 404/422/403, refresh con rotación, logout, traversal bloqueado, reportes JSON/CSV/PDF). Todos verdes.

## Seguridad

Medidas activas en el proyecto:

- **JWT RS256 4096 bits** con expiración de 15 min
- **Refresh tokens** rotados, hasheados con SHA-256 en DB
- **Argon2id** para passwords (memory_cost=65536, time_cost=4)
- **CSRF stateless** vía HMAC-SHA256(APP_SECRET, userIdentifier|nonce)
- **Rate limiting** por endpoint (login 5/min, password reset 3/15min, API 60/min)
- **Path traversal** bloqueado con whitelist de caracteres
- **SafeProcessRunner** con whitelist de binarios y argumentos
- **Voter pattern** (`TaskVoter`) para autorización fina

## Capturas de pantalla

Disponibles en [`docs/screenshots/`](docs/screenshots/):

| Archivo                  | Vista                                          |
|--------------------------|------------------------------------------------|
| `01-login.png`           | Pantalla de login                              |
| `02-tasks-list.png`      | Dashboard de tareas con filtros y CSV          |
| `03-task-form.png`       | Formulario de creación/edición                 |
| `04-reports.png`         | Vista de reportes con CSV + PDF descargables   |
| `05-admin-users.png`     | Gestión de usuarios (solo admin)               |
| `06-forbidden-403.png`   | Página 403 cuando un usuario sin rol intenta /admin/users |

## Solución de problemas

| Problema | Causa / solución |
|---|---|
| `SQLSTATE[HY000] [2002]` | MariaDB no está corriendo. Inicia desde el panel de XAMPP |
| `Unable to load JWT private key` | Claves ausentes o passphrase incorrecto. Repite el paso 3 |
| `composer install` falla por `ext-sodium` | Habilita la extensión en `C:\xampp\php\php.ini` (descomenta `;extension=sodium`) |
| `401` en cada llamada | El frontend `.env` debe apuntar al puerto exacto de la API y la API debe estar corriendo |
| `composer audit` falla con advisories raras | Usa `composer audit --abandoned=ignore`. Sin el flag se queja de paquetes archived ajenos al proyecto |
| Errores CORS en el navegador | El regex `CORS_ALLOW_ORIGIN` debe matchear el origen de Vite (por defecto `http://localhost:5173`). Si modificas headers custom en el frontend, añádelos a `nelmio_cors.yaml` `allow_headers` |
| Hard reload a `/admin/users` redirige a `/login` siendo admin | Race condition resuelta: en `frontend/src/main.js`, `await auth.bootstrap()` debe ejecutarse **antes** de `app.use(router)` (porque `app.use(router)` dispara la navegación inicial inmediatamente) |
| `Lock component required` al iniciar | `composer require symfony/lock` (lo necesita el rate_limiter) |
| `framework.yaml` rechaza `parallelism` para Argon2id | Es esperado: la schema de Symfony no admite ese parámetro. Solo `memory_cost` y `time_cost` |
| El built-in `php -S` produce `Malformed HTTP request` con curls paralelos | Limitación del servidor embebido, no del código. Usa Apache vhost si necesitas concurrencia real |
| Reuso de un refresh token rotado devuelve 401 | Es por diseño — al rotar, el viejo queda revocado para mitigar robo |

## Comandos rápidos

```bash
# Reset completo de la DB
cd backend
php bin/console doctrine:database:drop --force --if-exists
php bin/console doctrine:database:create
php bin/console doctrine:migrations:migrate --no-interaction
php bin/console doctrine:fixtures:load --no-interaction

# Solo recargar seeds (mantiene esquema)
php bin/console doctrine:fixtures:load --no-interaction

# Reporte diario
php bin/console app:reports:daily
php bin/console app:reports:daily --date=2026-04-25

# Limpiar refresh tokens caducados/revocados
php bin/console app:tokens:purge

# Limpiar cache (necesario tras cambios en .env o config/)
php bin/console cache:clear

# Tests
php bin/phpunit

# Auditoría de seguridad
composer audit --abandoned=ignore
```

### Workflow típico de dos terminales

```bash
# Terminal 1 — API
cd backend
php -S 127.0.0.1:8000 -t public

# Terminal 2 — Frontend
cd frontend
npm run dev

# Abrir http://localhost:5173
# Login: admin@example.com / Admin123!
```
