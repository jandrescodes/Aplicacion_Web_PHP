# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Running the Application

- **Stack**: XAMPP (Apache + MySQL). The app runs at `http://localhost/Aplicacion_Web_PHP/public/`.
- **Start XAMPP**: `sudo /opt/lampp/lampp start`
- **Apache logs**: `/opt/lampp/logs/error_log`
- **PHP errors**: Check Apache error log or enable `display_errors` in `/opt/lampp/etc/php.ini`
- **App logs**: `storage/logs/app.log` (Monolog, daily rotation)

## Setup

```bash
cp .env.example .env
# Edit .env with DB credentials and APP_URL
composer install
```

Import the schema and seed data:

```bash
mysql -u root -p your_db < database/schema.sql
mysql -u root -p your_db < database/seeders.sql
```

Autoloading is handled by Composer PSR-4. Run `composer dump-autoload` after adding new classes.

## Architecture

This is a custom PHP MVC framework using Composer PSR-4 autoloading (no manual `require_once`).

**Request lifecycle:**

1. `public/index.php` — front controller; loads `vendor/autoload.php`, initializes `vlucas/phpdotenv` (validates required env vars), builds `Config\AppLogger` (Monolog), builds `Core\Container`, registers bindings from `config/container.php`, dispatches
2. `routes/web.php` — resolves all HTTP controllers via `$container->resolve(XController::class)`, maps routes, and assigns explicit `public`, `auth`, or `admin` guard metadata
3. `core/Router.php` — matches URI to handler; also serves static files from `public/`

**Layer responsibilities:**

| Layer          | Path                                | Role                                                                                                                           |
| -------------- | ----------------------------------- | ------------------------------------------------------------------------------------------------------------------------------ |
| HTTP           | `app/Http/Controllers/`             | One controller per module; validates CSRF, builds Request DTOs, calls UseCases, renders views                                  |
| HTTP           | `app/Http/Requests/`                | Typed DTOs built from submitted `$_POST` fields; `fromArray()` + `validate()` — route/session IDs and `$_FILES` stay at the controller boundary |
| Application    | `app/UseCases/`                     | Orchestrates domain logic; receives typed Requests and explicit IDs/files, returns `OperationResult`; no HTTP awareness |
| Application    | `app/UseCases/DTOs/`                | `OperationResult` — typed result shared by UseCases and mutation Services                           |
| Domain         | `app/Domain/Models/`                | POPOs (`Employee`, `Position`, `User`); `fromRow(array): self` + `toArray(): array`                                            |
| Domain         | `app/Domain/Contracts/`             | Repository interfaces (`EmployeeRepositoryInterface`, etc.)                                                                    |
| Domain         | `app/Services/`                     | Business logic over repository contracts; mutation methods return `OperationResult`                                           |
| Infrastructure | `app/Repositories/`                 | PDO queries; implement the repository contracts                                                                                |
| Infrastructure | `app/Infrastructure/`               | `EmployeeFileStorage` — file upload and deletion                                                                               |
| Infrastructure | `config/Database.php`               | PDO singleton (`Config\Database::getConnection()`); reads from `$_ENV`                                                         |
| Infrastructure | `config/AppLogger.php`              | Monolog singleton (`Config\AppLogger::getInstance()`); logs to `storage/logs/app.log`                                          |
| Cross-cutting  | `core/Container.php`                | Lightweight DI container; resolves dependencies via `ReflectionClass`; used only in bootstrap                                  |
| Cross-cutting  | `core/`                             | `Router`, `View`, `Flash`, `Security`, `ErrorPage`                                                                             |
| Cross-cutting  | `app/Middleware/AuthMiddleware.php` | Checks `$_SESSION['logueado']`, falls back to `AuthUseCase::handleRememberLogin()`                                             |

