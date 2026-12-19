<?php

namespace NimbusSage\LibrenmsRrdOps\Tests\Support;

use NimbusSage\LibrenmsRrdOps\Inventory\DeviceRecord;
use NimbusSage\LibrenmsRrdOps\Inventory\DeviceRepository;

final class FakeDeviceRepository implements DeviceRepository
{
    /**
     * @param  list<DeviceRecord>  $devices
     */
    public function __construct(private readonly array $devices)
    {
    }

    public function all(): array
    {
        return $this->devices;
    }

    public function find(int $id): ?DeviceRecord
    {
        foreach ($this->devices as $device) {
            if ($device->id === $id) {
                return $device;
            }
        }

        return null;
    }

    public function search(string $term, int $limit = 50): array
    {
        return array_slice(array_values(array_filter(
            $this->devices,
            fn (DeviceRecord $device): bool => str_contains(strtolower($device->hostname), strtolower($term)),
        )), 0, $limit);
    }

    public function updateHostname(int $id, string $hostname): void
    {
    }
}
