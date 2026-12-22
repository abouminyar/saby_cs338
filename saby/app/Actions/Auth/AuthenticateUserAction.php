<?php

declare(strict_types=1);

namespace App\Actions\Auth;

use App\DTOs\CredentialsData;
use App\Enums\UserStatus;
use App\Models\User;
use Illuminate\Contracts\Auth\StatefulGuard;
use Illuminate\Contracts\Hashing\Hasher;
use Illuminate\Validation\ValidationException;

/** UC-GEN-01 / FR-01: verify the hashed password and open a session for active accounts only. */
final class AuthenticateUserAction
{
    public const FAILED_MESSAGE = 'البريد الإلكتروني أو كلمة المرور غير صحيحة.';

    public const SUSPENDED_MESSAGE = 'هذا الحساب موقوف. تواصل مع مدير النظام.';

    public function __construct(
        private readonly StatefulGuard $guard,
        private readonly Hasher $hasher,
    ) {}

    /** @throws ValidationException */
    public function execute(CredentialsData $credentials): User
    {
        $valid = $this->guard->attempt(
            ['email' => $credentials->email, 'password' => $credentials->password, 'status' => UserStatus::Active->value],
        );

        if (! $valid) {
            throw ValidationException::withMessages([
                'email' => $this->isSuspendedWithValidPassword($credentials) ? self::SUSPENDED_MESSAGE : self::FAILED_MESSAGE,
            ]);
        }

        /** @var User */
        return $this->guard->user();
    }

    /**
     * UC-ADM-04 E1: the "suspended" message is only shown to someone who knows
     * the password; otherwise it would reveal which e-mails have suspended accounts.
     */
    private function isSuspendedWithValidPassword(CredentialsData $credentials): bool
    {
        $user = User::query()
            ->where('email', $credentials->email)
            ->where('status', UserStatus::Suspended->value)
            ->first();

        return $user !== null && $this->hasher->check($credentials->password, $user->getAuthPassword());
    }
}
