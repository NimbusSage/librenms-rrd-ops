<?php

namespace NimbusSage\LibrenmsRrdOps\Tests\Support;

use LibreNMS\Interfaces\Plugins\PluginManagerInterface;

final class FakePluginManager implements PluginManagerInterface
{
    /**
     * @param  array<string, mixed>  $settings
     */
    public function __construct(private readonly array $settings)
    {
    }

    public function publishHook(string $pluginName, string $hookType, string $implementationClass): bool
    {
        return true;
    }

    public function hasHooks(string $hookType, array $args = [], ?string $plugin = null): bool
    {
        return false;
    }

    public function call(string $hookType, array $args = [], ?string $plugin = null): array
    {
        return [];
    }

    public function getSettings(string $pluginName): array
    {
        return $this->settings;
    }

    public function setSettings(string $pluginName, array $settings): bool
    {
        return false;
    }

    public function pluginExists(string $pluginName): bool
    {
        return true;
    }

    public function pluginEnabled(string $pluginName): bool
    {
        return true;
    }

    public function cleanupPlugins(): void
    {
    }
}
