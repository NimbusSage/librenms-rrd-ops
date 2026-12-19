<?php

namespace NimbusSage\LibrenmsRrdOps\Inventory;

final readonly class InventoryReport
{
    /**
     * @param  list<DeviceRecord>  $missing
     * @param  list<string>  $orphans
     * @param  list<DeviceRecord>  $stale
     */
    public function __construct(
        public array $missing,
        public array $orphans,
        public array $stale,
        public int $deviceCount,
        public int $directoryCount,
        /** @var array<int, int> poller group => device count */
        public array $pollerGroups = [],
    ) {
    }
}
