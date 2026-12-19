<?php

use NimbusSage\LibrenmsRrdOps\Rrdcached\RrdcachedClient;
use NimbusSage\LibrenmsRrdOps\Rrdcached\RrdcachedException;
use NimbusSage\LibrenmsRrdOps\Tests\Rrdcached\FakeRrdcachedServer;

it('parses the daemon statistics', function () {
    $server = FakeRrdcachedServer::start([
        "4 Statistics follow\nQueueLength: 0\nUpdatesReceived: 30\nUpdatesWritten: 13\nJournalBytes: 190\n",
    ]);

    $client = new RrdcachedClient($server->address);
    $stats = $client->stats();

    expect($stats['QueueLength'])->toBe(0)
        ->and($stats['UpdatesReceived'])->toBe(30)
        ->and($stats['JournalBytes'])->toBe(190);
    $server->received();
});

it('sends the flush command verbatim', function () {
    $server = FakeRrdcachedServer::start(["0 Success\n"]);

    (new RrdcachedClient($server->address))->flush('/rrd/host/a.rrd');

    expect($server->received())->toBe(['FLUSH /rrd/host/a.rrd']);
});

it('refuses arguments containing a newline', function () {
    $client = new RrdcachedClient('127.0.0.1:1');

    expect(fn () => $client->flush("a\nb"))->toThrow(RrdcachedException::class);
});

it('rejects arguments containing whitespace', function () {
    (new RrdcachedClient('127.0.0.1:1'))->flush('/rrd/a b.rrd');
})->throws(RrdcachedException::class);

it('returns null when first() gets a daemon error', function () {
    $server = FakeRrdcachedServer::start(["-1 No such file\n"]);

    expect((new RrdcachedClient($server->address))->first('x.rrd'))->toBeNull();
    $server->received();
});

it('propagates connection errors from first()', function () {
    (new RrdcachedClient('127.0.0.1:1', 0.1))->first('x.rrd');
})->throws(RrdcachedException::class);

it('throws the daemon error message', function () {
    $server = FakeRrdcachedServer::start(["-1 No such file\n"]);

    (new RrdcachedClient($server->address))->flush('/nope.rrd');
})->throws(RrdcachedException::class, 'No such file');

it('times out when the daemon never answers', function () {
    $server = FakeRrdcachedServer::start([], respond: false);

    (new RrdcachedClient($server->address, 0.2))->ping();
})->throws(RrdcachedException::class);

it('throws when the daemon is unreachable', function () {
    (new RrdcachedClient('127.0.0.1:1', 0.2))->ping();
})->throws(RrdcachedException::class);

it('parses a recursive listing', function () {
    $server = FakeRrdcachedServer::start([
        "4 Listing follows\n10.0.0.1\n10.0.0.1/ports\n10.0.0.2\n10.0.0.2/ports\n",
    ]);

    $listing = (new RrdcachedClient($server->address))->listRecursive('/');

    expect($listing)->toBe(['10.0.0.1', '10.0.0.1/ports', '10.0.0.2', '10.0.0.2/ports']);
    expect($server->received())->toBe(['LIST RECURSIVE /']);
});
