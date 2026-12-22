<?php

declare(strict_types=1);

namespace App\Http\Requests\Parent;

use App\DTOs\LinkDeviceData;
use App\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

final class LinkDeviceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() instanceof User && ! $this->user()->isAdmin();
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['device_code' => Str::upper(trim((string) $this->input('device_code')))]);
    }

    /** @return array<string, list<mixed>> */
    public function rules(): array
    {
        /** @var User $user */
        $user = $this->user();

        return [
            // FR-14: a parent can only pick one of their own children.
            'child_id' => ['required', 'integer', Rule::exists('children', 'id')->where('user_id', $user->id)],
            'device_code' => ['required', 'string', 'max:32', Rule::exists('devices', 'device_code')],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'child_id.exists' => 'اختر طفلًا من أطفالك.',
            'device_code.exists' => 'رقم تعريف الجهاز غير صالح.',
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['child_id' => 'الطفل', 'device_code' => 'رقم تعريف الجهاز'];
    }

    public function toDto(): LinkDeviceData
    {
        return new LinkDeviceData(
            childId: $this->integer('child_id'),
            deviceCode: $this->string('device_code')->toString(),
        );
    }
}
