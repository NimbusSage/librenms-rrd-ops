# Changelog

## 1.0.1 (2026-12-24)

Version 1.0.0 did not work: once the plugin was enabled, every LibreNMS page returned an error. This release fixes that.

**Pages**: LibreNMS pages load with the plugin enabled. The dashboard works in the rrdcached-only mode. The rename page shows an error when it cannot reach the storage host, where it crashed before. The pages use the look of LibreNMS, and tabs lead to the rename and maintenance pages, which nothing linked to before.

**rrdcached**: flush, suspend and resume reach the files of a device. IPv6 devices are found under the bracketed directory names that LibreNMS uses.

**Storage**: renaming and orphan cleanup work over SSH. The inventory reads all directories over one SSH connection, where it opened one per device before. A command that takes too long is reported as an error.

**Settings**: the rrdcached address and the RRD directory default to the LibreNMS settings, as documented. The local path override only applies to the local driver.

Tested on LibreNMS 26.12.2 in all three storage modes: rrdcached, local and SSH.

## 1.0.0 (2026-12-19)

First release.

**rrdcached operations:** health checks, daemon statistics, queue inspection, flush (single device or everything), suspend and resume.

**RRD file management:** inventory of devices and directories, safe device rename with automatic rollback if the database update fails, orphan quarantine, and an audit trail for every destructive action.

**Storage:** local filesystem, SSH to a remote host, or an rrdcached-only mode when you don't need file operations.
