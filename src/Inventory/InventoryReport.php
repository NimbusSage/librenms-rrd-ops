<?php

namespace NimbusSage\LibrenmsRrdOps\Inventory;

use NimbusSage\LibrenmsRrdOps\Storage\StoredDirectory;

final readonly class InventoryReport
{
    /**
     * @param  list<DeviceRecord>  $missing
     * @param  list<StoredDirectory>  $orphans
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
