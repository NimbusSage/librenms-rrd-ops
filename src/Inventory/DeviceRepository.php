<?php

namespace NimbusSage\LibrenmsRrdOps\Inventory;

interface DeviceRepository
{
    /**
     * @return list<DeviceRecord>
     */
    public function all(): array;
}
