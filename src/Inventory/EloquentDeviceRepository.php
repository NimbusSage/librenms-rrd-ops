<?php

namespace NimbusSage\LibrenmsRrdOps\Inventory;

use Illuminate\Support\Facades\DB;

final class EloquentDeviceRepository implements DeviceRepository
{
    public function all(): array
    {
        return DB::table('devices')
            ->select(['device_id', 'hostname', 'sysName', 'status', 'ignored', 'disabled'])
            ->orderBy('hostname')
            ->get()
            ->map(fn (object $device): DeviceRecord => new DeviceRecord(
                (int) $device->device_id,
                (string) $device->hostname,
                $device->sysName !== null ? (string) $device->sysName : null,
                (int) $device->status === 1 && (int) $device->disabled === 0,
                (int) $device->ignored === 1,
            ))
            ->all();
    }
}
