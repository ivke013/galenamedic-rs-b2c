<?php

namespace Tests\Unit;

use App\Http\Middleware\CanAny;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Tests\TestCase;

class CanAnyMiddlewareTest extends TestCase
{
    public function test_allows_request_when_gate_any_returns_true(): void
    {
        Gate::shouldReceive('any')
            ->once()
            ->with(['ability-a', 'ability-b'])
            ->andReturn(true);

        $request = Request::create('/test', 'GET');
        $next = fn ($req) => response('ok');

        $middleware = new CanAny;
        $response = $middleware->handle($request, $next, 'ability-a', 'ability-b');

        $this->assertEquals(200, $response->getStatusCode());
        $this->assertEquals('ok', $response->getContent());
    }

    public function test_returns_403_when_gate_any_returns_false(): void
    {
        Gate::shouldReceive('any')
            ->once()
            ->with(['ability-x', 'ability-y'])
            ->andReturn(false);

        $request = Request::create('/test', 'GET');
        $next = fn ($req) => response('ok');

        $middleware = new CanAny;

        try {
            $middleware->handle($request, $next, 'ability-x', 'ability-y');
            $this->fail('Expected HttpException was not thrown');
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
            $this->assertEquals(403, $e->getStatusCode());
        }
    }

    public function test_allows_request_with_single_ability(): void
    {
        Gate::shouldReceive('any')
            ->once()
            ->with(['single'])
            ->andReturn(true);

        $request = Request::create('/test', 'GET');
        $next = fn ($req) => response('ok');

        $middleware = new CanAny;
        $response = $middleware->handle($request, $next, 'single');

        $this->assertEquals(200, $response->getStatusCode());
        $this->assertEquals('ok', $response->getContent());
    }
}
