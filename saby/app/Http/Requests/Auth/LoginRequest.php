<?php

declare(strict_types=1);

namespace App\Http\Requests\Auth;

use App\DTOs\CredentialsData;
use Illuminate\Cache\RateLimiter;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

final class LoginRequest extends FormRequest
{
    private const MAX_ATTEMPTS = 5;

    public function authorize(): bool
    {
        return $this->user() === null;
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string', 'max:255'],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['email' => 'البريد الإلكتروني', 'password' => 'كلمة المرور'];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function () use ($validator): void {
            $limiter = app(RateLimiter::class);
            if ($limiter->tooManyAttempts($this->throttleKey(), self::MAX_ATTEMPTS)) {
                $validator->errors()->add('email', trans('auth.throttle', ['seconds' => $limiter->availableIn($this->throttleKey())]));
            }
        });
    }

    public function hitRateLimiter(): void
    {
        app(RateLimiter::class)->hit($this->throttleKey(), 60);
    }

    public function clearRateLimiter(): void
    {
        app(RateLimiter::class)->clear($this->throttleKey());
    }

    public function toDto(): CredentialsData
    {
        return new CredentialsData(
            email: Str::lower($this->string('email')->trim()->toString()),
            password: $this->string('password')->toString(),
        );
    }

    /** TC-04: five failed attempts per e-mail and IP, then a one-minute lock-out. */
    public function throttleKey(): string
    {
        return Str::transliterate(Str::lower($this->string('email')->toString()).'|'.$this->ip());
    }
}
