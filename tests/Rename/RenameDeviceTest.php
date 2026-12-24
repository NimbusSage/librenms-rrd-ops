<?php

use NimbusSage\LibrenmsRrdOps\Audit\AuditSink;
use NimbusSage\LibrenmsRrdOps\Inventory\DeviceRecord;
use NimbusSage\LibrenmsRrdOps\Inventory\DeviceRepository;
use NimbusSage\LibrenmsRrdOps\Inventory\RrdPathResolver;
use NimbusSage\LibrenmsRrdOps\Rename\DiscoveryRunner;
use NimbusSage\LibrenmsRrdOps\Rename\RenameDevice;
use NimbusSage\LibrenmsRrdOps\Rrdcached\RrdcachedClient;
use NimbusSage\LibrenmsRrdOps\Storage\StorageAdapter;
use NimbusSage\LibrenmsRrdOps\Storage\StorageException;
use NimbusSage\LibrenmsRrdOps\Tests\Rrdcached\FakeRrdcachedServer;

final class RenameFakeDevices implements DeviceRepository
{
    /** @param list<DeviceRecord> $devices */
    public function __construct(
        public array $devices,
        public array $updates = [],
        public bool $failUpdate = false,
    ) {
    }

    public function all(): array
    {
        return $this->devices;
    }

    public function find(int $id): ?DeviceRecord
    {
        foreach ($this->devices as $device) {
            if ($device->id === $id) {
                return $device;
            }
        }

        return null;
    }

    public function search(string $term, int $limit = 50): array
    {
        return array_slice(array_values(array_filter(
            $this->devices,
            fn (DeviceRecord $device): bool => str_contains(strtolower($device->hostname), strtolower($term)),
        )), 0, $limit);
    }

    public function updateHostname(int $id, string $hostname): void
    {
        if ($this->failUpdate) {
            throw new RuntimeException('db down');
        }

        $this->updates[] = [$id, $hostname];
    }
}

final class RenameRecordingStorage implements StorageAdapter
{
    /** @var list<array{0: string, 1: string}> */
    public array $moves = [];

    /** @param list<string> $existing */
    public function __construct(public array $existing, public bool $failMove = false)
    {
    }

    public function root(): string
    {
        return '/rrd';
    }

    public function exists(string $path): bool
    {
        return in_array($path, $this->existing, true);
    }

    public function size(string $path): int
    {
        return 0;
    }

    public function modifiedAt(string $path): ?int
    {
        return null;
    }

    public function listDirectories(string $path): array
    {
        return $this->existing;
    }

    public function diskUsage(string $path): array
    {
        return ['total' => 0, 'used' => 0, 'free' => 0];
    }

    public function makeDirectory(string $path): void
    {
    }

    public function move(string $from, string $to): void
    {
        if ($this->failMove) {
            throw new StorageException('move failed');
        }

        $this->moves[] = [$from, $to];
        $this->existing = array_values(array_diff($this->existing, [$from]));
        $this->existing[] = $to;
    }

    public function delete(string $path): void
    {
    }
}

final class RenameFakeDiscovery implements DiscoveryRunner
{
    /** @var list<string> */
    public array $calls = [];

    public function run(string $hostname, int $timeoutSeconds): string
    {
        $this->calls[] = $hostname;

        return 'discovery ok';
    }
}

final class RenameFakeAudit implements AuditSink
{
    /** @var list<array<string, mixed>> */
    public array $entries = [];

    public function record(?int $userId, string $action, string $result, ?int $deviceId = null, ?string $sourcePath = null, ?string $targetPath = null, ?string $detail = null): void
    {
        $this->entries[] = compact('userId', 'action', 'result', 'deviceId', 'sourcePath', 'targetPath', 'detail');
    }
}

/**
 * @return array{device: RenameDevice, devices: RenameFakeDevices, storage: RenameRecordingStorage, discovery: RenameFakeDiscovery, audit: RenameFakeAudit}
 */
