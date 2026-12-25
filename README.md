<div align="center">
  <picture>
    <source media="(prefers-color-scheme: dark)" srcset="public/img/brand/logo-horizontal-white.svg">
    <img src="docs/brand/logo-horizontal.svg" alt="StaffFlow" height="80">
  </picture>

  <p>Gestión de empleados en PHP, construida con arquitectura por capas.</p>

[![Tests](https://github.com/jandrescodes/Aplicacion_Web_PHP/actions/workflows/tests.yml/badge.svg)](https://github.com/jandrescodes/Aplicacion_Web_PHP/actions/workflows/tests.yml)
[![PHP Version](https://img.shields.io/badge/php-%5E8.4-blue.svg)](https://www.php.net/)
[![License](https://img.shields.io/badge/license-MIT-green.svg)](LICENSE)

[Características](#características) · [Capturas](#capturas-de-pantalla) · [Instalación](#instalación) · [Arquitectura](#arquitectura) · [Testing](#testing) · [Seguridad](#seguridad-y-despliegue)

</div>

---

StaffFlow administra **empleados**, **puestos** y **usuarios**, genera cartas de recomendación en PDF y registra una auditoría de las acciones. Está escrito en PHP sobre un MVC propio, sin framework.

Nació como proyecto académico de Ingeniería de Sistemas y evoluciona como práctica de arquitectura por capas, testing y CI.

## Características

**Gestión**

- Dashboard con conteos por módulo y distribución de empleados por puesto.
- Alta, edición y baja de empleados (con foto y CV), puestos y usuarios.
- Carta de recomendación en PDF generada a partir de los datos del empleado.
- Listados con búsqueda, paginación y exportación a PDF, Excel, CSV e impresión.
- Perfil propio: cambio de usuario, correo y contraseña.
- Auditoría de altas, cambios y bajas, visible para administradores.

**Seguridad**

- Contraseñas con bcrypt y límite de intentos de login (5 por usuario, 20 por IP, en 15 minutos).
- Rutas protegidas por rol: puestos, usuarios y auditoría son solo para administradores.
- Protección CSRF en formularios y peticiones AJAX, y consultas preparadas con PDO.
- "Recuérdame" con token rotativo, guardado como hash y revocado al cambiar la contraseña.
- Cabeceras de seguridad y archivos subidos con nombre aleatorio, extensión validada y tope de 10 MB.

**Interfaz**

- Bootstrap 5, Font Awesome, DataTables y SweetAlert2 desde CDN con SRI.
- Accesibilidad: enlace para saltar al contenido, etiquetas ARIA, áreas táctiles de 44 px y respeto de `prefers-reduced-motion`.

## Capturas de pantalla

### Dashboard

![Dashboard](docs/screenshots/dashboard.png)

### Listado de empleados

![Listado de empleados](docs/screenshots/empleados-listado.png)

### Nuevo empleado

![Formulario de nuevo empleado](docs/screenshots/empleados-nuevo.png)

### Carta de recomendación

<div align="center">
  <img src="docs/screenshots/carta-recomendacion.png" alt="Carta de recomendación en PDF" width="500">
</div>

## Instalación

### Requisitos

- PHP 8.4 o superior, con `pdo_mysql`, `mbstring`, `dom` e `iconv`
- Apache con `mod_rewrite` y `AllowOverride` habilitado
- MySQL o MariaDB
- Composer

### Pasos

```bash
git clone https://github.com/jandrescodes/Aplicacion_Web_PHP.git
cd Aplicacion_Web_PHP

composer install

cp .env.example .env   # completa las credenciales de la base de datos y APP_URL

mysql -u root -p -e "CREATE DATABASE staffflow"
mysql -u root -p staffflow < database/schema.sql
mysql -u root -p staffflow < database/seeders.sql   # solo en desarrollo
```

Clona dentro del docroot de Apache y abre `http://localhost/Aplicacion_Web_PHP/public/`. El usuario de prueba es `Administrador`, con contraseña `1234`.

### Variables de entorno

| Variable               | Requerida | Descripción                                      |
| ---------------------- | :-------: | ------------------------------------------------ |
| `APP_URL`              |    Sí     | URL base de la aplicación                        |
| `DB_HOST`              |    Sí     | Host de la base de datos                         |
| `DB_PORT`              |    Sí     | Puerto                                           |
| `DB_DATABASE`          |    Sí     | Nombre de la base de datos                       |
| `DB_USERNAME`          |    Sí     | Usuario                                          |
| `DB_PASSWORD`          |    No     | Contraseña                                       |
| `APP_ENV`              |    No     | `local` registra todo; `production`, `Warning`+  |
| `SESSION_LIFETIME`     |    No     | Minutos de `session.gc_maxlifetime`              |
| `REMEMBER_ME_ENABLED`  |    No     | Activa la cookie "Recuérdame" (`true` / `false`) |
| `REMEMBER_ME_LIFETIME` |    No     | Duración de "Recuérdame" en días                 |

## Arquitectura

```
┌──────────────────────────────────────────────────────────────┐
│ HTTP            routes/ · Http/Controllers · Http/Requests    │
├──────────────────────────────────────────────────────────────┤
│ Aplicación      UseCases · UseCases/DTOs                      │
├──────────────────────────────────────────────────────────────┤
│ Dominio         Domain/Models · Domain/Contracts · Services   │
├──────────────────────────────────────────────────────────────┤
│ Infraestructura Repositories · Infrastructure · config/       │
└──────────────────────────────────────────────────────────────┘
  Transversal: core/ (Router, Container, View, Security, EventDispatcher)
```

**Petición POST:** `Router` (guardas) → `Controller` → `Request` DTO (valida) → `UseCase` → `Service` → `Repository` → base de datos.

**Auditoría:** `UseCase` → evento de dominio → `AuditListener` → `AuditService` → tabla `audit_log`. Los casos de uso no conocen la auditoría.

El detalle de cada capa está en [`CLAUDE.md`](CLAUDE.md).

## Testing

Pruebas unitarias con PHPUnit, sin base de datos, y análisis estático con PHPStan nivel 5 (con baseline).

```bash
composer test      # PHPUnit
composer analyse   # PHPStan
```

GitHub Actions ejecuta las pruebas con PHP 8.4 en cada push y pull request a `master`.

## Stack

| Paquete            | Uso                            |
| ------------------ | ------------------------------ |
| `dompdf/dompdf`    | Generación de PDF              |
| `vlucas/phpdotenv` | Variables de entorno           |
| `monolog/monolog`  | Logs con rotación diaria       |
| `phpunit/phpunit`  | Pruebas unitarias (desarrollo) |
| `phpstan/phpstan`  | Análisis estático (desarrollo) |

## Seguridad y despliegue

- El proyecto vive dentro del docroot: los `.htaccess` de la raíz, de `public/` y de `public/storage/uploads/` son controles de seguridad. En otro servidor, replica sus reglas en el vhost o saca la aplicación del docroot.
- No importes `database/seeders.sql` en producción: crea un administrador con una contraseña pública.
- `storage/logs/` contiene trazas completas y no debe ser accesible desde la web. Los logs se conservan 14 días.
- No hay migraciones: al actualizar una base existente, aplica a mano los cambios de `database/schema.sql`.

## Contribuir

Revisa [CONTRIBUTING.md](CONTRIBUTING.md) antes de abrir un pull request.

## Licencia

Distribuido bajo licencia [MIT](LICENSE).

---

<div align="center">
  <p>&copy; 2026 Jose Andrés Meneces López</p>
</div>
