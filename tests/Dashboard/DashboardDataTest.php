<?php

use NimbusSage\LibrenmsRrdOps\Dashboard\DashboardData;
use NimbusSage\LibrenmsRrdOps\Inventory\DeviceRecord;
use NimbusSage\LibrenmsRrdOps\Inventory\DeviceRrdInventory;
use NimbusSage\LibrenmsRrdOps\Inventory\RrdPathResolver;
use NimbusSage\LibrenmsRrdOps\Rrdcached\RrdcachedClient;
use NimbusSage\LibrenmsRrdOps\Storage\LocalStorageAdapter;
use NimbusSage\LibrenmsRrdOps\Tests\Rrdcached\FakeRrdcachedServer;
use NimbusSage\LibrenmsRrdOps\Tests\Support\FakeDeviceRepository;
use NimbusSage\LibrenmsRrdOps\Tests\Support\FakeStorageAdapter;

it('reads daemon stats and the queue when online', function () {
    $server = FakeRrdcachedServer::start([
        "0 PONG\n",
        "4 Statistics follow\nQueueLength: 2\nUpdatesReceived: 5\nUpdatesWritten: 4\nJournalBytes: 100\n",
        "1 Queue follows\n3 /rrd/a.rrd\n",
    ], connections: 3);

    $data = (new DashboardData(new RrdcachedClient($server->address), 7))->collect();

    expect($data['cache']['online'])->toBeTrue()
        ->and($data['cache']['latency_ms'])->toBeGreaterThanOrEqual(0)
        ->and($data['stats']['QueueLength'])->toBe(2)
        ->and($data['queue'][0]['file'])->toBe('/rrd/a.rrd');
    $server->received();
});

it('does not throw when the daemon is unreachable', function () {
    $data = (new DashboardData(new RrdcachedClient('127.0.0.1:1', 0.2), 7))->collect();

    expect($data['cache']['online'])->toBeFalse()
        ->and($data['cache']['error'])->not->toBeNull();
});

it('includes the inventory when a storage adapter is available', function () {
    $inventory = new DeviceRrdInventory(
        new FakeDeviceRepository([new DeviceRecord(1, '10.0.0.1', 'sw1', true, false)]),
        new FakeStorageAdapter(['/rrd/10.0.0.1']),
        new RrdPathResolver('/rrd'),
    );

    $data = (new DashboardData(new RrdcachedClient('127.0.0.1:1', 0.2), 7, $inventory))->collect();

    expect($data['inventory'])->not->toBeNull()
        ->and($data['inventory']->missing)->toBe([]);
});

it('reports disk usage for a configured local path', function () {
    $root = sys_get_temp_dir() . '/rrd-ops-dashboard-' . bin2hex(random_bytes(4));
    mkdir($root);

    try {
        $data = (new DashboardData(
            new RrdcachedClient('127.0.0.1:1', 0.2),
            7,
            null,
            new LocalStorageAdapter($root),
            $root,
        ))->collect();

        expect($data['disk']['total'])->toBeGreaterThan(0);
    } finally {
        rmdir($root);
    }
});

it('skips disk usage when no path is configured', function () {
    $data = (new DashboardData(new RrdcachedClient('127.0.0.1:1', 0.2), 7))->collect();

    expect($data['disk'])->toBeNull();
});
