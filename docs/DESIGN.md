# Design: LibreNMS RRD Ops

## Intent

Make RRD storage in a distributed LibreNMS deployment visible and safely operable, without
network mounting or hand-run SSH commands.

## Non-goals

- Replacing LibreNMS's own device rename for normal, single-server installs.
- Deleting RRD data.
- Storing credentials.
- Supporting LibreNMS versions older than the latest monthly release family.

## Constraints

- Version 2 LibreNMS plugin: Composer package, `librenms/plugin-interfaces`, hooks only.
- Admin-only.
- The rrdcached daemon has no authentication; the plugin never opens it to the network itself.
- RRD files may not be visible on the web host, so file access is pluggable.

## Architecture

- `RrdcachedClient` speaks the daemon's line protocol: `PING`, `STATS`, `QUEUE`, `PENDING`,
  `FLUSH`, `FLUSHALL`, `FORGET`, `SUSPEND`, `RESUME`, `LIST`, `INFO`, `FIRST`, `LAST`.
- `StorageAdapter` is the only way to touch files. `LocalStorageAdapter` works on a mounted
  path; `SshStorageAdapter` runs one escaped command per call through `CommandRunner`.
  `SafePath` refuses anything outside the configured root, and the local adapter also checks
  `realpath` containment so symlinks cannot escape.
- `DeviceRrdInventory` compares the device table with the storage listing, matching names
  case-insensitively with LibreNMS's own `safeName` rule.
- `RenameDevice` flushes, moves, updates the hostname, runs discovery and rolls the move back
  if the database update fails.
- `OrphanManager` moves stale unmatched directories into `quarantine/<timestamp>/`.
- `AuditLogger` writes every destructive action to `rrd_ops_audit`.

## Decisions

- Routes never occupy `plugin/rrd-ops` itself; core owns `plugin/{plugin}`.
- Discovery runs in-process through Artisan, so its timeout is advisory.
- Orphans are quarantined, not deleted.
- The SSH key is referenced by path; the web user must be able to read it.
