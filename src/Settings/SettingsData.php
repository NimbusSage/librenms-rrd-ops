<?php

namespace NimbusSage\LibrenmsRrdOps\Settings;

final readonly class SettingsData
{
    public const DRIVERS = ['rrdcached', 'local', 'ssh'];

    public function __construct(
        public string $rrdcachedAddress,
        public string $storageDriver,
        public string $rrdDirectory,
        public ?string $localRrdPath,
        public ?string $sshHost,
        public int $sshPort,
        public ?string $sshUser,
        public ?string $sshKeyPath,
        public int $staleAfterDays,
        public int $discoveryTimeout,
        public bool $destructiveActionsEnabled,
    ) {
    }

    /**
     * @param  array<string, mixed>  $pluginSettings
     * @param  array<string, mixed>  $librenmsConfig
     */
    public static function fromArray(array $pluginSettings, array $librenmsConfig): self
    {
        $driver = (string) ($pluginSettings['storage_driver'] ?? 'rrdcached');

        return new self(
            rrdcachedAddress: self::stringValue($pluginSettings['rrdcached_address'] ?? $librenmsConfig['rrdcached'] ?? ''),
            storageDriver: in_array($driver, self::DRIVERS, true) ? $driver : 'rrdcached',
            rrdDirectory: self::stringValue($pluginSettings['rrd_directory'] ?? $librenmsConfig['rrd_dir'] ?? ''),
            localRrdPath: self::nullableString($pluginSettings['local_rrd_path'] ?? null),
            sshHost: self::nullableString($pluginSettings['ssh_host'] ?? null),
            sshPort: self::port($pluginSettings['ssh_port'] ?? 22),
            sshUser: self::nullableString($pluginSettings['ssh_user'] ?? null),
            sshKeyPath: self::nullableString($pluginSettings['ssh_key_path'] ?? null),
            staleAfterDays: self::clampInt($pluginSettings['stale_after_days'] ?? 7, 1, 365, 7),
            discoveryTimeout: self::clampInt($pluginSettings['discovery_timeout'] ?? 30, 5, 300, 30),
            destructiveActionsEnabled: filter_var($pluginSettings['destructive_actions_enabled'] ?? false, FILTER_VALIDATE_BOOLEAN),
        );
    }

    private static function stringValue(mixed $value): string
    {
        return trim((string) $value);
    }

    private static function nullableString(mixed $value): ?string
    {
        $string = self::stringValue($value);

        return $string === '' ? null : $string;
    }

    private static function port(mixed $value): int
    {
        $port = filter_var($value, FILTER_VALIDATE_INT);

        return $port === false || $port < 1 || $port > 65535 ? 22 : $port;
    }

    private static function clampInt(mixed $value, int $min, int $max, int $fallback): int
    {
        $int = filter_var($value, FILTER_VALIDATE_INT);

        if ($int === false) {
            return $fallback;
        }

        return max($min, min($max, $int));
    }
}
