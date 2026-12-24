<?php

use NimbusSage\LibrenmsRrdOps\Storage\StorageException;
use NimbusSage\LibrenmsRrdOps\Storage\SymfonyProcessRunner;

it('returns the exit code and output of a command', function () {
    $result = (new SymfonyProcessRunner())->run(['sh', '-c', 'echo out; echo err >&2; exit 3']);

    expect($result->exitCode)->toBe(3)
        ->and(trim($result->stdout))->toBe('out')
        ->and(trim($result->stderr))->toBe('err');
});

it('reports a command that takes too long as a storage problem', function () {
    (new SymfonyProcessRunner())->run(['sleep', '5'], 1);
})->throws(StorageException::class, 'did not finish within 1 seconds');
