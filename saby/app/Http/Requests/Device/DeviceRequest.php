<?php

declare(strict_types=1);

namespace App\Http\Requests\Device;

use App\Http\Middleware\AuthenticateDevice;
use App\Models\Device;
use Illuminate\Foundation\Http\FormRequest;

/** Base for machine-to-machine requests authenticated by AuthenticateDevice. */
abstract class DeviceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->attributes->get(AuthenticateDevice::ATTRIBUTE) instanceof Device;
    }

    public function device(): Device
    {
        /** @var Device */
        return $this->attributes->get(AuthenticateDevice::ATTRIBUTE);
    }
}