**Environment variables:**
`vlucas/phpdotenv` loads `.env` in `public/index.php` before anything else. It validates that `APP_URL`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME` are present, and checks types for `REMEMBER_ME_ENABLED` (boolean) and `REMEMBER_ME_LIFETIME` (integer). All code reads env vars directly from `$_ENV['KEY']`.

**DI Container:**
`config/container.php` registers bindings: `PDO` as singleton via closure, and the three repository interface → concrete class mappings. The Container is only used in bootstrap (`public/index.php` and `routes/web.php`) — never injected into domain or application classes.

**Logging:**
`Config\AppLogger::getInstance()` returns a Monolog `Logger`. Logs rotate daily in `storage/logs/` and are kept for 14 days. In `APP_ENV=local` all levels from `Debug` up are logged; in production only `Warning` and above. Fatal errors and unhandled exceptions are automatically logged from the bootstrap shutdown handler and catch block.

**Request DTOs pattern:**

```
Controller POST method:
  1. hasValidCsrfToken()              — CSRF check (form field or AJAX header)
  2. XxxRequest::fromArray($_POST)    — build typed DTO
  3. $req->validate()                 — validate; Flash + redirect on errors
  4. $useCase->action($id, $req)      — pass target/session IDs separately
  5. check OperationResult->success   — render or redirect
