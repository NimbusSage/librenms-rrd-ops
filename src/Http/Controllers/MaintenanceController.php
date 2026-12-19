<?php

namespace NimbusSage\LibrenmsRrdOps\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use LibreNMS\Interfaces\Plugins\PluginManagerInterface;
use NimbusSage\LibrenmsRrdOps\Audit\AuditLogger;
use NimbusSage\LibrenmsRrdOps\Inventory\DeviceRrdInventory;
use NimbusSage\LibrenmsRrdOps\Inventory\EloquentDeviceRepository;
use NimbusSage\LibrenmsRrdOps\Inventory\RrdPathResolver;
use NimbusSage\LibrenmsRrdOps\Orphans\OrphanManager;
use NimbusSage\LibrenmsRrdOps\Orphans\PurgeConfirmation;
use NimbusSage\LibrenmsRrdOps\RrdOpsServiceProvider;
use NimbusSage\LibrenmsRrdOps\Settings\SettingsData;
use NimbusSage\LibrenmsRrdOps\Storage\StorageException;
use NimbusSage\LibrenmsRrdOps\Storage\StorageManager;

final class MaintenanceController
{
    public function index(PluginManagerInterface $manager): View
    {
        $settings = $this->settings($manager);
        $preview = null;
        $storageError = null;

        try {
            $preview = $this->orphanManager($settings)->preview($settings->staleAfterDays);
        } catch (StorageException|\InvalidArgumentException $exception) {
            $storageError = $exception->getMessage();
        }

        try {
            $audit = (new AuditLogger())->recent(100);
        } catch (\Throwable) {
            $audit = [];
        }

        return view('rrd-ops::maintenance', [
            'title' => 'RRD Ops: Maintenance',
            'preview' => $preview,
            'storageError' => $storageError,
            'settings' => $settings,
            'audit' => $audit,
        ]);
    }

    public function purge(Request $request, PluginManagerInterface $manager): RedirectResponse
    {
        $request->validate(['confirm' => ['required', 'string']]);
        $settings = $this->settings($manager);

        if (! $settings->destructiveActionsEnabled) {
            return back()->with('error', 'Destructive actions are disabled in the plugin settings.');
        }

        if (! PurgeConfirmation::isConfirmed($request->string('confirm')->toString())) {
            return back()->with('error', 'Type PURGE to confirm.');
        }

        $lock = Cache::lock('rrd-ops:destructive', 600);

        if (! $lock->get()) {
            return back()->with('error', 'Another destructive operation is already running.');
        }

        try {
            $orphans = $this->orphanManager($settings);
            $result = $orphans->quarantine($orphans->preview($settings->staleAfterDays), (int) $request->user()?->getAuthIdentifier());
        } catch (StorageException|\InvalidArgumentException $exception) {
            return back()->with('error', $exception->getMessage());
        } finally {
            $lock->release();
        }

        return back()
            ->with('success', sprintf('%d directories quarantined under %s.', count($result->moved), $result->quarantineRoot))
            ->with('error', $result->failed === [] ? null : sprintf('%d could not be moved.', count($result->failed)));
    }

    private function orphanManager(SettingsData $settings): OrphanManager
    {
        $storage = (new StorageManager())->for($settings);

        return new OrphanManager(
            $storage,
            new DeviceRrdInventory(new EloquentDeviceRepository(), $storage, new RrdPathResolver($storage->root())),
            new AuditLogger(),
        );
    }

    private function settings(PluginManagerInterface $manager): SettingsData
    {
        return SettingsData::fromArray(
            $manager->getSettings(RrdOpsServiceProvider::PLUGIN_NAME),
            (array) config('librenms', []),
        );
    }
}
