<?php

namespace App\Http\Middleware;

use Core\GuardedHandler;
use Closure;

class GuardedRouteHandler implements GuardedHandler
{
    private Closure $handler;
    private Closure $authorize;

    public function __construct(callable $handler, private string $guard, callable $authorize)
    {
        $this->handler = Closure::fromCallable($handler);
        $this->authorize = Closure::fromCallable($authorize);
    }

    public function getGuard(): string
    {
        return $this->guard;
    }

    public function __invoke(): void
    {
        ($this->authorize)();
        ($this->handler)();
    }
}
