<?php

use App\Http\Controllers\AuditController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EmployeesController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\PositionsController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\UsersController;
use App\Http\Middleware\GuardedRouteHandler;
use App\Middleware\AuthMiddleware;
use Core\Container;
use Core\Flash;
use Core\Router;

return static function (Router $router, Container $container): void {
    $home      = $container->resolve(HomeController::class);
    $auth      = $container->resolve(AuthController::class);
    $dashboard = $container->resolve(DashboardController::class);
    $employees = $container->resolve(EmployeesController::class);
    $positions = $container->resolve(PositionsController::class);
    $users     = $container->resolve(UsersController::class);
    $profile   = $container->resolve(ProfileController::class);
    $audit     = $container->resolve(AuditController::class);
    $authMiddleware = $container->resolve(AuthMiddleware::class);
    $publicBaseUrl = rtrim($_ENV['APP_URL'] ?? 'http://localhost/Aplicacion_Web_PHP/', '/') . '/public/';
    $loginUrl = $publicBaseUrl . 'login';
    $guarded = static function (callable $handler, string $guard) use (
        $authMiddleware,
        $loginUrl,
        $publicBaseUrl
    ): GuardedRouteHandler {
        return new GuardedRouteHandler(
            $handler,
            $guard,
            static function () use ($authMiddleware, $guard, $loginUrl, $publicBaseUrl): void {
                if ($guard === 'public') {
                    return;
                }

                $authMiddleware->requireLogin($loginUrl);
                if ($guard === 'admin' && !$authMiddleware->isAdmin()) {
                    Flash::set('No tiene permisos para acceder a esta sección.', 'error');
                    header('Location:' . $publicBaseUrl);
                    exit();
                }
            }
        );
    };

    $router->get('/',          $guarded([$dashboard, 'index'], 'auth'));
    $router->get('/index',     $guarded([$home, 'alias'], 'public'));
    $router->get('/home',      $guarded([$home, 'alias'], 'public'));
    $router->get('/dashboard', $guarded([$home, 'alias'], 'public'));

    $router->get('/login',   $guarded([$auth, 'showLogin'], 'public'));
    $router->post('/login',  $guarded([$auth, 'login'], 'public'));
    $router->post('/cerrar', $guarded([$auth, 'logout'], 'public'));

    $router->get('/empleados',                    $guarded([$employees, 'index'], 'auth'));
    $router->get('/empleados-crear',              $guarded([$employees, 'createForm'], 'auth'));
    $router->post('/empleados-crear',             $guarded([$employees, 'create'], 'auth'));
    $router->get('/empleados-editar',             $guarded([$employees, 'editForm'], 'auth'));
    $router->post('/empleados-editar',            $guarded([$employees, 'edit'], 'auth'));
    $router->post('/empleados-eliminar',          $guarded([$employees, 'delete'], 'auth'));
    $router->get('/empleados-carta-recomendacion', $guarded([$employees, 'recommendation'], 'auth'));

    $router->get('/puestos',         $guarded([$positions, 'index'], 'admin'));
    $router->get('/puestos-crear',   $guarded([$positions, 'createForm'], 'admin'));
    $router->post('/puestos-crear',  $guarded([$positions, 'create'], 'admin'));
    $router->get('/puestos-editar',  $guarded([$positions, 'editForm'], 'admin'));
    $router->post('/puestos-editar', $guarded([$positions, 'edit'], 'admin'));
    $router->post('/puestos-eliminar', $guarded([$positions, 'delete'], 'admin'));

    $router->get('/perfil',               $guarded([$profile, 'show'], 'auth'));
    $router->post('/perfil-datos',        $guarded([$profile, 'updateData'], 'auth'));
    $router->post('/perfil-contrasena',   $guarded([$profile, 'changePassword'], 'auth'));

    $router->get('/usuarios',         $guarded([$users, 'index'], 'admin'));
    $router->get('/usuarios-crear',   $guarded([$users, 'createForm'], 'admin'));
    $router->post('/usuarios-crear',  $guarded([$users, 'create'], 'admin'));
    $router->get('/usuarios-editar',  $guarded([$users, 'editForm'], 'admin'));
    $router->post('/usuarios-editar', $guarded([$users, 'edit'], 'admin'));
    $router->post('/usuarios-eliminar', $guarded([$users, 'delete'], 'admin'));

    $router->get('/auditoria', $guarded([$audit, 'index'], 'admin'));
};
