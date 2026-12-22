<?php

declare(strict_types=1);

namespace App\Http\Requests\Live;

use App\Models\Child;
use Illuminate\Foundation\Http\FormRequest;

final class ChildStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        $child = $this->route('child');

        return $child instanceof Child && $this->user()?->can('view', $child) === true;
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [];
    }

    public function child(): Child
    {
        /** @var Child */
        return $this->route('child');
    }
}
