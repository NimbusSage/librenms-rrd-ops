<?php

use NimbusSage\LibrenmsRrdOps\Audit\AuditSink;
use NimbusSage\LibrenmsRrdOps\Inventory\DeviceRecord;
use NimbusSage\LibrenmsRrdOps\Inventory\DeviceRrdInventory;
use NimbusSage\LibrenmsRrdOps\Inventory\RrdPathResolver;
use NimbusSage\LibrenmsRrdOps\Orphans\OrphanManager;
use NimbusSage\LibrenmsRrdOps\Orphans\OrphanPreview;
use NimbusSage\LibrenmsRrdOps\Orphans\PurgeConfirmation;
use NimbusSage\LibrenmsRrdOps\Storage\LocalStorageAdapter;
use NimbusSage\LibrenmsRrdOps\Storage\StorageAdapter;
use NimbusSage\LibrenmsRrdOps\Storage\StorageException;
use NimbusSage\LibrenmsRrdOps\Tests\Support\FakeDeviceRepository;

final class OrphanFakeAudit implements AuditSink
{
    /** @var list<array<string, mixed>> */
    public array $entries = [];

    public function record(?int $userId, string $action, string $result, ?int $deviceId = null, ?string $sourcePath = null, ?string $targetPath = null, ?string $detail = null): void
    {
        $this->entries[] = compact('userId', 'action', 'result', 'deviceId', 'sourcePath', 'targetPath', 'detail');
    }
}

final class FailingMoveStorage implements StorageAdapter
{
    public function __construct(private readonly StorageAdapter $inner)
    {
    }

    public function root(): string
    {
        return $this->inner->root();
    }

    public function exists(string $path): bool
    {
        return $this->inner->exists($path);
    }

    public function size(string $path): int
    {
        return $this->inner->size($path);
    }

    public function modifiedAt(string $path): ?int
    {
        return $this->inner->modifiedAt($path);
    }

    public function listDirectories(string $path): array
    {
        return $this->inner->listDirectories($path);
    }

    public function diskUsage(string $path): array
    {
        return $this->inner->diskUsage($path);
    }

    public function makeDirectory(string $path): void
    {
        $this->inner->makeDirectory($path);
    }

    public function move(string $from, string $to): void
    {
        throw new StorageException('permission denied');
    }

    public function delete(string $path): void
    {
        $this->inner->delete($path);
    }
}

function orphanManager(array $devices, StorageAdapter $storage, string $root, AuditSink $audit): OrphanManager
{
    return new OrphanManager(
        $storage,
        new DeviceRrdInventory(new FakeDeviceRepository($devices), $storage, new RrdPathResolver($root)),
        $audit,
    );
}

beforeEach(function () {
    $this->root = sys_get_temp_dir() . '/rrd-orphan-' . bin2hex(random_bytes(4));
    mkdir($this->root . '/10.0.0.1', 0777, true);
    mkdir($this->root . '/10.0.0.2', 0777, true);
    file_put_contents($this->root . '/10.0.0.2/data.rrd', str_repeat('x', 8));
    touch($this->root . '/10.0.0.1', time() - 30 * 86400);
    touch($this->root . '/10.0.0.2', time() - 30 * 86400);
    touch($this->root . '/10.0.0.2/data.rrd', time() - 30 * 86400);
    $this->storage = new LocalStorageAdapter($this->root);
    $this->audit = new OrphanFakeAudit();
});

afterEach(function () {
    exec('rm -rf ' . escapeshellarg($this->root));
});

it('never previews a directory that belongs to a live device', function () {
    $manager = orphanManager([new DeviceRecord(1, '10.0.0.1', 'sw1', true, false)], $this->storage, $this->root, $this->audit);

    $preview = $manager->preview(7);

    expect($preview->directories)->toBe([$this->root . '/10.0.0.2']);
});

it('matches live devices case-insensitively', function () {
    $manager = orphanManager([new DeviceRecord(1, '10.0.0.2', 'sw2', true, false)], $this->storage, $this->root, $this->audit);

    expect($manager->preview(7)->directories)->not->toContain($this->root . '/10.0.0.2');
});

it('sums the size of the orphans', function () {
    $manager = orphanManager([], $this->storage, $this->root, $this->audit);

    expect($manager->preview(7)->totalBytes)->toBeGreaterThanOrEqual(8);
});

it('skips recent directories', function () {
    mkdir($this->root . '/10.0.0.3');
    $manager = orphanManager([], $this->storage, $this->root, $this->audit);

    expect($manager->preview(7)->directories)->not->toContain($this->root . '/10.0.0.3');
});

it('does not modify anything during preview', function () {
    $manager = orphanManager([], $this->storage, $this->root, $this->audit);
    $manager->preview(7);

    expect(is_dir($this->root . '/10.0.0.2'))->toBeTrue();
});

it('quarantines orphans and audits each move', function () {
    $manager = orphanManager([], $this->storage, $this->root, $this->audit);
    $result = $manager->quarantine($manager->preview(7), 99);

    expect($result->failed)->toBe([])
        ->and($result->moved)->toHaveCount(2)
        ->and(is_dir($this->root . '/10.0.0.2'))->toBeFalse()
        ->and($result->moved[0])->toContain('/quarantine/')
        ->and($this->audit->entries)->toHaveCount(2)
        ->and($this->audit->entries[0]['result'])->toBe('success');
});

it('refuses paths outside the RRD root', function () {
    $manager = orphanManager([], $this->storage, $this->root, $this->audit);
    $result = $manager->quarantine(new OrphanPreview(['/etc'], 0, 7), 99);

    expect($result->moved)->toBe([])
        ->and($result->failed)->toHaveKey('/etc')
        ->and(is_dir('/etc'))->toBeTrue();
});

it('keeps the source when a move fails', function () {
    $manager = orphanManager([], new FailingMoveStorage($this->storage), $this->root, $this->audit);
    $result = $manager->quarantine(new OrphanPreview([$this->root . '/10.0.0.2'], 8, 7), 99);

    expect($result->failed)->toHaveKey($this->root . '/10.0.0.2')
        ->and(is_dir($this->root . '/10.0.0.2'))->toBeTrue()
        ->and($this->audit->entries[0]['result'])->toBe('failure');
});

it('requires the exact purge confirmation', function () {
    expect(PurgeConfirmation::isConfirmed('PURGE'))->toBeTrue()
        ->and(PurgeConfirmation::isConfirmed(' purge '))->toBeTrue()
        ->and(PurgeConfirmation::isConfirmed('delete'))->toBeFalse()
        ->and(PurgeConfirmation::isConfirmed(''))->toBeFalse();
});