function renameHarness(
    array $existing = ['/rrd/10.0.0.1'],
    bool $failUpdate = false,
    bool $failMove = false,
    ?RrdcachedClient $cache = null,
): array {
    $devices = new RenameFakeDevices([new DeviceRecord(1, '10.0.0.1', 'sw1', true, false)], failUpdate: $failUpdate);
    $storage = new RenameRecordingStorage($existing, $failMove);
    $discovery = new RenameFakeDiscovery();
    $audit = new RenameFakeAudit();

    $device = new RenameDevice(
        $cache ?? new RrdcachedClient('127.0.0.1:1', 0.1),
        $storage,
        $devices,
        $discovery,
        $audit,
        new RrdPathResolver('/rrd'),
    );

    return compact('device', 'devices', 'storage', 'discovery', 'audit');
}

it('rejects an invalid IP in preflight', function () {
    $harness = renameHarness();

    $preflight = $harness['device']->preflight(1, 'not-an-ip');

    expect($preflight['ok'])->toBeFalse()
        ->and($preflight['checks']['valid_ip'])->toBeFalse();
});

it('rejects a hostname used by another device', function () {
    $harness = renameHarness();
    $harness['devices']->devices[] = new DeviceRecord(2, '10.0.0.2', 'sw2', true, false);

    $preflight = $harness['device']->preflight(1, '10.0.0.2');

    expect($preflight['checks']['target_free'])->toBeFalse();
});

it('rejects a missing source directory', function () {
    $harness = renameHarness(existing: []);

    $preflight = $harness['device']->preflight(1, '10.0.0.2');

    expect($preflight['checks']['source_exists'])->toBeFalse();
});

it('rejects an existing target directory', function () {
    $harness = renameHarness(existing: ['/rrd/10.0.0.1', '/rrd/10.0.0.2']);

    $preflight = $harness['device']->preflight(1, '10.0.0.2');

    expect($preflight['checks']['target_absent'])->toBeFalse();
});

it('moves the directory, updates the device and runs discovery', function () {
    $server = FakeRrdcachedServer::start([
        "2 RRDs\nuptime.rrd\nports/port-id1.rrd\n",
        "0 Success\n",
        "0 Success\n",
    ], connections: 3);
    $harness = renameHarness(cache: new RrdcachedClient($server->address));

    $result = $harness['device']->rename(1, '10.0.0.2', 99);

    expect($result->ok)->toBeTrue()
        ->and($harness['storage']->moves)->toBe([['/rrd/10.0.0.1', '/rrd/10.0.0.2']])
        ->and($harness['devices']->updates)->toBe([[1, '10.0.0.2']])
        ->and($harness['discovery']->calls)->toBe(['10.0.0.2'])
        ->and($harness['audit']->entries[0]['result'])->toBe('started')
        ->and($harness['audit']->entries[array_key_last($harness['audit']->entries)]['result'])->toBe('success')
        ->and($result->warning)->toBeNull()
        ->and($server->received())->toBe([
            'LIST RECURSIVE /10.0.0.1',
            'FLUSH 10.0.0.1/uptime.rrd',
            'FLUSH 10.0.0.1/ports/port-id1.rrd',
        ]);
});

it('rolls the directory back when the database update fails', function () {
    $harness = renameHarness(failUpdate: true);

    $result = $harness['device']->rename(1, '10.0.0.2', 99);

    expect($result->ok)->toBeFalse()
        ->and($harness['storage']->moves)->toBe([
            ['/rrd/10.0.0.1', '/rrd/10.0.0.2'],
            ['/rrd/10.0.0.2', '/rrd/10.0.0.1'],
        ])
        ->and($harness['audit']->entries[array_key_last($harness['audit']->entries)]['result'])->toBe('failure')
        ->and($harness['discovery']->calls)->toBe([]);
});

it('continues with a warning when rrdcached cannot be reached', function () {
    $harness = renameHarness();

    $result = $harness['device']->rename(1, '10.0.0.2', 99);

    expect($result->ok)->toBeTrue()
        ->and($result->warning)->not->toBeNull();
});

it('does not update the device when the move fails', function () {
    $harness = renameHarness(failMove: true);

    $result = $harness['device']->rename(1, '10.0.0.2', 99);

    expect($result->ok)->toBeFalse()
        ->and($harness['devices']->updates)->toBe([])
        ->and($harness['audit']->entries[array_key_last($harness['audit']->entries)]['result'])->toBe('failure');
});
