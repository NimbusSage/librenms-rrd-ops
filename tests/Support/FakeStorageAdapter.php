<?php

namespace NimbusSage\LibrenmsRrdOps\Tests\Support;

use NimbusSage\LibrenmsRrdOps\Storage\StorageAdapter;
use NimbusSage\LibrenmsRrdOps\Storage\StoredDirectory;

final class FakeStorageAdapter implements StorageAdapter
{
    /**
     * @param  list<string>  $directories
     * @param  array<string, int>  $mtimes
     */
    public function __construct(
        private readonly array $directories,
        private readonly array $mtimes = [],
    ) {
    }

    public function root(): string
    {
        return '/rrd';
    }

    public function exists(string $path): bool
    {
        return in_array($path, $this->directories, true);
    }

    public function directories(string $path, array $except = []): array
    {
        $names = array_filter($this->directories, fn (string $directory): bool => ! in_array(basename($directory), $except, true));

        return array_values(array_map(
            fn (string $directory): StoredDirectory => new StoredDirectory($directory, $this->mtimes[$directory] ?? time(), 0),
            $names,
        ));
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
    }

    public function delete(string $path): void
    {
    }
}
