<?php

declare(strict_types=1);

namespace App\Actions\Devices;

use App\DTOs\LinkDeviceData;
use App\Models\Child;
use App\Models\Device;
use Illuminate\Database\ConnectionInterface;
use Illuminate\Validation\ValidationException;

/** UC-USR-02 / FR-03: attach a pre-registered device to one of the parent's children. */
final class LinkDeviceToChildAction
{
    public function __construct(private readonly ConnectionInterface $db) {}

    /** @throws ValidationException */
    public function execute(LinkDeviceData $data): Device
    {
        return $this->db->transaction(function () use ($data): Device {
            $device = Device::query()->where('device_code', $data->deviceCode)->lockForUpdate()->first();

            if ($device === null) {
                throw ValidationException::withMessages(['device_code' => 'رقم تعريف الجهاز غير صالح.']);
            }

            if ($device->child_id !== null && $device->child_id !== $data->childId) {
                throw ValidationException::withMessages(['device_code' => 'هذا الجهاز مرتبط بطفل آخر.']);
            }

            // devices.child_id is unique: release whatever device this child had before.
            Device::query()
                ->where('child_id', $data->childId)
                ->whereKeyNot($device->getKey())
                ->update(['child_id' => null]);

            $device->child()->associate(Child::query()->findOrFail($data->childId));
            $device->save();

            return $device->refresh()->load('child');
        });
    }
}
