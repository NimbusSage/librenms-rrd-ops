# Developer notes

Environment facts gathered against LibreNMS master on 2026-12-19. Re-check on the
target release before changing anything here.

## Plugin surface

- Hook interfaces (`vendor/librenms/plugin-interfaces/src/Hooks/`): `DeviceOverviewHook`, `MenuEntryHook`, `PortTabHook`, `SettingsHook`, `SinglePageHook`. They are marker interfaces: `authorize()` and `handle()` are resolved by name through Laravel's container.
- `PluginManager::publishHook(string $pluginName, string $hookType, string $implementationClass): bool` registers a hook. `PluginManager::pluginEnabled(string $pluginName): bool` gates boot.
- Every hook call gets `pluginName` and `settings` injected. `authorize()` runs first; a false result hides the hook.
- Settings are a JSON array on `plugins.settings`. `PluginManager::getSettings()` and `setSettings()` read/write it. The settings form posts `settings[key]` to the `plugin.update` route.

## Administration

- `Gate::define('admin', fn (User $user) => $user->hasRole('admin'))` in `app/Providers/AppServiceProvider.php:353`. The `can:admin` route middleware therefore works.
- Plugin administration pages use `can:plugin.admin`.

## RRD paths and renaming

- `LibreNMS\RRD\RrdPath::make($hostname)->fullPath()` returns `LibrenmsConfig::get('rrd_dir') . DIRECTORY_SEPARATOR . Rrd::safeName($hostname)`. The class lives in `LibreNMS/RRD/RrdPath.php`.
- `App\Observers\DeviceObserver::updating()` renames the local RRD directory when `hostname` changes. It throws `HostRenameException` when the target exists or the local `rename()` fails. When the old directory does not exist, it silently proceeds. That is the remote-RRD case this plugin exists for.
- `lnms device:rename <device> <new hostname>` only assigns the hostname and saves, so the observer does the work.
- `lnms device:discover <device>` refreshes discovery data.
- `LibreNMS\Data\Store\Rrd::renameFile()` logs a warning for a remote rrdcached server: "Unable to rename ... on remote rrdcached server, rename manually to keep history".

## Device relationships

- `App\Models\Device::parents()` is `belongsToMany(self::class, 'device_relationships', 'child_device_id', 'parent_device_id')`.
- `App\Models\Device::children()` is the reverse.
- `App\Models\DeviceRelationship` maps the `device_relationships` table.

## rrdcached

- LibreNMS stores the daemon address under the `rrdcached` config key.
- The daemon protocol exposes `PING`, `STATS`, `QUEUE`, `PENDING`, `FLUSH`, `FLUSHALL`, `FORGET`, `SUSPEND`, `RESUME`, `LIST [RECURSIVE]`, `INFO`, `FIRST`, `LAST` and `FETCH`.
- It has no rename, delete, file size or mtime command. Those need filesystem access, which is why the plugin has a storage adapter.

## Decisions

- Admin checks use the `admin` gate.
- Routes never occupy `plugin/rrd-ops` itself (core owns the `plugin/{plugin}` wildcard). The plugin uses `plugin/rrd-ops/dashboard`, `/device` and `/maintenance`.
- All settings come from Plugin Admin; nothing is hardcoded.
