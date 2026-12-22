<?php

declare(strict_types=1);

namespace Tests;

use App\Services\MacBridge\Contracts\MacBridgeGateway;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Http;
use Tests\Support\FakeMacBridge;

abstract class TestCase extends BaseTestCase
{
    protected FakeMacBridge $bridge;

    protected function setUp(): void
    {
        parent::setUp();

        // No test may reach a real mvp_app.py on 127.0.0.1:8080 (or anything else).
        Http::preventStrayRequests();
        $this->useBridge(FakeMacBridge::unreachable());
    }

    /** Attach a fake bridge; telemetry is cached for 1 s, so the cache is reset too. */
    protected function useBridge(FakeMacBridge $bridge): FakeMacBridge
    {
        cache()->flush();
        $this->bridge = $bridge;
        $this->app->instance(MacBridgeGateway::class, $bridge);

        return $bridge;
    }
}
