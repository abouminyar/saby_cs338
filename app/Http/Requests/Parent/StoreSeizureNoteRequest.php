<?php

declare(strict_types=1);

namespace App\Http\Requests\Parent;

use App\Models\SeizureEvent;
use Illuminate\Foundation\Http\FormRequest;

final class StoreSeizureNoteRequest extends FormRequest
{
    public function authorize(): bool
    {
        $event = $this->route('seizureEvent');

        return $event instanceof SeizureEvent && $this->user()?->can('update', $event) === true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['note' => trim((string) $this->input('note'))]);
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return ['note' => ['required', 'string', 'max:500']];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return ['note.required' => 'اكتب نص الملاحظة قبل الحفظ.'];
    }

    public function note(): string
    {
        return $this->string('note')->toString();
    }
}
