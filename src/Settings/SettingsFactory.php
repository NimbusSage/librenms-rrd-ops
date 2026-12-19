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
            array_merge((array) config('rrd-ops', []), (array) config('librenms', [])),
        );
    }
}
