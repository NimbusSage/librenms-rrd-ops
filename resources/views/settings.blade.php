@extends('layouts.librenmsv1')

@section('title', 'RRD Ops Settings')

@section('content')
    <div class="container-fluid">
        <h3>{{ $plugin_name }} settings</h3>

        <form method="post" action="{{ route('plugin.update', ['plugin' => $plugin_name]) }}" class="form-horizontal">
            @csrf
            @php($current = $settings ?? [])

            <div class="mb-3">
                <label class="form-label" for="rrdcached_address">rrdcached address</label>
                <input class="form-control" id="rrdcached_address" name="settings[rrdcached_address]"
                       value="{{ old('settings.rrdcached_address', $current['rrdcached_address'] ?? '') }}"
                       placeholder="unix:/run/rrdcached.sock or 10.0.0.5:42217">
                <div class="form-text">Defaults to the LibreNMS <code>rrdcached</code> setting. Leave blank to use it.</div>
            </div>

            <div class="mb-3">
                <label class="form-label" for="storage_driver">Storage driver</label>
                <select class="form-select" id="storage_driver" name="settings[storage_driver]">
                    @foreach (['rrdcached' => 'rrdcached only (no file access)', 'local' => 'Local path', 'ssh' => 'SSH'] as $value => $label)
                        <option value="{{ $value }}" @selected(($current['storage_driver'] ?? 'rrdcached') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                <div class="form-text">File operations (rename, purge, disk usage) need a local path or SSH.</div>
            </div>

            <div class="mb-3">
                <label class="form-label" for="rrd_directory">RRD directory</label>
                <input class="form-control" id="rrd_directory" name="settings[rrd_directory]"
                       value="{{ old('settings.rrd_directory', $current['rrd_directory'] ?? '') }}"
                       placeholder="/opt/librenms/rrd">
                <div class="form-text">Defaults to the LibreNMS <code>rrd_dir</code> setting.</div>
            </div>

            <div class="mb-3">
                <label class="form-label" for="local_rrd_path">Local RRD path (local driver)</label>
                <input class="form-control" id="local_rrd_path" name="settings[local_rrd_path]"
                       value="{{ old('settings.local_rrd_path', $current['local_rrd_path'] ?? '') }}"
                       placeholder="/mnt/rrds">
            </div>

            <h4 class="mt-4">SSH</h4>
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label" for="ssh_host">Host</label>
                    <input class="form-control" id="ssh_host" name="settings[ssh_host]"
                           value="{{ old('settings.ssh_host', $current['ssh_host'] ?? '') }}">
                </div>
                <div class="col-md-2 mb-3">
                    <label class="form-label" for="ssh_port">Port</label>
                    <input class="form-control" id="ssh_port" name="settings[ssh_port]" type="number" min="1" max="65535"
                           value="{{ old('settings.ssh_port', $current['ssh_port'] ?? 22) }}">
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label" for="ssh_user">User</label>
                    <input class="form-control" id="ssh_user" name="settings[ssh_user]"
                           value="{{ old('settings.ssh_user', $current['ssh_user'] ?? '') }}">
                </div>
            </div>
            <div class="mb-3">
                <label class="form-label" for="ssh_key_path">Private key path</label>
                <input class="form-control" id="ssh_key_path" name="settings[ssh_key_path]"
                       value="{{ old('settings.ssh_key_path', $current['ssh_key_path'] ?? '') }}"
                       placeholder="/opt/librenms/.ssh/id_rsa">
                <div class="form-text">The file must be readable by the web server user. Never paste a key here.</div>
            </div>

            <h4 class="mt-4">Behaviour</h4>
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label" for="stale_after_days">Stale after (days)</label>
                    <input class="form-control" id="stale_after_days" name="settings[stale_after_days]" type="number" min="1" max="365"
                           value="{{ old('settings.stale_after_days', $current['stale_after_days'] ?? 7) }}">
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label" for="discovery_timeout">Discovery timeout (seconds)</label>
                    <input class="form-control" id="discovery_timeout" name="settings[discovery_timeout]" type="number" min="5" max="300"
                           value="{{ old('settings.discovery_timeout', $current['discovery_timeout'] ?? 30) }}">
                </div>
            </div>

            <div class="form-check mb-3">
                <input type="hidden" name="settings[destructive_actions_enabled]" value="0">
                <input class="form-check-input" type="checkbox" id="destructive_actions_enabled"
                       name="settings[destructive_actions_enabled]" value="1"
                       @checked(filter_var($current['destructive_actions_enabled'] ?? false, FILTER_VALIDATE_BOOLEAN))>
                <label class="form-check-label" for="destructive_actions_enabled">Enable destructive actions (rename, purge)</label>
            </div>

            <button type="submit" class="btn btn-primary">Save settings</button>
        </form>
    </div>
@endsection
