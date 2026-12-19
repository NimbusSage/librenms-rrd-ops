<?php

namespace NimbusSage\LibrenmsRrdOps\Storage;

interface StorageAdapter
{
    /**
     * The configured root, normalized without a trailing slash.
     */
    public function root(): string;

    public function exists(string $path): bool;

    /**
     * Recursive size in bytes.
     */
    public function size(string $path): int;

    /**
     * Newest modification time in the tree, or the directory's own time.
     */
    public function modifiedAt(string $path): ?int;

    /**
     * @return list<string> absolute directory paths, sorted
     */
    public function listDirectories(string $path): array;

    /**
     * @return array{total: int, used: int, free: int}
     */
    public function diskUsage(string $path): array;

    public function makeDirectory(string $path): void;

    public function move(string $from, string $to): void;

    public function delete(string $path): void;
}
