<?php

namespace NimbusSage\LibrenmsRrdOps\Cache;

use NimbusSage\LibrenmsRrdOps\Audit\AuditSink;
use NimbusSage\LibrenmsRrdOps\Inventory\DeviceRecord;
use NimbusSage\LibrenmsRrdOps\Inventory\RrdPathResolver;
use NimbusSage\LibrenmsRrdOps\Rrdcached\RrdcachedClient;
use NimbusSage\LibrenmsRrdOps\Rrdcached\RrdcachedDaemonException;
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
        $directory = RrdPathResolver::directoryName($device->hostname);
        $done = 0;

        try {
            foreach ($this->cache->rrdFiles($directory) as $file) {
                try {
                    $operation($file);
                    $done++;
                } catch (RrdcachedDaemonException $exception) {
                    // On disk, but rrdcached has no updates for it in memory: nothing to suspend or resume.
                    if (! str_ends_with($exception->getMessage(), 'No such file or directory')) {
                        throw $exception;
                    }
                }
            }

            if ($done === 0) {
                throw new RrdcachedException("No cached RRD files found under $directory");
            }

            $this->audit->record($userId, $action, 'success', $device->id, $directory, detail: $done . ' files');
        } catch (RrdcachedException $exception) {
            $this->audit->record($userId, $action, 'failure', $device->id, $directory, detail: $exception->getMessage());

            throw $exception;
        }
    }
}
