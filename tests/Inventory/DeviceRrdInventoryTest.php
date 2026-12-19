<?php

use NimbusSage\LibrenmsRrdOps\Inventory\DeviceRecord;
use NimbusSage\LibrenmsRrdOps\Inventory\DeviceRepository;
use NimbusSage\LibrenmsRrdOps\Inventory\DeviceRrdInventory;
use NimbusSage\LibrenmsRrdOps\Inventory\RrdPathResolver;
use NimbusSage\LibrenmsRrdOps\Storage\StorageAdapter;

final class FakeDeviceRepository implements DeviceRepository
{
    /** @param list<DeviceRecord> $devices */
    public function __construct(private array $devices)
    {
    }

    public function all(): array
    {
        return $this->devices;
    }
}

final class FakeStorage implements StorageAdapter
{
    /** @param list<string> $directories @param array<string, int> $mtimes */
    public function __construct(private array $directories, private array $mtimes = [])
    {
    }

    public function exists(string $path): bool
    {
        return in_array($path, $this->directories, true);
    }

    public function size(string $path): int
    {
        return 0;
    }

    public function modifiedAt(string $path): ?int
    {
        return $this->mtimes[$path] ?? null;
    }

    public function listDirectories(string $path): array
    {
        return $this->directories;
    }

    public function diskUsage(string $path): array
    {
        return ['total' => 0, 'used' => 0, 'free' => 0];
    }

    public function move(string $from, string $to): void
    {
    }

    public function delete(string $path): void
    {
    }
}

function inventory(array $devices, array $directories, array $mtimes = []): \NimbusSage\LibrenmsRrdOps\Inventory\InventoryReport
{
    return (new DeviceRrdInventory(
        new FakeDeviceRepository($devices),
        new FakeStorage($directories, $mtimes),
        new RrdPathResolver('/rrd'),
    ))->report(7);
}

it('reports a device with no directory as missing', function () {
    $report = inventory([new DeviceRecord(1, '10.0.0.1', 'sw1', true, false)], []);

    expect($report->missing)->toHaveCount(1)
        ->and($report->missing[0]->id)->toBe(1);
});

it('reports a directory with no device as an orphan', function () {
    $report = inventory([], ['/rrd/10.0.0.9']);

    expect($report->orphans)->toBe(['/rrd/10.0.0.9']);
});

it('reports a device that stopped updating as stale', function () {
    $old = time() - 8 * 86400;
    $report = inventory(
        [new DeviceRecord(1, '10.0.0.1', 'sw1', true, false)],
        ['/rrd/10.0.0.1'],
        ['/rrd/10.0.0.1' => $old],
    );

    expect($report->stale)->toHaveCount(1);
});

it('does not mark a down device as stale', function () {
    $old = time() - 30 * 86400;
    $report = inventory(
        [new DeviceRecord(1, '10.0.0.1', 'sw1', false, false)],
        ['/rrd/10.0.0.1'],
        ['/rrd/10.0.0.1' => $old],
    );

    expect($report->stale)->toBe([]);
});

it('does not mark an ignored device as stale', function () {
    $old = time() - 30 * 86400;
    $report = inventory(
        [new DeviceRecord(1, '10.0.0.1', 'sw1', true, true)],
        ['/rrd/10.0.0.1'],
        ['/rrd/10.0.0.1' => $old],
    );

    expect($report->stale)->toBe([]);
});

it('matches hostnames case-insensitively so live data is never an orphan', function () {
    $report = inventory([new DeviceRecord(1, 'SW01', 'sw1', true, false)], ['/rrd/sw01']);

    expect($report->orphans)->toBe([])
        ->and($report->missing)->toBe([]);
});

it('counts devices and directories', function () {
    $report = inventory(
        [new DeviceRecord(1, 'a', 'a', true, false), new DeviceRecord(2, 'b', 'b', true, false)],
        ['/rrd/a', '/rrd/b', '/rrd/c'],
    );

    expect($report->deviceCount)->toBe(2)
        ->and($report->directoryCount)->toBe(3);
});
