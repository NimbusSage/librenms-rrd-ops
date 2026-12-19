@extends('layouts.librenmsv1')

@section('title', 'RRD Ops: Maintenance')

@section('content')
    <div class="container-fluid">
        <h3>Maintenance</h3>

        @if (session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif
        @if (session('error'))
            <div class="alert alert-danger">{{ session('error') }}</div>
        @endif

        @if ($storageError)
            <div class="alert alert-warning">
                {{ $storageError }} Configure a local path or SSH storage driver in the plugin settings.
            </div>
        @else
            <div class="card mb-4">
                <div class="card-header">Orphaned RRD directories (older than {{ $settings->staleAfterDays }} days)</div>
                <div class="card-body">
                    <p class="text-muted">
                        {{ count($preview->directories) }} directories,
                        {{ number_format($preview->totalBytes / 1048576, 1) }} MiB reclaimable.
                        They are moved to <code>quarantine/</code>, never deleted.
                    </p>

                    @if ($preview->directories !== [])
                        <div style="max-height: 240px; overflow: auto;">
                            <table class="table table-sm table-striped mb-0">
                                <tbody>
                                    @foreach ($preview->directories as $directory)
                                        <tr><td><code>{{ $directory }}</code></td></tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <p class="text-success mb-0">Nothing to clean up.</p>
                    @endif

                    <form method="post" action="{{ route('rrd-ops.maintenance.purge') }}" class="row g-2 mt-3">
                        @csrf
                        <div class="col-md-8">
                            <input class="form-control" name="confirm" placeholder="Type PURGE to confirm">
                        </div>
                        <div class="col-md-4">
                            <button class="btn btn-danger w-100" @disabled(! $settings->destructiveActionsEnabled)>
                                Move to quarantine
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        @endif

        <div class="card mb-4">
            <div class="card-header">Cache operations</div>
            <div class="card-body">
                <form method="post" action="{{ route('rrd-ops.cache.flush-all') }}">
                    @csrf
                    <button class="btn btn-warning" type="submit">Flush all pending updates</button>
                    <span class="text-muted ms-2">Forces rrdcached to write every cached update to disk.</span>
                </form>
            </div>
        </div>

        <div class="card mb-4">
            <div class="card-header">Audit trail</div>
            <div class="card-body">
                @if ($audit === [])
                    <p class="text-muted mb-0">No operations recorded yet.</p>
                @else
                    <table class="table table-sm table-striped mb-0">
                        <thead>
                            <tr>
                                <th>Time</th>
                                <th>Action</th>
                                <th>Result</th>
                                <th>Device</th>
                                <th>Source</th>
                                <th>Detail</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($audit as $entry)
                                <tr>
                                    <td>{{ $entry->created_at }}</td>
                                    <td>{{ $entry->action }}</td>
                                    <td>
                                        <span class="badge {{ match ($entry->result) { 'success' => 'bg-success', 'started' => 'bg-warning text-dark', default => 'bg-danger' } }}">
                                            {{ $entry->result }}
                                        </span>
                                    </td>
                                    <td>{{ $entry->device_id }}</td>
                                    <td><code>{{ $entry->source_path }}</code></td>
                                    <td class="small">{{ $entry->detail }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </div>
        </div>
    </div>
@endsection
