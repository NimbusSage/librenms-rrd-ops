<?php

namespace NimbusSage\LibrenmsRrdOps\Http\Controllers;

use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use LibreNMS\Interfaces\Plugins\PluginManagerInterface;
use NimbusSage\LibrenmsRrdOps\Audit\AuditLogger;
use NimbusSage\LibrenmsRrdOps\Http\Requests\RenameDeviceRequest;
use NimbusSage\LibrenmsRrdOps\Inventory\EloquentDeviceRepository;
use NimbusSage\LibrenmsRrdOps\Inventory\RrdPathResolver;
use NimbusSage\LibrenmsRrdOps\Rename\ArtisanDiscoveryRunner;
use NimbusSage\LibrenmsRrdOps\Rename\RenameDevice;
use NimbusSage\LibrenmsRrdOps\RrdOpsServiceProvider;
use NimbusSage\LibrenmsRrdOps\Rrdcached\RrdcachedClient;
use NimbusSage\LibrenmsRrdOps\Settings\SettingsData;
use NimbusSage\LibrenmsRrdOps\Storage\StorageException;
use NimbusSage\LibrenmsRrdOps\Storage\StorageManager;

final class DeviceController
{
    public function index(Request $request, PluginManagerInterface $manager): View
    {
        $settings = $this->settings($manager);
        $repository = new EloquentDeviceRepository();

        $search = trim((string) $request->query('search', ''));
        $deviceId = (int) $request->query('device_id', '0');
        $newHostname = trim((string) $request->query('new_hostname', ''));

        $preflight = null;
        $storageError = null;
        $rename = null;

        try {
            $rename = $this->renameService($settings, $repository);
        } catch (StorageException|\InvalidArgumentException $exception) {
            $storageError = $exception->getMessage();
        }

        if ($rename !== null && $deviceId > 0 && $newHostname !== '') {
            $preflight = $rename->preflight($deviceId, $newHostname);
        }

        return view('rrd-ops::device', [
            'title' => 'RRD Ops: Rename device',
            'search' => $search,
            'devices' => $search === '' ? [] : $repository->search($search),
            'deviceId' => $deviceId,
            'newHostname' => $newHostname,
            'preflight' => $preflight,
            'storageError' => $storageError,
            'settings' => $settings,
        ]);
    }

    public function rename(RenameDeviceRequest $request, PluginManagerInterface $manager): RedirectResponse
    {
        $settings = $this->settings($manager);
        $deviceId = $request->integer('device_id');
        $newHostname = $request->string('new_hostname')->toString();

        if (! $settings->destructiveActionsEnabled) {
            return $this->back($deviceId, $newHostname)->with('error', 'Destructive actions are disabled in the plugin settings.');
        }

        $lock = Cache::lock('rrd-ops:destructive', 600);

        if (! $lock->get()) {
            return $this->back($deviceId, $newHostname)->with('error', 'Another rename is already running for this device.');
        }

        try {
            $result = $this->renameService($settings, new EloquentDeviceRepository())
                ->rename($deviceId, $newHostname, (int) $request->user()?->getAuthIdentifier());
        } catch (StorageException|\InvalidArgumentException $exception) {
            return $this->back($deviceId, $newHostname)->with('error', $exception->getMessage());
        } finally {
            $lock->release();
        }

        $redirect = $this->back($deviceId, $newHostname)
            ->with($result->ok ? 'success' : 'error', $result->message)
            ->with('discovery', $result->discovery);

        return $result->warning === null ? $redirect : $redirect->with('warning', $result->warning);
    }

    private function renameService(SettingsData $settings, EloquentDeviceRepository $repository): RenameDevice
    {
        $storage = (new StorageManager())->for($settings);

        return new RenameDevice(
            new RrdcachedClient($settings->rrdcachedAddress),
            $storage,
            $repository,
            new ArtisanDiscoveryRunner(),
            new AuditLogger(),
            new RrdPathResolver($storage->root()),
            $settings->discoveryTimeout,
        );
    }

    private function back(int $deviceId, string $newHostname): RedirectResponse
    {
        return redirect()->route('rrd-ops.device', [
            'device_id' => $deviceId,
            'new_hostname' => $newHostname,
            'search' => $newHostname,
        ]);
    }

    private function settings(PluginManagerInterface $manager): SettingsData
    {
        return SettingsData::fromArray(
            $manager->getSettings(RrdOpsServiceProvider::PLUGIN_NAME),
            (array) config('librenms', []),
        );
    }
}
