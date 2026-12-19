<?php

use NimbusSage\LibrenmsRrdOps\Storage\CommandResult;
use NimbusSage\LibrenmsRrdOps\Storage\CommandRunner;
use NimbusSage\LibrenmsRrdOps\Storage\SshStorageAdapter;
use NimbusSage\LibrenmsRrdOps\Storage\SshTarget;
use NimbusSage\LibrenmsRrdOps\Storage\StorageException;

final class RecordingRunner implements CommandRunner
{
    /** @var list<string> */
    public array $lastArgv = [];

    public function __construct(private CommandResult $result)
    {
    }

    public function run(array $argv, int $timeoutSeconds = 30): CommandResult
    {
        $this->lastArgv = $argv;

        return $this->result;
    }
}

function sshAdapter(RecordingRunner $runner): SshStorageAdapter
{
    return new SshStorageAdapter(
        $runner,
        new SshTarget('rrd.example', 2222, 'librenms', '/home/librenms/.ssh/id_ed25519'),
        '/mnt/rrds',
    );
}

it('builds a safe ssh argv', function () {
    $runner = new RecordingRunner(new CommandResult(0, '', ''));

    (sshAdapter($runner))->exists('/mnt/rrds/10.0.0.1');

    expect($runner->lastArgv[0])->toBe('ssh')
        ->and($runner->lastArgv)->toContain('BatchMode=yes')
        ->and($runner->lastArgv)->toContain('2222')
        ->and($runner->lastArgv)->toContain('librenms@rrd.example')
        ->and($runner->lastArgv)->toContain('test -d -- ' . escapeshellarg('/mnt/rrds/10.0.0.1'));
});

it('refuses to overwrite an existing remote target', function () {
    $runner = new RecordingRunner(new CommandResult(0, '', ''));

    (sshAdapter($runner))->move('/mnt/rrds/a', '/mnt/rrds/b');

    $remote = end($runner->lastArgv);
    expect($remote)->toContain('test ! -e --')
        ->and($remote)->toContain('mv -T --')
        ->and($remote)->toContain('readlink -m');
});

it('quotes hostile hostnames instead of splitting them into commands', function () {
    $runner = new RecordingRunner(new CommandResult(0, '', ''));
    $hostile = "/mnt/rrds/10.0.0.2'; rm -rf / #";

    (sshAdapter($runner))->move('/mnt/rrds/10.0.0.1', $hostile);

    $remote = end($runner->lastArgv);

    expect($remote)->toContain(escapeshellarg($hostile))
        ->and($remote)->toContain("'\\''");
    expect(array_filter($runner->lastArgv, fn ($part) => $part === 'rm'))->toBe([]);
});

it('refuses remote paths outside the root', function () {
    $runner = new RecordingRunner(new CommandResult(0, '', ''));

    (sshAdapter($runner))->delete('/mnt/rrds/../../etc');
})->throws(InvalidArgumentException::class);

it('turns a non-zero exit into an exception with stderr', function () {
    $runner = new RecordingRunner(new CommandResult(1, '', 'Permission denied'));

    (sshAdapter($runner))->move('/mnt/rrds/a', '/mnt/rrds/b');
})->throws(StorageException::class, 'Permission denied');

it('parses a directory listing into absolute paths', function () {
    $runner = new RecordingRunner(new CommandResult(0, "alpha\nbeta\n", ''));

    expect((sshAdapter($runner))->listDirectories('/mnt/rrds'))->toBe(['/mnt/rrds/alpha', '/mnt/rrds/beta']);
});
