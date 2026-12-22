<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Enums\UserRole;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** FR-14: keeps parents out of the admin area and vice versa. */
final class EnsureUserHasRole
{
    /** @param Closure(Request): Response $next */
    public function handle(Request $request, Closure $next, string $role): Response
    {
        $user = $request->user();
        $required = UserRole::from($role);

        if (! $user instanceof User || $user->role !== $required) {
            if ($request->expectsJson() || $request->is('live/*')) {
                abort(Response::HTTP_FORBIDDEN, 'غير مصرح لك بالوصول.');
            }

            return $user instanceof User
                ? redirect()->route($user->role->homeRoute())
                : redirect()->route('login');
        }

        return $next($request);
    }
}
