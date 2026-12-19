<?php

namespace NimbusSage\LibrenmsRrdOps;

use Illuminate\Support\ServiceProvider;
use LibreNMS\Interfaces\Plugins\Hooks\MenuEntryHook;
use LibreNMS\Interfaces\Plugins\Hooks\SettingsHook;
use LibreNMS\Interfaces\Plugins\PluginManagerInterface;
use NimbusSage\LibrenmsRrdOps\Hooks\MenuEntry;
use NimbusSage\LibrenmsRrdOps\Hooks\Settings;

final class RrdOpsServiceProvider extends ServiceProvider
{
    public const PLUGIN_NAME = 'rrd-ops';

    public function boot(PluginManagerInterface $pluginManager): void
    {
        $pluginManager->publishHook(self::PLUGIN_NAME, MenuEntryHook::class, MenuEntry::class);
        $pluginManager->publishHook(self::PLUGIN_NAME, SettingsHook::class, Settings::class);

        if (! $pluginManager->pluginEnabled(self::PLUGIN_NAME)) {
            return;
        }

        $this->loadRoutesFrom(__DIR__ . '/../routes/web.php');
        $this->loadViewsFrom(__DIR__ . '/../resources/views', self::PLUGIN_NAME);
        $this->loadMigrationsFrom(__DIR__ . '/../database/migrations');
        $this->mergeConfigFrom(__DIR__ . '/../config/rrd-ops.php', self::PLUGIN_NAME);
    }
}
