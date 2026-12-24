<?php

use NimbusSage\LibrenmsRrdOps\Inventory\DeviceRecord;
use NimbusSage\LibrenmsRrdOps\Inventory\DeviceRrdInventory;
use NimbusSage\LibrenmsRrdOps\Inventory\RrdPathResolver;
use NimbusSage\LibrenmsRrdOps\Tests\Support\FakeDeviceRepository;
use NimbusSage\LibrenmsRrdOps\Tests\Support\FakeStorageAdapter;

function inventory(array $devices, array $directories, array $mtimes = []): \NimbusSage\LibrenmsRrdOps\Inventory\InventoryReport
{
    return (new DeviceRrdInventory(
        new FakeDeviceRepository($devices),
        new FakeStorageAdapter($directories, $mtimes),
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

    expect(array_column($report->orphans, 'path'))->toBe(['/rrd/10.0.0.9']);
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

it('matches a device directory named after its sysName', function () {
    $report = inventory([new DeviceRecord(1, 'router-a', 'core-sw01', true, false)], ['/rrd/core-sw01']);

    expect($report->orphans)->toBe([])
        ->and($report->missing)->toBe([]);
});

it('leaves the quarantine and lost+found directories out', function () {
    $report = inventory([], ['/rrd/lost+found', '/rrd/quarantine']);

    expect($report->orphans)->toBe([])
        ->and($report->directoryCount)->toBe(0);
});

it('groups devices by poller group', function () {
    $report = inventory(
        [
            new DeviceRecord(1, 'a', 'a', true, false, 0),
            new DeviceRecord(2, 'b', 'b', true, false, 1),
            new DeviceRecord(3, 'c', 'c', true, false, 1),
        ],
        [],
    );

    expect($report->pollerGroups)->toBe([0 => 1, 1 => 2]);
});

it('counts devices and directories', function () {
    $report = inventory(
        [new DeviceRecord(1, 'a', 'a', true, false), new DeviceRecord(2, 'b', 'b', true, false)],
        ['/rrd/a', '/rrd/b', '/rrd/c'],
    );

    expect($report->deviceCount)->toBe(2)
        ->and($report->directoryCount)->toBe(3);
});
