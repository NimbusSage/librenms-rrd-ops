<?php

namespace NimbusSage\LibrenmsRrdOps\Tests\Support;

use NimbusSage\LibrenmsRrdOps\Storage\StorageAdapter;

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

    public function size(string $path): int
    {
        return 0;
    }

    public function modifiedAt(string $path): ?int
    {
        return $this->mtimes[$path] ?? null;
    }

    public function listDirectories(string $path): array
    {
        return $this->directories;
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
