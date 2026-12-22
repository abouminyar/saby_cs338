<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Actions\Auth\AuthenticateUserAction;
use App\Actions\Auth\LogoutAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Validation\ValidationException;

final class LoginController extends Controller
{
    public function create(): View
    {
        return view('auth.login');
    }

    public function store(LoginRequest $request, AuthenticateUserAction $authenticate): RedirectResponse
    {
        try {
            $user = $authenticate->execute($request->toDto());
        } catch (ValidationException $exception) {
            $request->hitRateLimiter();

            throw $exception;
        }

        $request->clearRateLimiter();
        $request->session()->regenerate();

        return redirect()->intended(route($user->role->homeRoute()));
    }

    public function destroy(LogoutAction $logout): RedirectResponse
    {
        $logout->execute();

        return redirect()->route('login');
    }
}
