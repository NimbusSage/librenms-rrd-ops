<?php

namespace NimbusSage\LibrenmsRrdOps\Http\Controllers;

use Illuminate\Contracts\View\View;
use LibreNMS\Interfaces\Plugins\PluginManagerInterface;
use NimbusSage\LibrenmsRrdOps\Dashboard\DashboardData;
use NimbusSage\LibrenmsRrdOps\Inventory\DeviceRrdInventory;
use NimbusSage\LibrenmsRrdOps\Inventory\EloquentDeviceRepository;
use NimbusSage\LibrenmsRrdOps\Inventory\RrdPathResolver;
use NimbusSage\LibrenmsRrdOps\Rrdcached\RrdcachedClient;
use NimbusSage\LibrenmsRrdOps\Settings\SettingsFactory;
use NimbusSage\LibrenmsRrdOps\Storage\StorageException;
use NimbusSage\LibrenmsRrdOps\Storage\StorageManager;

final class DashboardController
{
    public function __invoke(PluginManagerInterface $manager): View
    {
        $settings = SettingsFactory::make($manager);

        $storage = null;
        $inventory = null;

        try {
            $storage = (new StorageManager())->for($settings);
            $inventory = new DeviceRrdInventory(
                new EloquentDeviceRepository(),
                $storage,
                new RrdPathResolver($storage->root()),
            );
        } catch (StorageException) {
            // rrdcached-only mode: cache health still works, file inventory needs a storage driver
        }

        $data = (new DashboardData(
            new RrdcachedClient($settings->rrdcachedAddress),
            $settings->staleAfterDays,
            $inventory,
            $storage,
            $storage?->root(),
        ))->collect();

        return view('rrd-ops::dashboard', [
            'title' => 'RRD Ops',
            'data' => $data,
            'settings' => $settings,
        ]);
    }
}
