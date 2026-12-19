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
        private RrdPathResolver $paths,
    ) {
    }

    public function flushDevice(DeviceRecord $device, int $userId): void
    {
        $this->run('flush', $device, $userId, fn (string $path) => $this->cache->flush($path));
    }

    public function suspendDevice(DeviceRecord $device, int $userId): void
    {
        $this->run('suspend', $device, $userId, fn (string $path) => $this->cache->suspend($path));
    }

    public function resumeDevice(DeviceRecord $device, int $userId): void
    {
        $this->run('resume', $device, $userId, fn (string $path) => $this->cache->resume($path));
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
        $path = $this->paths->pathFor($device->hostname);

        try {
            $operation($path);
            $this->audit->record($userId, $action, 'success', $device->id, $path);
        } catch (RrdcachedException $exception) {
            $this->audit->record($userId, $action, 'failure', $device->id, $path, detail: $exception->getMessage());

            throw $exception;
        }
    }
}
