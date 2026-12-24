<?php

use NimbusSage\LibrenmsRrdOps\Audit\AuditSink;
use NimbusSage\LibrenmsRrdOps\Cache\CacheOperations;
use NimbusSage\LibrenmsRrdOps\Inventory\DeviceRecord;
use NimbusSage\LibrenmsRrdOps\Rrdcached\RrdcachedClient;
use NimbusSage\LibrenmsRrdOps\Rrdcached\RrdcachedException;
use NimbusSage\LibrenmsRrdOps\Tests\Rrdcached\FakeRrdcachedServer;

final class CacheFakeAudit implements AuditSink
{
    /** @var list<array<string, mixed>> */
    public array $entries = [];

    public function record(?int $userId, string $action, string $result, ?int $deviceId = null, ?string $sourcePath = null, ?string $targetPath = null, ?string $detail = null): void
    {
        $this->entries[] = compact('userId', 'action', 'result', 'deviceId', 'sourcePath', 'targetPath', 'detail');
    }
}

function cacheDevice(): DeviceRecord
{
    return new DeviceRecord(1, '10.0.0.1', 'sw1', true, false);
}

it('flushes every cached file of one device and audits it', function () {
    $server = FakeRrdcachedServer::start([
        "2 RRDs\nports/port-id1.rrd\nhealth.rrd\n",
        "0 Success\n",
        "0 Success\n",
    ], connections: 3);
    $audit = new CacheFakeAudit();
    $operations = new CacheOperations(new RrdcachedClient($server->address), $audit);

    $operations->flushDevice(cacheDevice(), 99);

    expect($server->received())->toBe([
        'LIST RECURSIVE /10.0.0.1',
        'FLUSH 10.0.0.1/ports/port-id1.rrd',
        'FLUSH 10.0.0.1/health.rrd',
    ])
        ->and($audit->entries[0]['action'])->toBe('flush')
        ->and($audit->entries[0]['result'])->toBe('success')
        ->and($audit->entries[0]['deviceId'])->toBe(1);
});

it('audits a failed flush and rethrows', function () {
    $server = FakeRrdcachedServer::start([
        "1 RRDs\nhealth.rrd\n",
        "-1 No such file\n",
    ], connections: 2);
    $audit = new CacheFakeAudit();
    $operations = new CacheOperations(new RrdcachedClient($server->address), $audit);

    expect(fn () => $operations->flushDevice(cacheDevice(), 99))->toThrow(RrdcachedException::class);

    expect($audit->entries[0]['result'])->toBe('failure');
    $server->received();
});

it('skips files that rrdcached has nothing in memory for', function () {
    $server = FakeRrdcachedServer::start([
        "2 RRDs\nhealth.rrd\nuptime.rrd\n",
        "-1 /rrd/10.0.0.1/health.rrd - No such file or directory\n",
        "0 /rrd/10.0.0.1/uptime.rrd suspended\n",
    ], connections: 3);
    $audit = new CacheFakeAudit();

    (new CacheOperations(new RrdcachedClient($server->address), $audit))->suspendDevice(cacheDevice(), 99);

    expect($audit->entries[0]['result'])->toBe('success')
        ->and($audit->entries[0]['detail'])->toBe('1 files');
    $server->received();
});

it('refuses to report success when no cached files exist', function () {
    $server = FakeRrdcachedServer::start(["0 Success\n"]);
    $audit = new CacheFakeAudit();
    $operations = new CacheOperations(new RrdcachedClient($server->address), $audit);

    expect(fn () => $operations->flushDevice(cacheDevice(), 99))->toThrow(RrdcachedException::class);

    expect($audit->entries[0]['result'])->toBe('failure');
    $server->received();
});

it('flushes everything', function () {
    $server = FakeRrdcachedServer::start(["0 Success\n"]);

    (new CacheOperations(new RrdcachedClient($server->address), new CacheFakeAudit()))->flushAll(99);

    expect($server->received())->toBe(['FLUSHALL']);
});

it('suspends and resumes every cached file of a device', function () {
    $server = FakeRrdcachedServer::start([
        "1 RRDs\nhealth.rrd\n",
        "0 Success\n",
        "1 RRDs\nhealth.rrd\n",
        "0 Success\n",
    ], connections: 4);
    $operations = new CacheOperations(new RrdcachedClient($server->address), new CacheFakeAudit());

    $operations->suspendDevice(cacheDevice(), 99);
    $operations->resumeDevice(cacheDevice(), 99);

    expect($server->received())->toBe([
        'LIST RECURSIVE /10.0.0.1',
        'SUSPEND 10.0.0.1/health.rrd',
        'LIST RECURSIVE /10.0.0.1',
        'RESUME 10.0.0.1/health.rrd',
    ]);
});
