<?php

use NimbusSage\LibrenmsRrdOps\Storage\LocalStorageAdapter;
use NimbusSage\LibrenmsRrdOps\Storage\StoredDirectory;

beforeEach(function () {
    $this->root = sys_get_temp_dir() . '/rrd-ops-test-' . bin2hex(random_bytes(4));
    mkdir($this->root . '/alpha', 0777, true);
    mkdir($this->root . '/beta', 0777, true);
    file_put_contents($this->root . '/alpha/data.rrd', str_repeat('x', 16));
    $this->adapter = new LocalStorageAdapter($this->root);
});

afterEach(function () {
    exec('rm -rf ' . escapeshellarg($this->root));
});

it('detects existing directories', function () {
    expect($this->adapter->exists($this->root . '/alpha'))->toBeTrue()
        ->and($this->adapter->exists($this->root . '/nope'))->toBeFalse();
});

it('reads the directories with their newest file time and size', function () {
    mkdir($this->root . '/alpha/ports');
    file_put_contents($this->root . '/alpha/ports/port-id1.rrd', 'xyz');
    touch($this->root . '/alpha/data.rrd', 1_700_000_000);
    touch($this->root . '/alpha/ports/port-id1.rrd', 1_700_000_500);
    touch($this->root . '/beta', 1_600_000_000);
    mkdir($this->root . '/.snapshot');
    mkdir($this->root . '/quarantine');
    file_put_contents($this->root . '/file.txt', 'x');
    symlink('/etc', $this->root . '/link');

    expect($this->adapter->directories($this->root, ['quarantine']))->toEqual([
        new StoredDirectory($this->root . '/alpha', 1_700_000_500, 19),
        new StoredDirectory($this->root . '/beta', 1_600_000_000, 0),
    ]);
});

it('reports disk usage', function () {
    $usage = $this->adapter->diskUsage($this->root);

    expect($usage['total'])->toBeGreaterThan(0)
        ->and($usage['free'])->toBeGreaterThanOrEqual(0);
});

it('moves and deletes directories', function () {
    $this->adapter->move($this->root . '/alpha', $this->root . '/gamma');
    expect($this->adapter->exists($this->root . '/gamma'))->toBeTrue()
        ->and($this->adapter->exists($this->root . '/alpha'))->toBeFalse();

    $this->adapter->delete($this->root . '/gamma');
    expect($this->adapter->exists($this->root . '/gamma'))->toBeFalse();
});

it('unlinks a symlink instead of deleting its target', function () {
    mkdir($this->root . '/target');
    file_put_contents($this->root . '/target/keep.txt', 'keep');
    symlink($this->root . '/target', $this->root . '/link-to-target');

    $this->adapter->delete($this->root . '/link-to-target');

    expect(is_link($this->root . '/link-to-target'))->toBeFalse()
        ->and(is_dir($this->root . '/target'))->toBeTrue()
        ->and(file_exists($this->root . '/target/keep.txt'))->toBeTrue();
});

it('refuses paths outside the root', function () {
    $this->adapter->delete('/etc');
})->throws(InvalidArgumentException::class);

it('refuses a symlink that escapes the root', function () {
    symlink('/etc', $this->root . '/escape');

    $this->adapter->directories($this->root . '/escape');
})->throws(InvalidArgumentException::class);
