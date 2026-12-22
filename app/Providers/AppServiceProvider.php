<?php

declare(strict_types=1);

namespace App\Providers;

use App\Models\Child;
use App\Models\Device;
use App\Models\SeizureEvent;
use App\Models\User;
use App\Services\MacBridge\Contracts\MacBridgeGateway;
use App\Services\MacBridge\HttpMacBridgeGateway;
use App\View\Composers\SidebarComposer;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Contracts\Auth\StatefulGuard;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Http\Client\Factory as HttpFactory;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Psr\Log\LoggerInterface;

final class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(StatefulGuard::class, fn (): StatefulGuard => Auth::guard('web'));

        $this->app->singleton(MacBridgeGateway::class, fn (Application $app): MacBridgeGateway => new HttpMacBridgeGateway(
            http: $app->make(HttpFactory::class),
            logger: $app->make(LoggerInterface::class),
            baseUrl: (string) config('saby.mac_bridge.url'),
            timeout: (float) config('saby.mac_bridge.timeout'),
        ));
    }

    public function boot(): void
    {
        JsonResource::withoutWrapping();

        // Explicit bindings: Form Requests read these from the route, so the
        // thin controllers do not need to type-hint the models themselves.
        Route::model('child', Child::class);
        Route::model('device', Device::class);
        Route::model('user', User::class);
        Route::model('seizureEvent', SeizureEvent::class);

        View::composer('components.layouts.app', SidebarComposer::class);

        // A clip every 15 s is ~4/min; leave generous headroom for retries.
        // Keyed by IP + claimed code: the header alone is attacker-chosen.
        RateLimiter::for('device', fn (Request $request): Limit => Limit::perMinute(120)
            ->by($request->ip().'|'.(string) $request->header('X-Device-Code', '')));

        // Self-registration (UC-GEN-02) creates accounts; cap automated sign-ups per IP.
        RateLimiter::for('register', fn (Request $request): Limit => Limit::perMinute(10)->by((string) $request->ip()));
    }
}
