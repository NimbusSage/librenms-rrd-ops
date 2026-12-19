# Changelog

## 1.0.0 (2026-12-19)

First release.

**rrdcached operations:** health checks, daemon statistics, queue inspection, flush (single device or everything), suspend and resume.

**RRD file management:** inventory of devices and directories, safe device rename with automatic rollback if the database update fails, orphan quarantine, and an audit trail for every destructive action.

**Storage:** local filesystem, SSH to a remote host, or an rrdcached-only mode when you don't need file operations.