```

Request DTOs contain submitted scalar fields only. Target record IDs and employee position IDs come from the controller and are explicit UseCase arguments; profile user IDs come from the session and are explicit arguments. Employee upload arrays are extracted by the controller from `$_FILES` and passed as named file arguments, never as the superglobal.

**Rendering:**
`Controller::renderWithLayout()` delegates to `Core\View::renderWithLayout()`, which wraps views with `resources/views/layout/{header,module_header,footer}.php`. Page metadata (title, breadcrumbs, icon) is built via `pageHeaderData()` and `moduleBreadcrumbs()` on the base `Controller`.

**Intelephense false positives:** Variables like `$public_base`, `$nombreUsuario`, `$flash`, `$csrfToken` in layout views, and `$nombreCompleto`, `$puesto`, `$fechaIngreso`, `$diferencia`, `$fechaActual` in `recommendation_letter.php`, will show as "undefined" in the IDE because they come from `extract($data)` inside `View::render()`. These are not real errors.

## Security

**CSRF Protection:**

- **Forms**: include a hidden `csrf_token` field; use `Security::getCsrfToken()` to generate it
- **AJAX**: read the token from the `<meta name="csrf-token">` tag in the layout and send it as `X-CSRF-Token` header; validate server-side with `Security::isValidCsrfToken()`
- All mutating routes validate CSRF before processing; comparison uses `hash_equals()`

**Route guards:** application routes use generic `Core\GuardedHandler` wrappers in `routes/web.php`. `auth` routes require a logged-in user; `admin` routes require login before checking the admin role; `public` routes remain unguarded. `Core\Router` only invokes callable handlers and exposes guard metadata for route tests, without depending on application controllers.

**Remember Me (cookie persistence):**

- Enabled by default; controlled by `REMEMBER_ME_ENABLED=true` in `.env`
- Cookie lifetime: `REMEMBER_ME_LIFETIME=30` (days)
- **Cookie format**: `{userId}:{plainToken}` — the plain token is never stored; only its `sha256` hash goes into the DB column `remember_token` on `tbl-usuarios`
- **Rotation**: every successful cookie-based login issues a new token and overwrites the old one (token rotation); each cookie-authenticated visit resets the 30-day expiration (sliding session — intentional)
- **Logout**: `AuthUseCase::handleLogout()` revokes the DB token and expires the cookie; `AuthController` calls this via `$this->authUseCase->handleLogout()`
- **Revocation on password change**: `UserService::changePassword()` and `UserService::updateUser()` (when a new password is set) call `UserRepository::clearRememberToken()` after a successful update, so a cookie stolen before the change stops working. Sessions already open are not invalidated (they are never revalidated against the DB)
- **Admin flag on cookie login**: `UserRepository::findByIdWithRememberToken()` selects `is_admin`, so `AuthUseCase::handleRememberLogin()` restores the role from the DB
- `Security::setRememberCookie()` / `clearRememberCookie()` / `getRememberCookie()` in `core/Security.php` manage the raw cookie with `HttpOnly`, `SameSite=Lax`, and `Secure` (auto-detected from `$_SERVER['HTTPS']`)
- Schema columns added to `tbl-usuarios`: `remember_token VARCHAR(64) NULL`, `remember_token_expires DATETIME NULL`

**Password hashing:**

- `AuthService::authenticate()` auto-migrates plain-text passwords to bcrypt on the first successful login — do not add migration logic elsewhere
- `UserService` always calls `password_hash()` on create and update
- PHP 8.4 usa coste bcrypt 12 por defecto; `authenticate()` rehashea los hashes de coste 10 al iniciar sesión con contraseña (`password_needs_rehash()`)
- The seeder (`database/seeders.sql`) stores bcrypt hashes; comments above the INSERT lines show the plain-text values for local dev reference

**Login throttle:** `AuthUseCase::handleLogin()` calls `LoginThrottleService::attempt()` before verifying credentials: it records the attempt first, counts including it, and deletes the row again if the limit is exceeded; a success clears that username (`reset()`). Record-then-count is what keeps parallel requests from all passing the check before any of them leaves a row. Limits: 5 failures per typed username (trim + lowercase, 255 chars) and 20 per `$_SERVER['REMOTE_ADDR']` within 900 s, stored in `login_attempts` (`LoginAttemptRepository`, bound to `LoginAttemptRepositoryInterface` in `config/container.php`). Every attempt purges rows older than the window. `X-Forwarded-For` is deliberately not trusted. Trade-off: anyone can lock a known username for the window; behind a TLS-terminating proxy all clients share one IP bucket.

**Security headers:** `Security::sendSecurityHeaders()` sends `X-Frame-Options: SAMEORIGIN`, `X-Content-Type-Options: nosniff`, `Referrer-Policy: strict-origin-when-cross-origin`, a `Permissions-Policy` restricting geolocation/microphone/camera, a partial `Content-Security-Policy` (`base-uri 'self'; object-src 'none'; frame-ancestors 'self'; form-action 'self'`, no `script-src` because views use inline `onclick`) and `Strict-Transport-Security` only when `$_SERVER['HTTPS']` is set. `Security::startSession()` applies `SESSION_LIFETIME` (minutes) as `session.gc_maxlifetime`; there is no idle or absolute timeout check.

**Web exposure / `.htaccess`:** the project root sits inside the Apache docroot (`/Aplicacion_Web_PHP/`), so three `.htaccess` files are security controls: the root one (`Require all denied`, keeps `.env`, `vendor/`, `database/`, `storage/logs/` unreachable), `public/.htaccess` (`Require all granted` + rewrite to `index.php`) and `public/storage/uploads/.htaccess` (`php_flag engine off`, `RemoveHandler/RemoveType`, `FilesMatch` deny for php/phtml/phar; `.gitignore` re-includes it with `!public/storage/uploads/.htaccess`). They need `AllowOverride` enabled; if the app is deployed elsewhere, put the rules in the vhost or move the app root outside the docroot.

**Deployment note:** `Secure` cookie/session flags are derived from `$_SERVER['HTTPS']`. If ever deployed behind a reverse proxy that terminates TLS (nginx, load balancer) without forwarding that variable, cookies would silently lose the `Secure` flag — not an issue on the current direct XAMPP deployment.

## PDF Generation

- **Library**: `dompdf/dompdf` ^3.1 (installed via Composer — no `libs/` directory).
- **Usage**: `View::capture($view, $data)` renders a view to a string; pass it to `$dompdf->loadHtml($html, 'UTF-8')`.
- **External CSS**: dompdf cannot resolve `<link>` tags reliably. Embed styles with `<style><?= file_get_contents(__DIR__ . '/path/to/file.css'); ?></style>` — the CSS file lives in `public/css/` and is injected at render time.
- **Inline vs download**: `$dompdf->stream($filename, ['Attachment' => false])` opens the PDF in the browser viewer; `true` forces download.
- **Current use**: `EmployeesController::recommendation()` generates a one-page formal recommendation letter (`resources/views/employees/recommendation_letter.php`) styled by `public/css/recommendation_letter.css`.

## Testing

- **Framework**: `phpunit/phpunit` ^13.5 (devDependency vía Composer; requiere PHP 8.4.1+). Metadatos solo con atributos (`#[DataProvider]`): las anotaciones `@...` en docblocks se ignoran. `with()` exige `expects()`.
- **Correr tests**: `composer test` and `composer test:unit` (both run the configured Unit suite; there is no Integration suite).
- **Static analysis**: `composer analyse` runs PHPStan level 5 with `phpstan-baseline.neon`; baseline new legacy findings only after fixing actionable issues.
- **Estructura**: `tests/Unit/` con subdirectorios por capa — `Domain/Models/`, `Http/Requests/`, `Services/`, `UseCases/`, `UseCases/DTOs/`.
- **Estrategia por capa**:
  - Domain Models y Request DTOs → unit puro, sin mocks.
  - Dobles: `createStub()` por defecto en `setUp()`; si el test verifica llamadas (`expects()`), primero llama al helper `mockXxx()` de la clase, que crea el mock y reconstruye el objeto bajo prueba.
  - Services → unit con stubs/mocks de `XxxRepositoryInterface`; file-cleanup tests use `EmployeeFileStorage` against isolated temporary directories.
  - UseCases → unit con stub/mock del Service correspondiente.
  - Controllers y `AuthUseCase` → **no se testean** (acoplamiento a `$_SESSION`, `Security`, HTTP).
