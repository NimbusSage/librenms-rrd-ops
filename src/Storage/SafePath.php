<?php

namespace NimbusSage\LibrenmsRrdOps\Storage;

final class SafePath
{
    /**
     * Resolve a path against a root and refuse anything that escapes it.
     *
     * This is pure string handling: it does not touch the filesystem and does
     * not resolve symlinks. Callers that operate on real files must check
     * realpath containment afterwards.
     *
     * @throws \InvalidArgumentException
     */
    public static function resolve(string $root, string $path): string
    {
        if (str_contains($path, "\0") || str_contains($root, "\0")) {
            throw new \InvalidArgumentException('Paths must not contain NUL bytes');
        }

        $root = self::normalize($root);

        if ($root === '/') {
            throw new \InvalidArgumentException('The storage root must not be the filesystem root');
        }

        if (! str_starts_with($path, '/')) {
            $path = $root . '/' . $path;
        }

        $resolved = self::normalize($path);

        if ($resolved !== $root && ! str_starts_with($resolved, $root . '/')) {
            throw new \InvalidArgumentException("Path $path is outside the storage root $root");
        }

        return $resolved;
    }

    private static function normalize(string $path): string
    {
        $segments = [];

        foreach (explode('/', str_replace('\\', '/', $path)) as $segment) {
            if ($segment === '' || $segment === '.') {
                continue;
            }

            if ($segment === '..') {
                if ($segments === []) {
                    throw new \InvalidArgumentException("Path $path escapes the filesystem root");
                }

                array_pop($segments);

                continue;
            }

            $segments[] = $segment;
        }

        return '/' . implode('/', $segments);
    }
}
