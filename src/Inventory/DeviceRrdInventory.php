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
            $names = array_values(array_unique(array_filter([
                RrdPathResolver::directoryName($device->hostname),
                $device->sysName === null ? null : RrdPathResolver::directoryName($device->sysName),
            ])));

            $directory = null;

            foreach ($names as $name) {
                $known[strtolower($name)] = true;

                if ($directory === null && isset($directoryByName[strtolower($name)])) {
                    $directory = $directoryByName[strtolower($name)];
                }
            }

            if ($directory === null) {
                $missing[] = $device;

                continue;
            }

            if ($device->up && ! $device->ignored) {
                $modified = $this->storage->modifiedAt($directory);

                if ($modified !== null && $modified < $threshold) {
                    $stale[] = $device;
                }
            }
        }

        $orphans = array_values(array_filter(
            $directories,
            function (string $directory) use ($known): bool {
                $name = $this->paths->hostnameFromDirectory($directory);

                return $name !== null && ! isset($known[strtolower($name)]);
            },
        ));

        $groups = [];

        foreach ($devices as $device) {
            $group = $device->pollerGroup ?? 0;
            $groups[$group] = ($groups[$group] ?? 0) + 1;
        }

        ksort($groups);

        return new InventoryReport($missing, $orphans, $stale, count($devices), count($directories), $groups);
    }
}
