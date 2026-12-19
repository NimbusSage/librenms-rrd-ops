@extends('layouts.librenmsv1')

@section('title', 'RRD Ops: Rename device')

@section('content')
    <div class="container-fluid">
        <h3>Rename a device</h3>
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
            <pre class="bg-light border p-3" style="max-height: 320px; overflow: auto;">{{ session('discovery') }}</pre>
        @endif

        @if ($storageError)
            <div class="alert alert-warning">
                {{ $storageError }} Configure a local path or SSH storage driver in the
                <a href="{{ route('plugin.settings', ['plugin' => 'rrd-ops']) }}">plugin settings</a>.
            </div>
        @endif

        <div class="card mb-4">
            <div class="card-header">Search device</div>
            <div class="card-body">
                <form method="get" action="{{ route('rrd-ops.device') }}" class="row g-2">
                    <div class="col-md-9">
                        <input class="form-control" name="search" value="{{ $search }}"
                               placeholder="IP, hostname or sysName" required>
                    </div>
                    <div class="col-md-3">
                        <button class="btn btn-primary w-100" type="submit">Search</button>
                    </div>
                </form>

                @if ($search !== '')
                    @if ($devices === [])
                        <div class="alert alert-warning mt-3 mb-0">No devices found for &ldquo;{{ $search }}&rdquo;.</div>
                    @else
                        <table class="table table-sm table-striped mt-3 mb-0">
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
                                    <tr class="{{ $deviceId === $device->id ? 'table-active' : '' }}">
                                        <td><code>{{ $device->id }}</code></td>
                                        <td><strong>{{ $device->hostname }}</strong></td>
                                        <td>{{ $device->sysName }}</td>
                                        <td class="text-end">
                                            <a class="btn btn-sm btn-outline-primary"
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
            <div class="card mb-4">
                <div class="card-header">Rename device #{{ $deviceId }}</div>
                <div class="card-body">
                    <form method="get" action="{{ route('rrd-ops.device') }}" class="row g-2 mb-3">
                        <input type="hidden" name="search" value="{{ $search }}">
                        <input type="hidden" name="device_id" value="{{ $deviceId }}">
                        <div class="col-md-8">
                            <input class="form-control" name="new_hostname" value="{{ $newHostname }}"
                                   placeholder="New IP address" required>
                        </div>
                        <div class="col-md-4">
                            <button class="btn btn-secondary w-100" type="submit">Run preflight</button>
                        </div>
                    </form>

                    @if ($preflight)
                        <ul class="list-group mb-3">
                            @foreach ($preflight['checks'] as $name => $passed)
                                <li class="list-group-item d-flex justify-content-between">
                                    <span>{{ $name }}</span>
                                    <span class="badge {{ $passed ? 'bg-success' : 'bg-danger' }}">
                                        {{ $passed ? 'ok' : 'failed' }}
                                    </span>
                                </li>
                            @endforeach
                        </ul>

                        @if ($preflight['ok'])
                            <form method="post" action="{{ route('rrd-ops.device.rename') }}">
                                @csrf
                                <input type="hidden" name="device_id" value="{{ $deviceId }}">
                                <input type="hidden" name="new_hostname" value="{{ $newHostname }}">
                                <div class="mb-3">
                                    <label class="form-label" for="confirm">
                                        Type the current hostname to confirm
                                    </label>
                                    <input class="form-control" id="confirm" name="confirm" required>
                                    @error('confirm')
                                        <div class="text-danger small">{{ $message }}</div>
                                    @enderror
                                </div>
                                <button class="btn btn-danger" type="submit"
                                        @disabled(! $settings->destructiveActionsEnabled)>
                                    Move RRD data and rename
                                </button>
                                @unless ($settings->destructiveActionsEnabled)
                                    <span class="text-muted ms-2">Destructive actions are disabled in the plugin settings.</span>
                                @endunless
                            </form>
                        @endif
                    @endif
                </div>
            </div>
        @endif
        @if ($deviceId > 0)
            <div class="card mb-4">
                <div class="card-header">rrdcached operations for device #{{ $deviceId }}</div>
                <div class="card-body d-flex flex-wrap gap-2">
                    @foreach (['flush' => 'Flush to disk', 'suspend' => 'Suspend writes', 'resume' => 'Resume writes'] as $operation => $label)
                        <form method="post" action="{{ route('rrd-ops.cache.device', ['device' => $deviceId, 'operation' => $operation]) }}">
                            @csrf
                            <button class="btn btn-outline-secondary" type="submit">{{ $label }}</button>
                        </form>
                    @endforeach
                    <span class="text-muted small align-self-center">
                        Suspend keeps updates in memory; resume them when rrdcached is healthy again.
                    </span>
                </div>
            </div>
        @endif
    </div>
@endsection
