<?php

declare(strict_types=1);

namespace App\Actions\Auth;

use Illuminate\Contracts\Auth\StatefulGuard;
use Illuminate\Contracts\Session\Session;

final class LogoutAction
{
    public function __construct(
        private readonly StatefulGuard $guard,
        private readonly Session $session,
    ) {}

    public function execute(): void
    {
        $this->guard->logout();
        $this->session->invalidate();
        $this->session->regenerateToken();
    }
}
