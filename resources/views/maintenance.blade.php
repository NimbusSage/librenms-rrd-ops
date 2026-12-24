@extends('layouts.librenmsv1')

@section('title', 'RRD Ops: Maintenance')

@section('content')
    <div class="container-fluid">
        @include('rrd-ops::nav')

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
            <div class="panel panel-default">
                <div class="panel-heading">Orphaned RRD directories (older than {{ $settings->staleAfterDays }} days)</div>
                <div class="panel-body">
                    <p class="text-muted">
                        {{ count($preview->directories) }} directories,
                        {{ number_format($preview->totalBytes / 1048576, 1) }} MiB reclaimable.
                        They are moved to <code>quarantine/</code>, never deleted.
                    </p>

                    @if ($preview->directories !== [])
                        <div style="max-height: 240px; overflow: auto;">
                            <table class="table table-condensed table-striped" style="margin-bottom: 0;">
                                <tbody>
                                    @foreach ($preview->directories as $directory)
                                        <tr><td><code>{{ $directory }}</code></td></tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @else
                        <span class="text-success">Nothing to clean up.</span>
                    @endif

                    <form method="post" action="{{ route('rrd-ops.maintenance.purge') }}" class="row" style="margin-top: 15px;">
                        @csrf
                        <div class="col-md-8">
                            <input class="form-control" name="confirm" placeholder="Type PURGE to confirm">
                        </div>
                        <div class="col-md-4">
                            <button class="btn btn-danger btn-block" @disabled(! $settings->destructiveActionsEnabled)>
                                Move to quarantine
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        @endif

        <div class="panel panel-default">
            <div class="panel-heading">Cache operations</div>
            <div class="panel-body">
                <form method="post" action="{{ route('rrd-ops.cache.flush-all') }}">
                    @csrf
                    <button class="btn btn-warning" type="submit">Flush all pending updates</button>
                    <span class="text-muted" style="margin-left: 8px;">Forces rrdcached to write every cached update to disk.</span>
                </form>
            </div>
        </div>

        <div class="panel panel-default">
            <div class="panel-heading">Audit trail</div>
            <div class="panel-body">
                @if ($audit === [])
                    <span class="text-muted">No operations recorded yet.</span>
                @else
                    <table class="table table-condensed table-striped" style="margin-bottom: 0;">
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
                                        <span class="label {{ match ($entry->result) { 'success' => 'label-success', 'started' => 'label-warning', default => 'label-danger' } }}">
                                            {{ $entry->result }}
                                        </span>
                                    </td>
                                    <td>{{ $entry->device_id }}</td>
                                    <td>@if ($entry->source_path)<code>{{ $entry->source_path }}</code>@endif</td>
                                    <td>{{ $entry->detail }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </div>
        </div>
    </div>
@endsection
