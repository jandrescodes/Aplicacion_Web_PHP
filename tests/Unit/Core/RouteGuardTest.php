<?php

namespace Tests\Unit\Core;

use App\Http\Controllers\AuditController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EmployeesController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\PositionsController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\UsersController;
use App\Middleware\AuthMiddleware;
use Core\Container;
use Core\Router;
use ArrayObject;
use PHPUnit\Framework\TestCase;

class RouteGuardTest extends TestCase
{
    public function test_registered_application_routes_have_expected_guard_metadata(): void
    {
        $container = $this->makeRouteContainer();
        $router = $this->makeRouter();

        $registerRoutes = require dirname(__DIR__, 3) . '/routes/web.php';
        $registerRoutes($router, $container);

        $actual = [];
        foreach ($router->getRouteMetadata() as $route) {
            $actual[$route['method'] . ' ' . $route['path']] = $route['guard'];
        }

        $expected = [
            'GET /' => 'auth',
            'GET /index' => 'public',
            'GET /home' => 'public',
            'GET /dashboard' => 'public',
            'GET /login' => 'public',
            'POST /login' => 'public',
            'POST /cerrar' => 'public',
            'GET /empleados' => 'auth',
            'GET /empleados-crear' => 'auth',
            'POST /empleados-crear' => 'auth',
            'GET /empleados-editar' => 'auth',
            'POST /empleados-editar' => 'auth',
            'POST /empleados-eliminar' => 'auth',
            'GET /empleados-carta-recomendacion' => 'auth',
            'GET /puestos' => 'admin',
            'GET /puestos-crear' => 'admin',
            'POST /puestos-crear' => 'admin',
            'GET /puestos-editar' => 'admin',
            'POST /puestos-editar' => 'admin',
            'POST /puestos-eliminar' => 'admin',
            'GET /perfil' => 'auth',
            'POST /perfil-datos' => 'auth',
            'POST /perfil-contrasena' => 'auth',
            'GET /usuarios' => 'admin',
            'GET /usuarios-crear' => 'admin',
            'POST /usuarios-crear' => 'admin',
            'GET /usuarios-editar' => 'admin',
            'POST /usuarios-editar' => 'admin',
            'POST /usuarios-eliminar' => 'admin',
            'GET /auditoria' => 'admin',
        ];
        ksort($actual);
        ksort($expected);
        self::assertSame($expected, $actual);
    }

    public function test_admin_route_requires_login_before_checking_admin_access(): void
    {
        $trace = new ArrayObject();
        $container = $this->makeRouteContainer($trace);
        $authMiddleware = $this->createMock(AuthMiddleware::class);
        $authMiddleware->expects(self::once())
            ->method('requireLogin')
            ->with('http://example.test/app/public/login')
            ->willReturnCallback(static function () use (&$trace): void {
                $trace[] = 'login';
            });
        $authMiddleware->expects(self::once())
            ->method('isAdmin')
            ->willReturnCallback(static function () use (&$trace): bool {
                $trace[] = 'admin';
                return true;
            });
        $container->instance(AuthMiddleware::class, $authMiddleware);

        $previousAppUrl = $_ENV['APP_URL'] ?? null;
        $_ENV['APP_URL'] = 'http://example.test/app';

        try {
            $router = $this->makeRouter();
            $registerRoutes = require dirname(__DIR__, 3) . '/routes/web.php';
            $registerRoutes($router, $container);
            $router->dispatch('/puestos', '/index.php', 'GET');
        } finally {
            if ($previousAppUrl === null) {
                unset($_ENV['APP_URL']);
            } else {
                $_ENV['APP_URL'] = $previousAppUrl;
            }
        }

        self::assertSame(['login', 'admin', 'handler'], $trace->getArrayCopy());
    }

    private function makeRouteContainer(?ArrayObject $trace = null): Container
    {
        $container = new Container();
        $trace ??= new ArrayObject();
        foreach ([
            HomeController::class,
            AuthController::class,
            DashboardController::class,
            EmployeesController::class,
            PositionsController::class,
            UsersController::class,
            ProfileController::class,
            AuditController::class,
        ] as $controllerClass) {
            $container->instance($controllerClass, new RouteControllerStub($trace));
        }
        $container->instance(AuthMiddleware::class, $this->createMock(AuthMiddleware::class));

        return $container;
    }

    private function makeRouter(): Router
    {
        return new Router(dirname(__DIR__, 3), 'public', '/public/');
    }
}

class RouteControllerStub
{
    public function __construct(private ArrayObject $trace)
    {
    }

    public function __call(string $name, array $arguments): void
    {
        $this->trace->append('handler');
    }
}
