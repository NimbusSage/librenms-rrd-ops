<?php

namespace NimbusSage\LibrenmsRrdOps\Rename;

use NimbusSage\LibrenmsRrdOps\Audit\AuditSink;
use NimbusSage\LibrenmsRrdOps\Inventory\DeviceRepository;
use NimbusSage\LibrenmsRrdOps\Inventory\RrdPathResolver;
use NimbusSage\LibrenmsRrdOps\Rrdcached\RrdcachedClient;
use NimbusSage\LibrenmsRrdOps\Rrdcached\RrdcachedException;
use NimbusSage\LibrenmsRrdOps\Storage\StorageAdapter;

final readonly class RenameDevice
{
    public function __construct(
        private RrdcachedClient $cache,
        private StorageAdapter $storage,
        private DeviceRepository $devices,
        private DiscoveryRunner $discovery,
        private AuditSink $audit,
        private RrdPathResolver $paths,
        private int $discoveryTimeout = 30,
    ) {
    }

    /**
     * @return array{ok: bool, checks: array<string, bool>, message: string}
     */
    public function preflight(int $deviceId, string $newHostname): array
    {
        $device = $this->devices->find($deviceId);

        $checks = [
            'valid_ip' => filter_var($newHostname, FILTER_VALIDATE_IP) !== false,
            'device_exists' => $device !== null,
            'target_free' => false,
            'source_exists' => false,
            'target_absent' => false,
        ];

        if ($device === null) {
            return ['ok' => false, 'checks' => $checks, 'message' => 'Device not found'];
        }

        $checks['target_free'] = true;

        foreach ($this->devices->all() as $record) {
            if ($record->id !== $deviceId && strcasecmp($record->hostname, $newHostname) === 0) {
                $checks['target_free'] = false;

                break;
            }
        }

        $source = $this->paths->pathFor($device->hostname);
        $target = $this->paths->pathFor($newHostname);
        $checks['source_exists'] = $this->storage->exists($source);
        $checks['target_absent'] = ! $this->storage->exists($target);

        $ok = ! in_array(false, $checks, true);

        return [
            'ok' => $ok,
            'checks' => $checks,
            'message' => $ok ? 'Ready to rename' : 'Preflight checks failed',
        ];
    }

    public function rename(int $deviceId, string $newHostname, int $userId): RenameResult
    {
        $preflight = $this->preflight($deviceId, $newHostname);

        if (! $preflight['ok']) {
            return new RenameResult(false, $preflight['message']);
        }

        $device = $this->devices->find($deviceId);

        if ($device === null) {
            return new RenameResult(false, 'Device not found');
        }

        $source = $this->paths->pathFor($device->hostname);
        $target = $this->paths->pathFor($newHostname);
        $warning = null;
        $this->audit->record($userId, 'rename', 'started', $deviceId, $source, $target);

        try {
            foreach ($this->cache->rrdFiles(RrdPathResolver::directoryName($device->hostname)) as $file) {
                $this->cache->flush($file);
            }
        } catch (RrdcachedException $exception) {
            $warning = 'Could not flush rrdcached: ' . $exception->getMessage();
        }

        try {
            $this->storage->move($source, $target);
        } catch (\Throwable $exception) {
            $this->audit->record($userId, 'rename', 'failure', $deviceId, $source, $target, $exception->getMessage());

            return new RenameResult(false, 'Could not move the RRD directory: ' . $exception->getMessage(), '', $warning);
        }

        try {
            $this->devices->updateHostname($deviceId, $newHostname);
        } catch (\Throwable $exception) {
            $rollback = null;

            try {
                $this->storage->move($target, $source);
            } catch (\Throwable $rollbackException) {
                $rollback = $rollbackException->getMessage();
            }

            $detail = $exception->getMessage() . ($rollback === null ? '' : '; rollback failed: ' . $rollback);
            $this->audit->record($userId, 'rename', 'failure', $deviceId, $source, $target, $detail);

            return new RenameResult(
                false,
                $rollback === null ? 'Database update failed; the RRD directory was moved back.' : 'Database update failed and the rollback failed: ' . $rollback,
                '',
                $warning,
            );
        }

        $discovery = '';

        try {
            $discovery = $this->discovery->run($newHostname, $this->discoveryTimeout);
        } catch (\Throwable $exception) {
            $discovery = 'Discovery failed: ' . $exception->getMessage();
        }

        $detail = trim(implode('; ', array_filter([
            $warning,
            str_starts_with($discovery, 'Discovery failed') ? $discovery : null,
        ])));
        $this->audit->record($userId, 'rename', 'success', $deviceId, $source, $target, $detail === '' ? null : $detail);

        return new RenameResult(true, "Renamed {$device->hostname} to {$newHostname}.", $discovery, $warning);
    }
}
