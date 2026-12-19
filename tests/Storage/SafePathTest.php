<?php

use NimbusSage\LibrenmsRrdOps\Storage\SafePath;

it('rejects traversal', function () {
    SafePath::resolve('/rrd', '/rrd/../etc/passwd');
})->throws(InvalidArgumentException::class);

it('accepts a child path', function () {
    expect(SafePath::resolve('/rrd', '/rrd/10.0.0.1'))->toBe('/rrd/10.0.0.1');
});

it('resolves a relative child against the root', function () {
    expect(SafePath::resolve('/rrd', '10.0.0.1/ports'))->toBe('/rrd/10.0.0.1/ports');
});

it('normalizes duplicate and trailing slashes', function () {
    expect(SafePath::resolve('/rrd/', '/rrd//a/'))->toBe('/rrd/a');
});

it('rejects NUL bytes', function () {
    SafePath::resolve('/rrd', "/rrd/a\0b");
})->throws(InvalidArgumentException::class);

it('rejects a path that is not under the root', function () {
    SafePath::resolve('/rrd', '/etc/passwd');
})->throws(InvalidArgumentException::class);
