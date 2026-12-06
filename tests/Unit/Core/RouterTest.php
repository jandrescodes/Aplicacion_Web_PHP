<?php

namespace Tests\Unit\Core;

use App\Http\Middleware\GuardedRouteHandler;
use Core\Router;
use PHPUnit\Framework\TestCase;
use RuntimeException;

class RouterTest extends TestCase
{
    public function test_dispatch_runs_guard_before_the_handler(): void
    {
        $trace = [];
        $router = new Router(dirname(__DIR__, 3), 'public', '/public/');
        $router->get('/guarded', new GuardedRouteHandler(
            static function () use (&$trace): void {
                $trace[] = 'handler';
            },
            'auth',
            static function () use (&$trace): void {
                $trace[] = 'guard';
            }
        ));

        $router->dispatch('/guarded', '/index.php', 'GET');

        self::assertSame(['guard', 'handler'], $trace);
        self::assertSame([[
            'method' => 'GET',
            'path' => '/guarded',
            'guard' => 'auth',
        ]], $router->getRouteMetadata());
    }

    public function test_dispatch_does_not_invoke_handler_when_guard_rejects_request(): void
    {
        $handlerCalled = false;
        $router = new Router(dirname(__DIR__, 3), 'public', '/public/');
        $router->get('/guarded', new GuardedRouteHandler(
            static function () use (&$handlerCalled): void {
                $handlerCalled = true;
            },
            'admin',
            static function (): void {
                throw new RuntimeException('Request rejected.');
            }
        ));

        try {
            $router->dispatch('/guarded', '/index.php', 'GET');
            self::fail('Expected the guard to reject the request.');
        } catch (RuntimeException $exception) {
            self::assertSame('Request rejected.', $exception->getMessage());
        }

        self::assertFalse($handlerCalled);
    }

    public function test_unwrapped_handlers_have_no_guard_metadata(): void
    {
        $router = new Router(dirname(__DIR__, 3), 'public', '/public/');
        $router->get('/open', static function (): void {
        });

        self::assertSame([[
            'method' => 'GET',
            'path' => '/open',
            'guard' => null,
        ]], $router->getRouteMetadata());
    }
}
