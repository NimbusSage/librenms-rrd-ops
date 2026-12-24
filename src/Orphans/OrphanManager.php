<?php

namespace NimbusSage\LibrenmsRrdOps\Orphans;

use NimbusSage\LibrenmsRrdOps\Audit\AuditSink;
use NimbusSage\LibrenmsRrdOps\Inventory\DeviceRrdInventory;
use NimbusSage\LibrenmsRrdOps\Storage\StorageAdapter;

final readonly class OrphanManager
{
    public function __construct(
        private StorageAdapter $storage,
        private DeviceRrdInventory $inventory,
        private AuditSink $audit,
    ) {
    }

    public function preview(int $olderThanDays): OrphanPreview
    {
        $threshold = time() - ($olderThanDays * 86400);
        $directories = [];
        $bytes = 0;

        foreach ($this->inventory->report($olderThanDays)->orphans as $orphan) {
            if ($orphan->modifiedAt > $threshold) {
                continue;
            }

            $directories[] = $orphan->path;
            $bytes += $orphan->bytes;
        }

        return new OrphanPreview($directories, $bytes, $olderThanDays);
    }

    public function quarantine(OrphanPreview $preview, int $userId): QuarantineResult
    {
        $root = $this->storage->root() . '/quarantine/' . date('Y-m-d-His');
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
