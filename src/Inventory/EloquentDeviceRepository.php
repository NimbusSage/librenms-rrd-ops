<?php

namespace NimbusSage\LibrenmsRrdOps\Inventory;

use Illuminate\Support\Facades\DB;

final class EloquentDeviceRepository implements DeviceRepository
{
    public function all(): array
    {
        return array_values(DB::table('devices')
            ->select(['device_id', 'hostname', 'sysName', 'status', 'ignore', 'disabled', 'poller_group'])
            ->orderBy('hostname')
            ->get()
            ->map(fn (\stdClass $device): DeviceRecord => $this->toRecord($device))
            ->all());
    }

    public function find(int $id): ?DeviceRecord
    {
        $device = DB::table('devices')
            ->select(['device_id', 'hostname', 'sysName', 'status', 'ignore', 'disabled', 'poller_group'])
            ->where('device_id', $id)
            ->first();

        return $device === null ? null : $this->toRecord($device);
    }

    public function search(string $term, int $limit = 50): array
    {
        $like = '%' . addcslashes($term, '\\%_') . '%';

        return array_values(DB::table('devices')
            ->select(['device_id', 'hostname', 'sysName', 'status', 'ignore', 'disabled', 'poller_group'])
            ->where(fn ($query) => $query->where('hostname', 'like', $like)->orWhere('sysName', 'like', $like))
            ->orderBy('hostname')
            ->limit($limit)
            ->get()
            ->map(fn (\stdClass $device): DeviceRecord => $this->toRecord($device))
            ->all());
    }

    public function updateHostname(int $id, string $hostname): void
    {
        $updated = DB::table('devices')->where('device_id', $id)->update(['hostname' => $hostname]);

        if ($updated !== 1) {
            throw new \RuntimeException("Device $id no longer exists or the hostname did not change");
        }
    }

    private function toRecord(\stdClass $device): DeviceRecord
    {
        return new DeviceRecord(
            (int) $device->device_id,
            (string) $device->hostname,
            $device->sysName !== null ? (string) $device->sysName : null,
            (int) $device->status === 1 && (int) $device->disabled === 0,
            (int) $device->ignore === 1,
            $device->poller_group !== null ? (int) $device->poller_group : null,
        );
    }
}
