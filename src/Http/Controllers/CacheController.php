<?php

namespace NimbusSage\LibrenmsRrdOps\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use LibreNMS\Interfaces\Plugins\PluginManagerInterface;
use NimbusSage\LibrenmsRrdOps\Audit\AuditLogger;
use NimbusSage\LibrenmsRrdOps\Cache\CacheOperations;
use NimbusSage\LibrenmsRrdOps\Inventory\EloquentDeviceRepository;
use NimbusSage\LibrenmsRrdOps\Inventory\RrdPathResolver;
use NimbusSage\LibrenmsRrdOps\RrdOpsServiceProvider;
use NimbusSage\LibrenmsRrdOps\Rrdcached\RrdcachedClient;
use NimbusSage\LibrenmsRrdOps\Rrdcached\RrdcachedException;
use NimbusSage\LibrenmsRrdOps\Settings\SettingsData;

final class CacheController
{
    public function flushAll(Request $request, PluginManagerInterface $manager): RedirectResponse
    {
        try {
            $this->operations($manager)->flushAll($this->userId($request));
        } catch (RrdcachedException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('success', 'Flushed all pending updates to disk.');
    }

    public function device(Request $request, PluginManagerInterface $manager, int $device, string $operation): RedirectResponse
    {
        $record = (new EloquentDeviceRepository())->find($device);

        if ($record === null) {
            return back()->with('error', 'Device not found.');
        }

        $operations = $this->operations($manager);

        try {
            match ($operation) {
                'flush' => $operations->flushDevice($record, $this->userId($request)),
                'suspend' => $operations->suspendDevice($record, $this->userId($request)),
                'resume' => $operations->resumeDevice($record, $this->userId($request)),
                default => null,
            };
        } catch (RrdcachedException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return back()->with('success', ucfirst($operation) . " requested for {$record->hostname}.");
    }

    private function operations(PluginManagerInterface $manager): CacheOperations
    {
        $settings = SettingsData::fromArray(
            $manager->getSettings(RrdOpsServiceProvider::PLUGIN_NAME),
            (array) config('librenms', []),
        );

        return new CacheOperations(
            new RrdcachedClient($settings->rrdcachedAddress),
            new AuditLogger(),
            new RrdPathResolver($settings->rrdDirectory),
        );
    }

    private function userId(Request $request): int
    {
        return (int) $request->user()?->getAuthIdentifier();
    }
}
