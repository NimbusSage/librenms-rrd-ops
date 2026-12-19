<?php

namespace NimbusSage\LibrenmsRrdOps\Cache;

use NimbusSage\LibrenmsRrdOps\Audit\AuditSink;
use NimbusSage\LibrenmsRrdOps\Inventory\DeviceRecord;
use NimbusSage\LibrenmsRrdOps\Inventory\RrdPathResolver;
use NimbusSage\LibrenmsRrdOps\Rrdcached\RrdcachedClient;
use NimbusSage\LibrenmsRrdOps\Rrdcached\RrdcachedException;

final readonly class CacheOperations
{
    public function __construct(
        private RrdcachedClient $cache,
        private AuditSink $audit,
    ) {
    }

    public function flushDevice(DeviceRecord $device, int $userId): void
    {
        $this->run('flush', $device, $userId, fn (string $file) => $this->cache->flush($file));
    }

    public function suspendDevice(DeviceRecord $device, int $userId): void
    {
        $this->run('suspend', $device, $userId, fn (string $file) => $this->cache->suspend($file));
    }

    public function resumeDevice(DeviceRecord $device, int $userId): void
    {
        $this->run('resume', $device, $userId, fn (string $file) => $this->cache->resume($file));
    }

    public function flushAll(int $userId): void
    {
        try {
            $this->cache->flushAll();
            $this->audit->record($userId, 'flush-all', 'success');
        } catch (RrdcachedException $exception) {
            $this->audit->record($userId, 'flush-all', 'failure', detail: $exception->getMessage());

            throw $exception;
        }
    }

    private function run(string $action, DeviceRecord $device, int $userId, callable $operation): void
    {
        $directory = '/' . RrdPathResolver::safeName($device->hostname);

        try {
            $files = array_values(array_filter(
                $this->cache->listRecursive($directory),
                fn (string $file): bool => str_ends_with($file, '.rrd'),
            ));

            if ($files === []) {
                throw new RrdcachedException("No cached RRD files found under $directory");
            }

            foreach ($files as $file) {
                $operation($file);
            }

            $this->audit->record($userId, $action, 'success', $device->id, $directory, detail: count($files) . ' files');
        } catch (RrdcachedException $exception) {
            $this->audit->record($userId, $action, 'failure', $device->id, $directory, detail: $exception->getMessage());

            throw $exception;
        }
    }
}