- **`AuthUseCase` excluido**: depende de `Security::startSession()`, `session_regenerate_id()` y `$_SESSION` directamente — no se puede aislar sin refactor.
- **Namespace de tests**: `Tests\` mapeado a `tests/` en `autoload-dev` del `composer.json`.
- **CI**: `.github/workflows/tests.yml` corre la suite en PHP 8.4 en cada push/PR a `master`; GitHub Actions are pinned to commit SHAs and Dependabot updates Composer/GitHub Actions weekly.

## Frontend

- Bootstrap 5 + FontAwesome 6 (CDN)
- Flash toasts (`public/js/notifications.js`) pass the message to SweetAlert2 as `titleText` (plain text), never `title` (HTML)
- DataTables 1.13 + Buttons 2.3 for listings — includes PDF, Excel, CSV, Print, and column visibility buttons
- SweetAlert2 for confirmations and toast notifications
- AJAX deletion pattern: JS in `public/js/{employees,positions,users}.js` calls POST endpoints and removes the table row on success without reloading

**DataTables Buttons setup:**

- CDN scripts (JSZip, pdfmake, Buttons core/bootstrap5/html5/print/colvis) are loaded in `layout/footer.php` with SRI hashes and `defer`.
- **`$needDataTables` flag:** the whole DataTables/Buttons script block is gated by `$needDataTables` — controllers that render a listing table pass `['needDataTables' => true]` to `renderWithLayout()` in their `index()`; `Core\View` defaults it to `false`, so views without a `#tabla_id` don't ship the bundle. Don't set the flag on pages without a listing table.
- All listing tables (`#tabla_id`) carry a `data-module` attribute (`users`, `employees`, `positions`, `audit`).
- A single DataTable init in `public/js/main.js` reads `data-module` to apply per-module config: report titles, filenames, export column indices, and localized "sInfo" strings.
- Export columns per module: users `[0,1,2]`, employees `[0,1,4,5]` (name, position, date — skips photo/CV/actions), positions `[0,1]`, audit `[0,1,2,3,4,5]` (all columns).
- Module scripts (`employees.js`, etc.) only hold AJAX delete logic and load with `defer` inside the view; the DataTable init must stay in `main.js`.
- **CRUD form color convention**: create forms use primary/blue (`text-primary`, `btn-primary`, `bg-light text-primary` on `input-group-text`) and edit forms use success/green (`text-success`, `btn-success`, `bg-light text-success`). Consistent across `employees`, `users`, and `positions`. Listing `card-header` icons and the "Agregar" button in list views use primary. Don't mix the two-tone distinction within one form area.

