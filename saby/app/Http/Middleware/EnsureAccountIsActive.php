<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Actions\Auth\AuthenticateUserAction;
use App\Actions\Auth\LogoutAction;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** FR-17: a suspended account is signed out on its next request. */
final class EnsureAccountIsActive
{
    public function __construct(private readonly LogoutAction $logout) {}

    /** @param Closure(Request): Response $next */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user instanceof User && ! $user->isActive()) {
            $this->logout->execute();

            if ($request->expectsJson() || $request->is('live/*')) {
                abort(Response::HTTP_UNAUTHORIZED, AuthenticateUserAction::SUSPENDED_MESSAGE);
            }

            return redirect()->route('login')->withErrors(['email' => AuthenticateUserAction::SUSPENDED_MESSAGE]);
        }

        return $next($request);
    }
}
