<?php

namespace NimbusSage\LibrenmsRrdOps\Inventory;

final readonly class RrdPathResolver
{
    /** Directories in the RRD root that never belong to a device. */
    public const RESERVED = ['lost+found', 'quarantine'];

    public function __construct(private string $rrdRoot)
    {
    }

    public function root(): string
    {
        return rtrim($this->rrdRoot, '/');
    }

    public function pathFor(string $hostname): string
    {
        return $this->root() . '/' . self::directoryName($hostname);
    }

    public function hostnameFromDirectory(string $directory): ?string
    {
        $name = basename(rtrim($directory, '/'));

        if ($name === '' || in_array($name, self::RESERVED, true) || str_starts_with($name, '.')) {
            return null;
        }

        return $name;
    }

    /**
     * The directory LibreNMS keeps a host's files in. Same rule as its RrdPath::make().
     */
    public static function directoryName(string $hostname): string
    {
        return (string) preg_replace('/[^a-zA-Z0-9,._\-]/', '_', trim($hostname, '[]'));
    }
}