**Login frontend** (`resources/views/auth/login.php`, `#tarjeta` block in `public/css/style.css`, animation in `public/js/main.js`):

- **No dark theme in this project.** `public/css/style.css` has two eras in one file: the login world (`#tarjeta`, `.square/.circle/.triangle`, `--login-*` / `--shape-*` CSS variables at the top) and the Bootstrap dashboard blocks. Never re-add `@media (prefers-color-scheme: dark)` overrides — the login is light-only by design.
- **Vertical centering:** `#tarjeta` uses `margin: auto` inside a `min-height: 100vh` flex container. Do **not** re-add Bootstrap's `mb-3` to it — its `!important` margin-bottom overrides `margin:auto` and breaks centering. `.login-body` sets `overflow-y:auto` so the card never clips in short viewports/landscape.
- **Background animation loops continuously** (`.square`, `.circle`, `.triangle` re-chained via `complete: randomValues` in `public/js/main.js`). It is guarded by `window.matchMedia('(prefers-reduced-motion: reduce)')`; reduced-motion users get a static `anime.set(...)` scatter. Do not convert it to a single pass.
- **Animation pauses on `document.hidden`:** a `visibilitychange` listener calls `currentAnim.pause()`/`.play()` on the active anime.js instance, with a `pendingRestart` flag for when the tab is hidden mid-`complete` callback. Keeps the "continuous" requirement without burning CPU/battery while the tab is backgrounded.
- jQuery is loaded at the end of `<body>` (not `<head>`) in `login.php`; `main.js` runs inside `$(document).ready`.
- Login form inputs carry `autocomplete="username"` / `"current-password"`; the decorative Bootstrap icons are `aria-hidden="true"`. Password handling stays server-side in `AuthController`/`AuthUseCase`.
- **Password visibility toggle:** `#togglePassword` button inside the password `input-group` swaps `type` between `password`/`text` and the Bootstrap icon between `bi-eye-fill`/`bi-eye-slash-fill`, updating `aria-pressed` and `aria-label` (`main.js`). Purely client-side UX — no server-side password handling changes.
- **Touch targets:** `#tarjeta .form-control` / `#tarjeta .input-group-text` set `min-height: 44px` to meet the mobile touch-target minimum.
- **Touch target without breaking `.input-group` alignment:** `#tarjeta button.input-group-text` and `#tarjeta .form-check-input` expand their clickable area via an absolutely-positioned `::before` (`width/height: max(100%, 44px)`, centered, out of flow) instead of `min-height`/`min-width` on the visible box — see the CSS pitfall documented in `~/.claude/CLAUDE.md`.

**Accessibility conventions (all views, applied via the "impeccable" audits — see memory `project_impeccable_audit_*`):**

