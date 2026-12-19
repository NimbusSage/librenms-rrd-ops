<?php

namespace NimbusSage\LibrenmsRrdOps\Dashboard;

use NimbusSage\LibrenmsRrdOps\Inventory\DeviceRrdInventory;
use NimbusSage\LibrenmsRrdOps\Rrdcached\RrdcachedClient;
use NimbusSage\LibrenmsRrdOps\Rrdcached\RrdcachedException;
use NimbusSage\LibrenmsRrdOps\Storage\StorageAdapter;

final readonly class DashboardData
{
    public function __construct(
        private RrdcachedClient $cache,
        private int $staleAfterDays,
        private ?DeviceRrdInventory $inventory = null,
        private ?StorageAdapter $storage = null,
        private ?string $storageRoot = null,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function collect(): array
    {
        $data = [
            'cache' => ['online' => false, 'latency_ms' => null, 'error' => null],
            'stats' => [],
            'queue' => [],
            'inventory' => null,
            'inventory_error' => null,
            'disk' => null,
            'disk_error' => null,
        ];

        $start = microtime(true);

        try {
            $this->cache->ping();
            $data['cache']['online'] = true;
            $data['cache']['latency_ms'] = (int) round((microtime(true) - $start) * 1000);
            $data['stats'] = $this->cache->stats();
            $data['queue'] = $this->cache->queue();
        } catch (RrdcachedException $exception) {
            $data['cache']['error'] = $exception->getMessage();
        }

        if ($this->inventory !== null) {
            try {
                $data['inventory'] = $this->inventory->report($this->staleAfterDays);
            } catch (\Throwable $exception) {
                $data['inventory_error'] = $exception->getMessage();
            }
        }

        if ($this->storage !== null && $this->storageRoot !== null && $this->storageRoot !== '') {
            try {
                $data['disk'] = $this->storage->diskUsage($this->storageRoot);
            } catch (\Throwable $exception) {
                $data['disk_error'] = $exception->getMessage();
            }
        }

        return $data;
    }
}
