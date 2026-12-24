@extends('layouts.librenmsv1')

@section('title', 'RRD Ops: Rename device')

@section('content')
    <div class="container-fluid">
        @include('rrd-ops::nav')

        <p class="text-muted">
            Moves the device's RRD directory on the storage host, updates the device hostname and refreshes discovery.
        </p>

        @if (session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif
        @if (session('error'))
            <div class="alert alert-danger">{{ session('error') }}</div>
        @endif
        @if (session('warning'))
            <div class="alert alert-warning">{{ session('warning') }}</div>
        @endif
        @if (session('discovery'))
            <pre style="max-height: 320px; overflow: auto;">{{ session('discovery') }}</pre>
        @endif

        @if ($storageError)
            <div class="alert alert-warning">
                {{ $storageError }} Configure a local path or SSH storage driver in the
                <a href="{{ route('plugin.settings', ['plugin' => 'rrd-ops']) }}">plugin settings</a>.
            </div>
        @endif

        <div class="panel panel-default">
            <div class="panel-heading">Search device</div>
            <div class="panel-body">
                <form method="get" action="{{ route('rrd-ops.device') }}" class="row">
                    <div class="col-md-9">
                        <input class="form-control" name="search" value="{{ $search }}"
                               placeholder="IP, hostname or sysName" required>
                    </div>
                    <div class="col-md-3">
                        <button class="btn btn-primary btn-block" type="submit">Search</button>
                    </div>
                </form>

                @if ($search !== '')
                    @if ($devices === [])
                        <div class="alert alert-warning" style="margin: 15px 0 0;">No devices found for &ldquo;{{ $search }}&rdquo;.</div>
                    @else
                        <table class="table table-condensed table-striped" style="margin: 15px 0 0;">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Hostname</th>
                                    <th>sysName</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($devices as $device)
                                    <tr class="{{ $deviceId === $device->id ? 'active' : '' }}">
                                        <td><code>{{ $device->id }}</code></td>
                                        <td><strong>{{ $device->hostname }}</strong></td>
                                        <td>{{ $device->sysName }}</td>
                                        <td class="text-right">
                                            <a class="btn btn-xs btn-default"
                                               href="{{ route('rrd-ops.device', ['search' => $search, 'device_id' => $device->id]) }}">
                                                Select
                                            </a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @endif
                @endif
            </div>
        </div>

        @if ($deviceId > 0)
            <div class="panel panel-default">
                <div class="panel-heading">Rename device #{{ $deviceId }}</div>
                <div class="panel-body">
                    <form method="get" action="{{ route('rrd-ops.device') }}" class="row" style="margin-bottom: 15px;">
                        <input type="hidden" name="search" value="{{ $search }}">
                        <input type="hidden" name="device_id" value="{{ $deviceId }}">
                        <div class="col-md-8">
                            <input class="form-control" name="new_hostname" value="{{ $newHostname }}"
                                   placeholder="New IP address" required>
                        </div>
                        <div class="col-md-4">
                            <button class="btn btn-default btn-block" type="submit">Run preflight</button>
                        </div>
                    </form>

                    @if ($preflight)
                        <ul class="list-group">
                            @foreach ($preflight['checks'] as $name => $passed)
                                <li class="list-group-item">
                                    <span class="label {{ $passed ? 'label-success' : 'label-danger' }} pull-right">{{ $passed ? 'ok' : 'failed' }}</span>
                                    {{ str_replace('_', ' ', $name) }}
                                </li>
                            @endforeach
                        </ul>

                        @if ($preflight['ok'])
                            <form method="post" action="{{ route('rrd-ops.device.rename') }}">
                                @csrf
                                <input type="hidden" name="device_id" value="{{ $deviceId }}">
                                <input type="hidden" name="new_hostname" value="{{ $newHostname }}">
                                <div class="form-group">
                                    <label for="confirm">
                                        Type the current hostname to confirm
                                    </label>
                                    <input class="form-control" id="confirm" name="confirm" required>
                                    @error('confirm')
                                        <div class="text-danger">{{ $message }}</div>
                                    @enderror
                                </div>
                                <button class="btn btn-danger" type="submit"
                                        @disabled(! $settings->destructiveActionsEnabled)>
                                    Move RRD data and rename
                                </button>
                                @unless ($settings->destructiveActionsEnabled)
                                    <span class="text-muted" style="margin-left: 8px;">Destructive actions are disabled in the plugin settings.</span>
                                @endunless
                            </form>
                        @endif
                    @endif
                </div>
            </div>
        @endif
        @if ($deviceId > 0)
            <div class="panel panel-default">
                <div class="panel-heading">rrdcached operations for device #{{ $deviceId }}</div>
                <div class="panel-body">
                    @foreach (['flush' => 'Flush to disk', 'suspend' => 'Suspend writes', 'resume' => 'Resume writes'] as $operation => $label)
                        <form method="post" style="display: inline-block; margin-right: 6px;" action="{{ route('rrd-ops.cache.device', ['device' => $deviceId, 'operation' => $operation]) }}">
                            @csrf
                            <button class="btn btn-default" type="submit">{{ $label }}</button>
                        </form>
                    @endforeach
                    <span class="text-muted">
                        Suspend keeps updates in memory; resume them when rrdcached is healthy again.
                    </span>
                </div>
            </div>
        @endif
    </div>
@endsection
