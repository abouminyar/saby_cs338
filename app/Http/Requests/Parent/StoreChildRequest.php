<?php

declare(strict_types=1);

namespace App\Http\Requests\Parent;

use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;

/** FR-02: a parent registers another child (name and birth date). */
final class StoreChildRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() instanceof User && ! $this->user()->isAdmin();
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            'child_name' => ['required', 'string', 'max:100'],
            'child_birth_date' => ['required', 'date', 'before_or_equal:today', 'after:'.now()->subYears(18)->toDateString()],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'child_birth_date.before_or_equal' => 'تاريخ الميلاد لا يمكن أن يكون في المستقبل.',
            'child_birth_date.after' => 'تاريخ الميلاد غير صالح.',
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['child_name' => 'اسم الطفل', 'child_birth_date' => 'تاريخ الميلاد'];
    }

    public function childName(): string
    {
        return $this->string('child_name')->trim()->toString();
    }

    public function birthDate(): CarbonImmutable
    {
        return CarbonImmutable::parse($this->string('child_birth_date')->toString());
    }
}
