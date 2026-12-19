<?php

namespace NimbusSage\LibrenmsRrdOps\Http\Controllers;

use Illuminate\Contracts\View\View;
use LibreNMS\Interfaces\Plugins\PluginManagerInterface;
use NimbusSage\LibrenmsRrdOps\Dashboard\DashboardData;
use NimbusSage\LibrenmsRrdOps\Inventory\DeviceRrdInventory;
use NimbusSage\LibrenmsRrdOps\Inventory\EloquentDeviceRepository;
use NimbusSage\LibrenmsRrdOps\Inventory\RrdPathResolver;
use NimbusSage\LibrenmsRrdOps\RrdOpsServiceProvider;
use NimbusSage\LibrenmsRrdOps\Rrdcached\RrdcachedClient;
use NimbusSage\LibrenmsRrdOps\Settings\SettingsData;
use NimbusSage\LibrenmsRrdOps\Storage\StorageException;
use NimbusSage\LibrenmsRrdOps\Storage\StorageManager;

final class DashboardController
{
    public function __invoke(PluginManagerInterface $manager): View
    {
        $settings = SettingsData::fromArray(
            $manager->getSettings(RrdOpsServiceProvider::PLUGIN_NAME),
            (array) config('librenms', []),
        );

        $storage = null;
        $inventory = null;

        try {
            $storage = (new StorageManager())->for($settings);

            if ($settings->rrdDirectory !== '') {
                $inventory = new DeviceRrdInventory(
                    new EloquentDeviceRepository(),
                    $storage,
                    new RrdPathResolver($settings->rrdDirectory),
                );
            }
        } catch (StorageException) {
            // rrdcached-only mode: cache health still works, file inventory needs a storage driver
        }

        $data = (new DashboardData(
            new RrdcachedClient($settings->rrdcachedAddress),
            $settings->staleAfterDays,
            $inventory,
            $storage,
            $settings->localRrdPath ?? $settings->rrdDirectory,
        ))->collect();

        return view('rrd-ops::dashboard', [
            'title' => 'RRD Ops',
            'data' => $data,
            'settings' => $settings,
        ]);
    }
}
