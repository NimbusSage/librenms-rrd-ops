<?php

use NimbusSage\LibrenmsRrdOps\Audit\AuditSink;
use NimbusSage\LibrenmsRrdOps\Cache\CacheOperations;
use NimbusSage\LibrenmsRrdOps\Inventory\DeviceRecord;
use NimbusSage\LibrenmsRrdOps\Inventory\RrdPathResolver;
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

it('flushes one device and audits it', function () {
    $server = FakeRrdcachedServer::start(["0 Success\n"]);
    $audit = new CacheFakeAudit();
    $operations = new CacheOperations(new RrdcachedClient($server->address), $audit, new RrdPathResolver('/rrd'));

    $operations->flushDevice(cacheDevice(), 99);

    expect($server->received())->toBe(['FLUSH /rrd/10.0.0.1'])
        ->and($audit->entries[0]['action'])->toBe('flush')
        ->and($audit->entries[0]['result'])->toBe('success')
        ->and($audit->entries[0]['deviceId'])->toBe(1);
});

it('audits a failed flush and rethrows', function () {
    $server = FakeRrdcachedServer::start(["-1 No such file\n"]);
    $audit = new CacheFakeAudit();
    $operations = new CacheOperations(new RrdcachedClient($server->address), $audit, new RrdPathResolver('/rrd'));

    expect(fn () => $operations->flushDevice(cacheDevice(), 99))->toThrow(RrdcachedException::class);

    expect($audit->entries[0]['result'])->toBe('failure');
    $server->received();
});

it('flushes everything', function () {
    $server = FakeRrdcachedServer::start(["0 Success\n"]);

    (new CacheOperations(new RrdcachedClient($server->address), new CacheFakeAudit(), new RrdPathResolver('/rrd')))->flushAll(99);

    expect($server->received())->toBe(['FLUSHALL']);
});

it('suspends and resumes a device', function () {
    $server = FakeRrdcachedServer::start(["0 Success\n", "0 Success\n"], connections: 2);
    $operations = new CacheOperations(new RrdcachedClient($server->address), new CacheFakeAudit(), new RrdPathResolver('/rrd'));

    $operations->suspendDevice(cacheDevice(), 99);
    $operations->resumeDevice(cacheDevice(), 99);

    expect($server->received())->toBe(['SUSPEND /rrd/10.0.0.1', 'RESUME /rrd/10.0.0.1']);
});
