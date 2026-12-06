<div align="center">
  <h1>Sistema de Gestión Empresarial PHP</h1>
  <p>Aplicación web construida con arquitectura por capas en PHP, enfocada en la mantenibilidad, escalabilidad y una experiencia de usuario moderna.</p>

[![PHP Version](https://img.shields.io/badge/php-%5E8.1-blue.svg)](https://www.php.net/)
[![License](https://img.shields.io/badge/license-MIT-green.svg)](LICENSE)
[![Architecture](https://img.shields.io/badge/architecture-Layered-orange.svg)](#arquitectura)
[![Tests](https://github.com/jandrescodes/Aplicacion_Web_PHP/actions/workflows/tests.yml/badge.svg)](https://github.com/jandrescodes/Aplicacion_Web_PHP/actions/workflows/tests.yml)

</div>

---

## Descripción

Sistema integral para la gestión de recursos humanos: control de **empleados**, **puestos de trabajo** y **usuarios del sistema**, con generación de cartas de recomendación en PDF y registro de auditoría de acciones.

> **Origen del proyecto:** nació como proyecto académico de Ingeniería de Sistemas. Se mantiene y evoluciona activamente aplicando prácticas de arquitectura por capas, testing y CI — abierto a sugerencias y contribuciones.

## Capturas de pantalla

### Dashboard

Métricas de conteo por módulo y distribución de empleados por puesto al iniciar sesión.

![Dashboard](docs/screenshots/dashboard.png)

---

### Listado de empleados

Tabla con búsqueda, paginación y exportación de reportes (PDF, Excel, CSV, impresión) vía DataTables.

![Listado de empleados](docs/screenshots/empleados-listado.png)

---

### Nuevo empleado

Formulario de registro con carga de foto y CV.

![Formulario de nuevo empleado](docs/screenshots/empleados-nuevo.png)

---

### Carta de recomendación (PDF)

Generada con dompdf a partir de los datos del empleado, se abre inline en el navegador.

<div align="center">
  <img src="docs/screenshots/carta-recomendacion.png" alt="Carta de recomendación" width="500">
</div>

## Arquitectura

La aplicación usa un framework PHP propio con Composer PSR-4 y separación estricta de responsabilidades por capas:

```
┌─────────────────────────────────────────────────────────────┐
│  HTTP Layer                                                  │
│  routes/web.php              ← Container->resolve(Ctrl)     │
│  app/Http/Controllers/       ← un controller por módulo     │
│  app/Http/Requests/          ← DTOs tipados desde $_POST    │
│  app/Middleware/AuthMiddleware                               │
└──────────────────────────┬──────────────────────────────────┘
                           │ OperationResult / typed Requests
┌──────────────────────────▼──────────────────────────────────┐
│  Application Layer                                           │
│  app/UseCases/               ← orquesta sin awareness HTTP  │
│  app/UseCases/DTOs/          ← OperationResult              │
└──────────────────────────┬──────────────────────────────────┘
                           │ Domain Models / Contracts
┌──────────────────────────▼──────────────────────────────────┐
│  Domain Layer                                                │
│  app/Domain/Models/          ← POPOs (Employee, Position…)  │
│  app/Domain/Contracts/       ← interfaces de repositorio    │
│  app/Services/               ← lógica de negocio + OperationResult
└──────────────────────────┬──────────────────────────────────┘
                           │ PDO / archivos
┌──────────────────────────▼──────────────────────────────────┐
│  Infrastructure Layer                                        │
│  app/Repositories/           ← implementan los contratos    │
│  app/Infrastructure/         ← EmployeeFileStorage          │
│  config/Database.php         ← PDO singleton                │
└─────────────────────────────────────────────────────────────┘
  Cross-cutting: core/Container · Router · View · Flash · Security · EventDispatcher
  Config:        config/AppLogger.php (Monolog singleton) · config/events.php (listener registration)
```

**Flujo de una petición POST:**
`index.php` → `Router (guardas declarativas)` → `Controller` → `XxxRequest::fromArray($_POST)` → `validate()` → `UseCase (IDs explícitos)` → `Service` → `Repository` → DB

**Flujo de auditoría (cross-cutting via eventos):**
`UseCase` → `EventDispatcher::dispatch(EventoPOPO)` → `AuditListener::handle*()` → `AuditService` → `audit_log`

## Características

- Dashboard de inicio con métricas de conteo por módulo y distribución de empleados por puesto (Bootstrap progress bars, sin librerías de gráficas)
- Arquitectura por capas clásica: HTTP → Application → Domain → Infrastructure
- DI Container liviano con resolución por reflexión (`core/Container.php`)
- Request DTOs tipados — solo campos enviados; IDs de ruta/sesión y `$_FILES` se resuelven en el controller
- Domain Models como POPOs con `fromRow()` / `toArray()`
- Interfaces de repositorio para inversión de dependencias
- Variables de entorno cargadas con `vlucas/phpdotenv` (validación de requeridas en bootstrap)
- Logging estructurado con Monolog — rotación diaria en `storage/logs/app.log`, 14 días de retención
- Autenticación con `password_hash` / `password_verify` y sesiones PHP; migración automática de contraseñas en texto plano a bcrypt en el primer login
- Login con tarjeta centrada verticalmente sin recortes, animación de fondo continua (con soporte de `prefers-reduced-motion`), paleta clara fija (sin tema oscuro) y accesibilidad (labels, `autocomplete`, iconos decorativos `aria-hidden`)
- Accesibilidad aplicada en todas las vistas: skip link al contenido principal, `scope="col"` en tablas, `aria-label` en botones/links solo-ícono, formularios con validación nativa (`needs-validation`), SRI en todos los assets CDN, alt text descriptivo en imágenes
- Guardas declarativas en `routes/web.php`: rutas `auth` y `admin`; `is_admin` se normaliza a bool y nunca se infiere del nombre de usuario
- Perfil de usuario: cambio de nombre de usuario, correo y contraseña con verificación de contraseña actual; actualiza `$_SESSION['usuario']` si cambia el nombre
- "Recuérdame" con token rotante almacenado hasheado en DB y cookie `HttpOnly`/`SameSite=Lax`; el token se revoca al cambiar la contraseña (propia o por un admin) y al cerrar sesión
- Límite de intentos de login: 5 fallos por usuario o 20 por IP en 15 minutos (`login_attempts`)
- Subidas de foto/CV limitadas a 10 MB por archivo; los archivos nuevos se limpian si falla el alta/actualización y los archivos previos solo se borran tras eliminar la fila
- Cabeceras de seguridad (`X-Frame-Options`, `nosniff`, `Referrer-Policy`, `Permissions-Policy`, CSP parcial y HSTS bajo HTTPS) y `.htaccess` que bloquea `.env`, `vendor/`, `database/` y logs, y desactiva PHP en `public/storage/uploads/`
- Puestos, usuarios y auditoría son solo para administradores; un admin no puede eliminar su propia cuenta
- Protección CSRF en formularios y peticiones AJAX (meta tag + header)
- Eliminación asíncrona con AJAX + SweetAlert2 sin recargar la página
- Notificaciones Flash integradas con SweetAlert2 con mensajes específicos por módulo y acción
- DataTables con búsqueda, paginación, diseño responsivo y exportación de reportes (PDF, Excel, CSV, impresión) con botón de visibilidad de columnas
- Generación de cartas de recomendación en PDF con dompdf (abre inline en el visor del navegador)
- Prevención de SQL injection con sentencias preparadas PDO
- Auditoría de acciones: registro append-only de create/update/delete por entidad y usuario (`audit_log`); vista admin en `GET /auditoria` con DataTables y exportación
- EventDispatcher propio (sin librerías): desacopla UseCases de `AuditService` mediante eventos de dominio (POPOs en `app/Domain/Events/`) y un `AuditListener`; los UseCases emiten eventos, el listener los traduce a llamadas de auditoría

## Testing

Suite de tests unitarios con **PHPUnit 10.5** — sin base de datos; las pruebas de almacenamiento usan directorios temporales aislados.

```bash
# Correr todos los tests
composer test

# La suite configurada contiene únicamente pruebas Unit
composer test:unit

# Análisis estático nivel 5 (con baseline)
composer analyse
```

| Capa            | Estrategia                                                      | Archivos                    |
| --------------- | --------------------------------------------------------------- | --------------------------- |
| Domain Models   | Unit puro                                                       | `tests/Unit/Domain/Models/` |
| Request DTOs    | Unit puro                                                       | `tests/Unit/Http/Requests/` |
| OperationResult | Unit puro                                                       | `tests/Unit/UseCases/DTOs/` |
| Services        | Unit con mocks de repositorios y pruebas de almacenamiento real | `tests/Unit/Services/`      |
| UseCases        | Unit con mock del Service                                       | `tests/Unit/UseCases/`      |

El workflow de GitHub Actions corre la suite en PHP 8.2 y 8.3 en cada push y pull request a `master`.

## Dependencias

| Paquete            | Versión | Uso                                        |
| ------------------ | ------- | ------------------------------------------ |
| `dompdf/dompdf`    | ^3.1    | Generación de PDF (carta de recomendación) |
| `vlucas/phpdotenv` | ^5.6    | Carga y validación de variables de entorno |
| `monolog/monolog`  | ^3.10   | Logging estructurado con rotación de logs  |
| `phpstan/phpstan`  | ^2.4    | Análisis estático nivel 5 con baseline     |

Todas las dependencias se instalan con `composer install`.

## Instalación

**Requisitos:** PHP 8.1+, Apache/Nginx, MySQL/MariaDB, Composer.

```bash
# 1. Copiar y configurar el entorno
cp .env.example .env
# Editar .env con credenciales DB y APP_URL

# 2. Instalar dependencias
composer install

# 3. Importar base de datos
mysql -u root -p your_db < database/schema.sql
mysql -u root -p your_db < database/seeders.sql
```

Apuntar el servidor web a `public/` o acceder vía `http://localhost/Aplicacion_Web_PHP/public/`.

### Variables de entorno

Definidas en `.env` (ver `.env.example`):

| Variable               | Requerida | Descripción                                                      |
| ---------------------- | :-------: | ---------------------------------------------------------------- |
| `APP_ENV`              |     ✔     | `local` o `production` — controla el nivel mínimo de logging     |
| `APP_URL`              |     ✔     | URL base de la aplicación (validada en el bootstrap)             |
| `SESSION_LIFETIME`     |           | Minutos de `session.gc_maxlifetime` (sin chequeo de inactividad) |
| `REMEMBER_ME_ENABLED`  |           | Habilita/deshabilita la cookie "Recuérdame" (`true`/`false`)     |
| `REMEMBER_ME_LIFETIME` |           | Duración del token "Recuérdame" en días                          |
| `DB_HOST`              |     ✔     | Host de MySQL/MariaDB                                            |
| `DB_PORT`              |     ✔     | Puerto de la base de datos                                       |
| `DB_DATABASE`          |     ✔     | Nombre de la base de datos                                       |
| `DB_USERNAME`          |     ✔     | Usuario de la base de datos                                      |
| `DB_PASSWORD`          |           | Contraseña de la base de datos                                   |

Las variables marcadas como requeridas son validadas por `vlucas/phpdotenv` en el arranque — la aplicación no inicia si faltan.

## Logs

Los logs de la aplicación se escriben en `storage/logs/app.log` con rotación diaria (14 archivos).

- En `APP_ENV=local` se registran desde nivel `Debug`; en producción solo `Warning` en adelante.
- Los errores fatales y excepciones no atrapadas se registran automáticamente desde el bootstrap.

## Despliegue y seguridad

- El proyecto completo vive dentro del docroot de Apache: el `.htaccess` de la raíz (`Require all denied`) y el de `public/` (`Require all granted`) son controles de seguridad y requieren `AllowOverride` habilitado. En otro servidor, replicar las reglas en el vhost o sacar la app del docroot.
- No importar `database/seeders.sql` en producción: crea un admin con contraseña conocida.
- Los logs en `storage/logs/` contienen trazas completas; nunca deben ser accesibles desde la web.

## Frontend

- Bootstrap 5 + FontAwesome 6 (CDN)
- jQuery + DataTables 1.13 + Buttons 2.3 (exportación PDF/Excel/CSV/Print + visibilidad de columnas) — cargado **solo** en páginas con tabla de listado (flag `$needDataTables`, default `false` en `Core\View`); todos los scripts CDN con `integrity`+`crossorigin`+`defer`
- SweetAlert2 (`defer`); confirmaciones de borrado con `didClose` que restaura el foco al botón disparador
- Login: jQuery cargado al final del `<body>`; animación continua en `main.js` (`.square`, `.circle`, `.triangle`) tras `prefers-reduced-motion`; sin tema oscuro — ver `CLAUDE.md` → _Login frontend_
- Accesibilidad: skip link, `scope="col"`, `aria-hidden`/`aria-label` descriptivo (incluye el nombre de la entidad) en íconos y botones, `aria-describedby` en inputs de archivo, SRI/defer en assets, validación nativa de formularios, áreas táctiles de 44px en acciones de tabla — ver `CLAUDE.md` → _Accessibility conventions_
- CSS del dashboard usa tokens de Bootstrap (`var(--bs-*)`), no colores hard-coded (excepto los tokens `--login-*`/`--shape-*` del login)

## Base de datos

Tablas: `tbl-empleados`, `tbl-puestos`, `tbl-usuarios` (los guiones requieren comillas en SQL), `audit_log`, `login_attempts`.  
`tbl-usuarios` incluye `remember_token` y `remember_token_expires` para "Recuérdame", e `is_admin TINYINT(1)` para control de acceso por rol.  
`audit_log` es append-only (`id`, `user_id` NULL, `action` ENUM, `entity` ENUM, `entity_id` NULL, `created_at`); `user_id` sin FK para sobrevivir borrados de usuario.  
`Nombreusuario` y `Correo` tienen restricciones `UNIQUE`; `UserService` valida antes del INSERT/UPDATE para devolver mensajes claros.

`login_attempts` usa índices por usuario/fecha, IP/fecha y fecha para consultas y purge.

En una BD existente, aplica los `ALTER TABLE` correspondientes tras actualizar `database/schema.sql` (incluida la restricción única de usuario).

Archivos subidos en `public/storage/uploads/` tienen nombre aleatorio, extensión validada y tope de 10 MB por archivo; `.htaccess` impide ejecutar PHP. Los assets por defecto (`user-default.jpg`, `cv_default.pdf`) están protegidos contra borrado accidental.

## Cómo contribuir

Las contribuciones son bienvenidas. Antes de abrir un PR, revisa [CONTRIBUTING.md](CONTRIBUTING.md) para la guía de entorno, convenciones de commits y checklist de tests.

## Licencia

Distribuido bajo licencia [MIT](LICENSE).

---

<div align="center">
  <p>&copy; 2026 Desarrollado por <b>Jose Andres Meneces Lopez</b> - Proyecto de Ingeniería de Sistemas</p>
</div>