- **Decorative icons**: every purely-decorative FontAwesome/Bootstrap `<i>` icon (nav links, card headers, badges, buttons that already have visible text) gets `aria-hidden="true"`. Icon-only action buttons/links (edit, delete, tooltips) get `aria-label` on the `<a>`/`<button>` matching the tooltip `title`, with `aria-hidden="true"` on the inner icon.
- **Table headers**: every `<th>` in a listing table's `<thead>` carries `scope="col"`.
- **Skip link**: `layout/header.php` has `<a class="visually-hidden-focusable" href="#main-content">Saltar al contenido principal</a>` right after `<body>`, and `<main id="main-content">` is the target — don't remove either half.
- **SRI hashes**: all CDN `<script>`/`<link>` tags (jQuery, Bootstrap, Bootstrap Icons, DataTables, FontAwesome, SweetAlert2, anime.js) carry `integrity` + `crossorigin="anonymous"`, and all load with `defer`. Any new CDN asset added to `login.php` or `layout/header.php` must include SRI too; never link `http://` CDN URLs — use `https://`.
- **Form validation**: admin/CRUD forms (`employees/create.php`, `employees/edit.php`, `positions/create.php`, `positions/edit.php`, `users/create.php`, `users/edit.php`, `profile/show.php`) use Bootstrap's `needs-validation` pattern — `class="needs-validation employee-form"` or `"needs-validation admin-form"` + `novalidate` on the `<form>`. The submit handler (`form.checkValidity()` / `was-validated`) lives once in `public/js/main.js`, not duplicated per view. `.employee-form`/`.admin-form` also apply `min-height: 44px` to `.form-control`/`.form-select`/`.input-group-text` for touch targets.
- **Password fields**: any password `<input>` in a form that requires it gets both `required` and `minlength="8"` (matches server-side validation); optional password fields (e.g. `users/edit.php` "leave empty to keep current") get `minlength="8"` without `required`.
- **DataTables flash-of-unstyled-table**: listing views no longer set `style="visibility: hidden;"` inline on `#tabla_id` — instead `public/js/main.js` sets `$table.css('visibility', 'hidden')` in JS right before initializing DataTables, avoiding a no-JS state where the table stays permanently hidden.
- **Meaningful alt text**: `<img>` alt attributes describe content, not literal filenames — e.g. `employees/index.php`/`edit.php` build `alt="Foto de {full name}"` from the employee's name fields (deduplicated via `preg_replace('/\s+/', ' ', ...)`) instead of a generic `alt="Foto"`.
- **`aria-live`**: server-rendered error alerts that appear on page load (e.g. login's `$mensaje` alert) use `aria-live="assertive"` so screen readers announce them.
- **Heading hierarchy**: page titles use a real `<h1>` even when visually styled like an `<h2>` (e.g. login's `<h1 class="h2 mb-0">BIENVENIDO</h1>`), not a bare `<h2>`.
- **`aria-label` on non-text-obvious controls**: dashboard "Ver módulo" links and progress bars get `aria-label` describing their target/value since surrounding text alone isn't enough context out of DOM order.
- **Form help text**: file inputs in `employees/create.php`/`edit.php` link their helper text via `aria-describedby="{foto|cv}-help"` on the input and matching `id` on the `form-text` — don't drop either half.
- **Descriptive `aria-label`s**: icon-only action links in table rows get `aria-label="Editar a {name}"` / `"Eliminar a {name}"` / `"Ver CV de {name}"` (built from the row's own data), not a generic "Editar".
- **Dropdown toggles are `<button>`s**: the user-menu dropdown toggle in `header.php` is `<button type="button" aria-expanded=...>`, not `<a href="#">` — anchors with `href="#"` break keyboard/screen-reader semantics.
- **Touch targets on table actions**: the `<td>` action cells carry class `table-actions`; `public/css/style.css` expands each button's clickable area via an out-of-flow `::before` (`width/height: max(100%, 44px)`, centered) — no `min-height` on the visible box (keeps `.input-group.btn-group` alignment) — and wraps the group on mobile (`flex-wrap`) instead of shrinking buttons.
- **No inline `<th>` widths**: listing-table column widths go in scoped classes targeted by module, e.g. `#tabla_id[data-module="employees"] th.col-width-index` / `th.table-actions-header` — not `style="width:..."`. Keeps DataTables-specific widths out of the markup and easier to override.
- **CSS tokens**: dashboard-era rules in `style.css` use Bootstrap CSS custom properties (`var(--bs-primary)`, `var(--bs-body-color)`, `var(--bs-gray-100)`, `var(--bs-border-color)`, `var(--bs-box-shadow)`, `var(--bs-secondary-bg)`…) instead of hard-coded hex. The only literal hex left is the `--login-*` / `--shape-*` token definitions for the login world. New dashboard CSS must use the tokens.

## Database

Tables: `tbl-puestos`, `tbl-empleados`, `tbl-usuarios` (note hyphen in table names — always quote them in SQL). `tbl-usuarios` has extra columns: `remember_token`, `remember_token_expires` (remember-me), and `is_admin TINYINT(1) NOT NULL DEFAULT 0` (role-based authorization). Usernames and emails are unique.

**Admin authorization:** route registrations declare `public`, `auth`, or `admin` guards in `routes/web.php`; the Router enforces them before dispatch. `admin` includes the login check before the role check. Positions, users and audit require admin; employees, dashboard and profile require login. The route-table test iterates all registered routes to detect missing/wrong guards. `UserUseCase::deleteUser()` refuses to delete the acting admin. `is_admin` is normalized to a boolean in the `User` model; do not use username string comparison for access control. `Controller::renderWithLayout()` passes `isAdmin` (bool) to every view.

`login_attempts` (`id`, `username`, `ip`, `attempted_at`, indexes on `(username, attempted_at)`, `(ip, attempted_at)`, and `attempted_at`) backs the login throttle; the timestamp-only index supports purging old rows. It is not an entity of the audit log. Username/email existence checks use `EXISTS`; employee queries select the columns needed by the model, and position-name ordering uses `ID` as a stable tie-breaker.

**No migration runner:** schema changes require two steps — update `database/schema.sql` AND apply directly:

```bash
mysql -u root -proot -h 127.0.0.1 app -e "ALTER TABLE ..."
```

File uploads land in `public/storage/uploads/` under a random name (`bin2hex(random_bytes(16))` + the lowercased, allowlisted extension; the client's filename is never kept), with a 10 MB maximum per file. Directories use `0775`, never `0777`. New uploads are cleaned if create/update fails; replaced or deleted files are removed only after the corresponding database operation succeeds. `EmployeeFileStorage::deleteFileIfExists()` ignores values containing `..` and only unlinks files whose `realpath` is inside the uploads directory. Default assets (`user-default.jpg`, `cv_default.pdf`) live there too. Never pass these to `deleteFileIfExists()` — `EmployeeService` guards against this with an explicit `$defaultFiles` check.

## User profile

`GET /perfil` and `POST /perfil-datos` / `POST /perfil-contrasena` are handled by `ProfileController` → `ProfileUseCase` → `UserService`.

- **Data update** (`perfil-datos`): changes username and email. `UserService::updateProfile()` checks uniqueness via `usernameExistsExcluding()` and `emailExists()` (both exclude the current user's ID). If the username changes, `ProfileUseCase::updateData()` refreshes `$_SESSION['usuario']` — the only place outside Auth allowed to write session state.
- **Password change** (`perfil-contrasena`): separate form, separate route. `ProfileUseCase::changePassword()` calls `UserService::verifyCurrentPassword()` first, then `UserService::changePassword()` which calls `UserRepository::updatePasswordHash()`. The data-update path never touches the password column.
- `ProfileController` reads `$_SESSION['user_id']` (never from `$_POST`) so a user can only edit their own profile.
- **Two forms, two routes** — never mix them. The earlier single-form + hidden-fields approach caused duplicate POST keys where PHP used the last value, silently discarding typed input.

## Dashboard

`GET /` is handled by `DashboardController::index()` — the post-login landing page.

- **No Request DTO, no OperationResult** — read-only, no user input.
- **No Service** — `DashboardUseCase::getMetrics()` calls the three existing repo interfaces directly; no new bindings in `config/container.php`.
- **Metrics**: `countAll()` on `EmployeeRepository`, `PositionRepository`, `UserRepository`; `countByPosition()` (LEFT JOIN) on `EmployeeRepository`.
- **Access control**: the "Ver módulo" link of the Puestos card is rendered only for admins. `total_usuarios` is computed but only passed to the view when `$_SESSION['is_admin']` is truthy — non-admins never receive the value.
- **Aliases**: `GET /dashboard`, `/index`, `/home` all redirect to `/` via `HomeController::alias()`.
- **No `module_header`**: the dashboard view uses its own welcome jumbotron as visual header — `pageHeaderData()` is not called.

## Audit Log

`GET /auditoria` is handled by `AuditController::index()` — admin-only, read-only view of all audit entries.

- **Table**: `audit_log` — append-only; no UPDATE/DELETE exposed anywhere.
- **Schema**: `id`, `user_id` (INT NULL, no FK — survives user deletion), `action` (ENUM create/update/delete), `entity` (ENUM employee/position/user), `entity_id` (INT NULL), `created_at`.
- **AuditService**: wraps `AuditRepositoryInterface`; validates entity string; fail-silent (`try/catch` logs warning, never propagates).
- **actorId**: passed as `?int $actorId = null` argument from Controller (`$_SESSION['user_id'] ?? null`) — UseCases never read `$_SESSION`.
- **entity_id = null for create**: repositories don't return `lastInsertId`; this is intentional.
- **Scope**: `EmployeeUseCase`, `PositionUseCase`, `UserUseCase`, `ProfileUseCase` — all mutating operations. `AuthUseCase` excluded (session coupling, untestable).
- **DI**: `AuditRepositoryInterface` → `AuditRepository` bound in `config/container.php`. `AuditService` autoresolved by Container.
- **No Request DTO, no OperationResult** for `AuditUseCase` — read-only, no user input.

## Event Dispatcher

Cross-cutting events decouple UseCases from `AuditService`. Pattern: UseCase → dispatches event → `AuditListener` → `AuditService`.

- **Contract**: `App\Domain\Contracts\EventDispatcherInterface` — `dispatch(object $event): void`, `listen(string $eventClass, callable $listener): void`
- **Implementation**: `Core\EventDispatcher` — fail-silent per listener (`try/catch`); **must be singleton** in the container (if not, `config/events.php` registers listeners on a different instance than the one UseCases receive)
- **Events**: POPOs in `app/Domain/Events/` — `Employee{Created,Updated,Deleted}`, `Position{Created,Updated,Deleted}`, `User{Created,Updated,Deleted}`, `ProfileUpdated`, `PasswordChanged`. Each carries `actorId`, `entity`, `entityId` (null for create)
- **Listener**: `App\Listeners\AuditListener` — receives `AuditService`; each `handle*` method translates the event to the corresponding `logCreate/logUpdate/logDelete` call
- **Registration**: `config/events.php` — loaded in `public/index.php` after container bindings; maps each event class to `AuditListener`
- **UseCases**: `EmployeeUseCase`, `PositionUseCase`, `UserUseCase`, `ProfileUseCase` inject `EventDispatcherInterface` (not `AuditService` directly)
- **`AuditService` scope**: used only in `AuditListener`, `AuditUseCase`, `AuditController` — never in domain/application UseCases
- **Testing**: mock `EventDispatcherInterface` in UseCase tests; assert `dispatch()` is called with the correct event instance and `actorId`. `AuditListener` tests mock `AuditService` and assert `logX` is called correctly

## Logs

App logs are written to `storage/logs/app.log` (daily files); they hold full exception traces, so they must stay unreachable from the web (root `.htaccess`). A DB connection failure is thrown from `Config\Database` and logged by the catch in `public/index.php`; the client only sees the generic 500 page. The directory is tracked in git via `.gitkeep`; log files are gitignored. Do not delete the `storage/logs/` directory.
