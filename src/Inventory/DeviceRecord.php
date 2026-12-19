<?php

namespace NimbusSage\LibrenmsRrdOps\Inventory;

final readonly class DeviceRecord
{
    public function __construct(
        public int $id,
        public string $hostname,
        public ?string $sysName,
        public bool $up,
        public bool $ignored,
        public ?int $pollerGroup = null,
    ) {
    }
}
