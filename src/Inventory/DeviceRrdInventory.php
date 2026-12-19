<?php

namespace NimbusSage\LibrenmsRrdOps\Inventory;

use NimbusSage\LibrenmsRrdOps\Storage\StorageAdapter;

final readonly class DeviceRrdInventory
{
    public function __construct(
        private DeviceRepository $devices,
        private StorageAdapter $storage,
        private RrdPathResolver $paths,
    ) {
    }

    public function report(int $staleAfterDays): InventoryReport
    {
        $devices = $this->devices->all();
        $directories = $this->storage->listDirectories($this->paths->root());
        $threshold = time() - ($staleAfterDays * 86400);

        $directoryByName = [];
        foreach ($directories as $directory) {
            $name = $this->paths->hostnameFromDirectory($directory);
            if ($name !== null) {
                $directoryByName[strtolower($name)] = $directory;
            }
        }

        $known = [];
        $missing = [];
        $stale = [];

        foreach ($devices as $device) {
            $key = strtolower(RrdPathResolver::safeName($device->hostname));
            $known[$key] = true;

            if (! isset($directoryByName[$key])) {
                $missing[] = $device;

                continue;
            }

            if ($device->up && ! $device->ignored) {
                $modified = $this->storage->modifiedAt($directoryByName[$key]);

                if ($modified !== null && $modified < $threshold) {
                    $stale[] = $device;
                }
            }
        }

        $orphans = array_values(array_filter(
            $directories,
            fn (string $directory): bool => ! isset($known[strtolower((string) $this->paths->hostnameFromDirectory($directory))]),
        ));

        return new InventoryReport($missing, $orphans, $stale, count($devices), count($directories));
    }
}
