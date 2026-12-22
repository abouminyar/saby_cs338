<?php

declare(strict_types=1);

namespace App\Http\Requests\Live;

use App\Models\Device;
use Illuminate\Foundation\Http\FormRequest;

/** Reading telemetry of, or running a test on, the physical device. */
final class DeviceLiveRequest extends FormRequest
{
    public function authorize(): bool
    {
        $device = $this->route('device');
        $ability = $this->isMethod('GET') ? 'view' : 'test';

        return $device instanceof Device && $this->user()?->can($ability, $device) === true;
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [];
    }

    public function device(): Device
    {
        /** @var Device */
        return $this->route('device');
    }
}
