<?php

namespace NimbusSage\LibrenmsRrdOps\Storage;

use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use FilesystemIterator;

final class LocalStorageAdapter implements StorageAdapter
{
    public function __construct(private readonly string $root)
    {
    }

    public function root(): string
    {
        return rtrim($this->root, '/');
    }

    public function exists(string $path): bool
    {
        $resolved = SafePath::resolve($this->root, $path);

        if (! file_exists($resolved)) {
            return false;
        }

        $this->contained($resolved);

        return true;
    }

    public function directories(string $path, array $except = []): array
    {
        $path = $this->existing($path);
        $entries = scandir($path);

        if ($entries === false) {
            throw new StorageException("Cannot list $path");
        }

        $directories = [];

        foreach ($entries as $entry) {
            $full = $path . '/' . $entry;

            if (str_starts_with($entry, '.') || in_array($entry, $except, true) || is_link($full) || ! is_dir($full)) {
                continue;
            }

            $directories[] = $this->directory($full);
        }

        return $directories;
    }

    public function diskUsage(string $path): array
    {
        $path = $this->existing($path);
        $total = disk_total_space($path);
        $free = disk_free_space($path);

        if ($total === false || $free === false) {
            throw new StorageException("Cannot read disk usage for $path");
        }

        return ['total' => (int) $total, 'used' => (int) ($total - $free), 'free' => (int) $free];
    }

    public function makeDirectory(string $path): void
    {
        $path = SafePath::resolve($this->root, $path);
        $existing = dirname($path);

        while (! file_exists($existing) && $existing !== '/') {
            $existing = dirname($existing);
        }

        $this->contained($existing);

        if (! is_dir($path) && ! @mkdir($path, 0775, true) && ! is_dir($path)) {
            throw new StorageException("Cannot create directory $path");
        }
    }

    public function move(string $from, string $to): void
    {
        $from = $this->existing($from);
        $to = SafePath::resolve($this->root, $to);
        $this->contained(dirname($to));

        if (file_exists($to)) {
            throw new StorageException("Target already exists: $to");
        }

        if (! @rename($from, $to)) {
            throw new StorageException("Cannot move $from to $to");
        }
    }

    public function delete(string $path): void
    {
        $resolved = SafePath::resolve($this->root, $path);

        if (is_link($resolved)) {
            $this->contained(dirname($resolved));

            if (! @unlink($resolved)) {
                throw new StorageException("Cannot delete $resolved");
            }

            return;
        }

        $path = $this->existing($path);

        if (is_link($path) || is_file($path)) {
            if (! @unlink($path)) {
                throw new StorageException("Cannot delete $path");
            }

            return;
        }

        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($path, FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST,
        );

        foreach ($iterator as $item) {
            $ok = $item->isDir() && ! $item->isLink() ? @rmdir($item->getPathname()) : @unlink($item->getPathname());

            if (! $ok) {
                throw new StorageException('Cannot delete ' . $item->getPathname());
            }
        }

        if (! @rmdir($path)) {
            throw new StorageException("Cannot delete $path");
        }
    }

    private function existing(string $path): string
    {
        $resolved = SafePath::resolve($this->root, $path);
        $real = realpath($resolved);

        if ($real === false) {
            throw new StorageException("Path does not exist: $resolved");
        }

        return $this->contained($real);
    }

    private function contained(string $path): string
    {
        $real = realpath($path);
        $root = realpath($this->root);

        if ($real === false || $root === false || ($real !== $root && ! str_starts_with($real, $root . '/'))) {
            throw new \InvalidArgumentException("Path $path escapes the storage root {$this->root}");
        }

        return $real;
    }

    private function directory(string $path): StoredDirectory
    {
        $newest = null;
        $bytes = 0;

        try {
            foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator($path, FilesystemIterator::SKIP_DOTS)) as $file) {
                if ($file->isFile() && ! $file->isLink()) {
                    $newest = max($newest ?? 0, (int) $file->getMTime());
                    $bytes += (int) $file->getSize();
                }
            }
        } catch (\UnexpectedValueException $exception) {
            throw new StorageException($exception->getMessage());
        }

        return new StoredDirectory($path, $newest ?? (int) filemtime($path), $bytes);
    }
}
