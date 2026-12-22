<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Actions\Auth\RegisterParentAction;
use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

final class RegisterController extends Controller
{
    public function create(): View
    {
        return view('auth.register');
    }

    public function store(RegisterRequest $request, RegisterParentAction $register): RedirectResponse
    {
        $register->execute($request->toDto());
        $request->session()->regenerate();

        return redirect()->route('parent.dashboard')->with('toast', 'تم إنشاء الحساب وتسجيل الطفل بنجاح.');
    }
}
