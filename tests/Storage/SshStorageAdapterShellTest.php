<?php

use NimbusSage\LibrenmsRrdOps\Storage\CommandResult;
use NimbusSage\LibrenmsRrdOps\Storage\CommandRunner;
use NimbusSage\LibrenmsRrdOps\Storage\SshStorageAdapter;
use NimbusSage\LibrenmsRrdOps\Storage\SshTarget;
use NimbusSage\LibrenmsRrdOps\Storage\StorageException;
use NimbusSage\LibrenmsRrdOps\Storage\StoredDirectory;
use NimbusSage\LibrenmsRrdOps\Storage\SymfonyProcessRunner;

/**
 * Runs the remote command in a local shell instead of over SSH, so the exact
 * command lines are checked by the programs that have to understand them.
 */
final class LocalShellRunner implements CommandRunner
{
    public function run(array $argv, int $timeoutSeconds = 30): CommandResult
    {
        return (new SymfonyProcessRunner())->run(['sh', '-c', (string) end($argv)], $timeoutSeconds);
    }
}

beforeEach(function () {
    $this->root = sys_get_temp_dir() . '/rrd-ops-shell-' . bin2hex(random_bytes(4));
    mkdir($this->root . '/sw 1/ports', recursive: true);
    file_put_contents($this->root . '/sw 1/uptime.rrd', 'x');
    file_put_contents($this->root . '/sw 1/ports/port-id1.rrd', 'xyz');
    touch($this->root . '/sw 1/uptime.rrd', 1_700_000_000);
    touch($this->root . '/sw 1/ports/port-id1.rrd', 1_700_000_500);
    $this->storage = new SshStorageAdapter(
        new LocalShellRunner(),
        new SshTarget('rrd.example', 22, 'librenms', '/dev/null'),
        $this->root,
    );
});

afterEach(fn () => (new SymfonyProcessRunner())->run(['rm', '-rf', $this->root]));

it('tells existing directories from missing ones', function () {
    expect($this->storage->exists($this->root . '/sw 1'))->toBeTrue()
        ->and($this->storage->exists($this->root . '/sw2'))->toBeFalse();
});

it('reads the directories with their newest file time and size', function () {
    mkdir($this->root . '/empty');
    touch($this->root . '/empty', 1_600_000_000);
    mkdir($this->root . '/.snapshot');
    mkdir($this->root . '/quarantine');
    file_put_contents($this->root . '/file.txt', 'x');
    symlink('/etc', $this->root . '/link');

    expect($this->storage->directories($this->root, ['quarantine']))->toEqual([
        new StoredDirectory($this->root . '/empty', 1_600_000_000, 0),
        new StoredDirectory($this->root . '/sw 1', 1_700_000_500, 4),
    ]);
});

it('follows a root that is a symlink', function () {
    $link = $this->root . '-link';
    symlink($this->root, $link);

    try {
        $storage = new SshStorageAdapter(new LocalShellRunner(), new SshTarget('rrd.example', 22, 'librenms', '/dev/null'), $link);

        expect(array_column($storage->directories($link), 'path'))->toBe([$link . '/sw 1']);
    } finally {
        unlink($link);
    }
});

it('reports a scan that could not read everything', function () {
    file_put_contents($this->root . '/find', "#!/bin/sh\necho \"find: './sw 1': Permission denied\" >&2\nexit 1\n");
    chmod($this->root . '/find', 0755);
    $path = (string) getenv('PATH');
    putenv('PATH=' . $this->root . ':' . $path);

    try {
        $this->storage->directories($this->root);
    } finally {
        putenv('PATH=' . $path);
    }
})->throws(StorageException::class, 'Permission denied');

it('reads disk usage', function () {
    expect($this->storage->diskUsage($this->root)['total'])->toBeGreaterThan(0);
});

it('moves a directory and refuses to overwrite one', function () {
    $this->storage->move($this->root . '/sw 1', $this->root . '/10.0.0.2');

    expect(is_file($this->root . '/10.0.0.2/ports/port-id1.rrd'))->toBeTrue();

    mkdir($this->root . '/other');
    $this->storage->move($this->root . '/other', $this->root . '/10.0.0.2');
})->throws(StorageException::class);

it('does not follow a symlink out of the root', function () {
    symlink(sys_get_temp_dir(), $this->root . '/escape');

    $this->storage->move($this->root . '/sw 1', $this->root . '/escape/sw1');
})->throws(StorageException::class, 'path escapes the storage root');
