<?php

declare(strict_types=1);

namespace App\Http\Requests\Live;

use App\Models\Device;
use Illuminate\Foundation\Http\FormRequest;

final class SetMonitoringRequest extends FormRequest
{
    public function authorize(): bool
    {
        $device = $this->route('device');

        return $device instanceof Device && $this->user()?->can('test', $device) === true;
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return ['enabled' => ['required', 'boolean']];
    }

    public function device(): Device
    {
        /** @var Device */
        return $this->route('device');
    }

    public function enabled(): bool
    {
        return $this->boolean('enabled');
    }
}
