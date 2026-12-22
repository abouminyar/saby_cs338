<?php

declare(strict_types=1);

namespace App\Http\Requests\Auth;

use App\DTOs\RegisterParentData;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

final class RegisterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() === null;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['email' => Str::lower(trim((string) $this->input('email')))]);
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', Password::min(8)],
            'child_name' => ['required', 'string', 'max:100'],
            'child_birth_date' => ['required', 'date', 'before_or_equal:today', 'after:'.now()->subYears(18)->toDateString()],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'email.unique' => 'هذا البريد مسجّل مسبقًا. استخدم بريدًا آخر.',
            'password.min' => 'يجب أن تتكوّن كلمة المرور من 8 أحرف على الأقل.',
            'child_birth_date.before_or_equal' => 'تاريخ الميلاد لا يمكن أن يكون في المستقبل.',
            'child_birth_date.after' => 'تاريخ الميلاد غير صالح.',
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return [
            'name' => 'الاسم',
            'email' => 'البريد الإلكتروني',
            'password' => 'كلمة المرور',
            'child_name' => 'اسم الطفل',
            'child_birth_date' => 'تاريخ الميلاد',
        ];
    }

    public function toDto(): RegisterParentData
    {
        return new RegisterParentData(
            name: $this->string('name')->trim()->toString(),
            email: $this->string('email')->toString(),
            password: $this->string('password')->toString(),
            childName: $this->string('child_name')->trim()->toString(),
            childBirthDate: CarbonImmutable::parse($this->string('child_birth_date')->toString()),
        );
    }
}
