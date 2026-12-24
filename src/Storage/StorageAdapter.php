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
     * Every directory directly under a path, without hidden ones and the excepted names.
     *
     * @param  list<string>  $except
     * @return list<StoredDirectory> sorted by path
     */
    public function directories(string $path, array $except = []): array;

    /**
     * @return array{total: int, used: int, free: int}
     */
    public function diskUsage(string $path): array;

    public function makeDirectory(string $path): void;

    public function move(string $from, string $to): void;

    public function delete(string $path): void;
}
