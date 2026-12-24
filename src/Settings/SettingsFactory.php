<?php

namespace NimbusSage\LibrenmsRrdOps\Settings;

use LibreNMS\Interfaces\Plugins\PluginManagerInterface;
use NimbusSage\LibrenmsRrdOps\RrdOpsServiceProvider;

final class SettingsFactory
{
    public static function make(PluginManagerInterface $manager): SettingsData
    {
        return SettingsData::fromArray(
            $manager->getSettings(RrdOpsServiceProvider::PLUGIN_NAME),
            self::librenmsDefaults(),
        );
    }

    /**
     * LibreNMS keeps its settings behind this container entry, not in Laravel's config().
     *
     * @return array<string, mixed>
     */
    private static function librenmsDefaults(): array
    {
        $config = app('librenms-config');

        return [
            'rrdcached' => $config->get('rrdcached'),
            'rrd_dir' => $config->get('rrd_dir'),
        ];
    }
}
