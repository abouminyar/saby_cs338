<?php

declare(strict_types=1);

namespace App\Http\Requests\Live;

use App\DTOs\WifiCredentialsData;
use App\Models\Device;
use Illuminate\Foundation\Http\FormRequest;

final class ConfigureWifiRequest extends FormRequest
{
    private const NO_SEPARATORS = 'not_regex:/[|\x00-\x1F\x7F]/';

    public function authorize(): bool
    {
        $device = $this->route('device');

        return $device instanceof Device && $this->user()?->can('test', $device) === true;
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return [
            // The bridge forwards these as the serial line "WIFI|ssid|pass\n", so a
            // pipe or a control character (e.g. a newline) would inject a second
            // command such as WIFI_RESET into the device.
            'ssid' => ['required', 'string', 'max:32', self::NO_SEPARATORS],
            'password' => ['nullable', 'string', 'min:8', 'max:63', self::NO_SEPARATORS],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'ssid.not_regex' => 'لا يمكن أن يحتوي اسم الشبكة على الرمز | أو على أسطر جديدة.',
            'password.not_regex' => 'لا يمكن أن تحتوي كلمة مرور الشبكة على الرمز | أو على أسطر جديدة.',
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['ssid' => 'اسم الشبكة', 'password' => 'كلمة مرور الشبكة'];
    }

    public function device(): Device
    {
        /** @var Device */
        return $this->route('device');
    }

    public function toDto(): WifiCredentialsData
    {
        return new WifiCredentialsData(
            ssid: $this->string('ssid')->trim()->toString(),
            password: $this->string('password')->toString(),
        );
    }
}
