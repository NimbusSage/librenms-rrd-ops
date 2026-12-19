<?php

namespace NimbusSage\LibrenmsRrdOps\Orphans;

use NimbusSage\LibrenmsRrdOps\Audit\AuditSink;
use NimbusSage\LibrenmsRrdOps\Inventory\DeviceRrdInventory;
use NimbusSage\LibrenmsRrdOps\Inventory\RrdPathResolver;
use NimbusSage\LibrenmsRrdOps\Storage\StorageAdapter;

final readonly class OrphanManager
{
    public function __construct(
        private StorageAdapter $storage,
        private DeviceRrdInventory $inventory,
        private RrdPathResolver $paths,
        private AuditSink $audit,
    ) {
    }

    public function preview(int $olderThanDays): OrphanPreview
    {
        $threshold = time() - ($olderThanDays * 86400);
        $directories = [];
        $bytes = 0;

        foreach ($this->inventory->report($olderThanDays)->orphans as $directory) {
            $modified = $this->storage->modifiedAt($directory);

            if ($modified !== null && $modified > $threshold) {
                continue;
            }

            $directories[] = $directory;
            $bytes += $this->storage->size($directory);
        }

        return new OrphanPreview($directories, $bytes, $olderThanDays);
    }

    public function quarantine(OrphanPreview $preview, int $userId): QuarantineResult
    {
        $root = rtrim($this->paths->root(), '/') . '/quarantine/' . date('Y-m-d-His');
        $this->storage->makeDirectory($root);

        $moved = [];
        $failed = [];

        foreach ($preview->directories as $directory) {
            $target = $root . '/' . basename($directory);

            try {
                $this->storage->move($directory, $target);
                $moved[] = $target;
                $this->audit->record($userId, 'purge', 'success', null, $directory, $target);
            } catch (\Throwable $exception) {
                $failed[$directory] = $exception->getMessage();
                $this->audit->record($userId, 'purge', 'failure', null, $directory, null, $exception->getMessage());
            }
        }

        return new QuarantineResult($moved, $failed, $root);
    }
}
