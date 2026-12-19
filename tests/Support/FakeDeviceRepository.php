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
}
