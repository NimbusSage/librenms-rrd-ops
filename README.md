# librenms-rrd-ops

I built `librenms-rrd-ops` because managing RRD storage in LibreNMS means SSH sessions, one-off scripts, and hoping you remember which device directory belongs to a hostname you renamed six months ago. This plugin puts those operations in one place, inside LibreNMS itself, behind the same admin gate as the rest of your config.

It talks to rrdcached for cache health and queue management, and optionally to the filesystem (local or over SSH) for inventory, renames, and orphan cleanup. Every page and every action is restricted to LibreNMS administrators. Nothing runs for a normal user.

## Features

The plugin covers two areas: rrdcached operations and RRD file management.

**rrdcached**

- Health check and daemon statistics
- Write queue overview
- Pending updates for a single file
- Flush one device or flush everything
- Suspend and resume writes

**Inventory and file operations**

- Devices with no RRD directory on disk
- RRD directories with no matching device in the database
- Devices that stopped updating (stale threshold is configurable)
- Rename a device: moves the RRD directory, updates the hostname in the database, and runs discovery. If the database update fails, the directory is moved back automatically.
- Orphan cleanup: orphaned directories are moved to a quarantine folder, never deleted.

File operations (rename, inventory, orphan cleanup) require the local or SSH storage driver. If you run rrdcached on its own host with no shared mount, SSH is how you reach those files. The rrdcached-only driver gives you cache operations without filesystem access.

## Requirements

- PHP 8.2 or newer
- `librenms/plugin-interfaces` 1.0 or newer
- A LibreNMS install that supports version 2 plugins

The plugin targets the latest monthly LibreNMS release and master.

## Install

`rrd-ops` is a version 2 LibreNMS plugin, installed through LibreNMS's own plugin system. Run the install command as the `librenms` user:

```bash
./lnms plugin:add nimbussage/librenms-rrd-ops
```

Then enable it in **Plugin Admin** (Settings > Plugins in the LibreNMS web UI). The plugin will not load routes, views, or migrations until it is enabled.

For more on how version 2 plugins work, see the [LibreNMS plugin documentation](https://docs.librenms.org/Extensions/Plugin-System).

## Configure

All settings live in Plugin Admin once the plugin is enabled. The full list:

| Setting | What it controls |
|---|---|
| `rrdcached_address` | Socket or TCP address of your rrdcached instance |
| `storage_driver` | `rrdcached` (cache ops only), `local`, or `ssh` |
| `rrd_directory` | Base RRD directory (defaults to your LibreNMS `rrd_dir`) |
| `local_rrd_path` | Path override for the local driver |
| `ssh_host`, `ssh_port`, `ssh_user` | SSH connection for remote RRD storage |
| `ssh_key_path` | Path to the private key on the LibreNMS host |
| `stale_after_days` | Days before a device is flagged as stale |
| `discovery_timeout` | Seconds to wait for discovery after a rename |
| `destructive_actions_enabled` | Master switch for rename and orphan cleanup |

Destructive actions are off by default. Turn them on deliberately.

## Safety

Every destructive action (rename, orphan quarantine) is written to an audit table with the acting user, the operation, and the paths involved.

Orphaned directories are quarantined, not deleted. You can review and restore them.

Renames include a rollback: if the database hostname update fails after the directory has been moved, the directory is moved back.

The plugin stores an SSH key path, never a key or a password. rrdcached itself has no authentication layer (see the [LibreNMS rrdcached docs](https://docs.librenms.org/Extensions/RRDCached) for the network implications of that). Restrict access to your rrdcached socket or port at the network level, the way you already should be.

## Development

The test suite has 71 passing tests. Run them with:

```bash
composer test
```

Contributions are welcome. Open an issue or a pull request.

## License

MIT. See the `LICENSE` file for the full text.
