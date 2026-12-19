@extends('layouts.librenmsv1')

@section('title', 'RRD Ops')

@section('content')
    <div class="container-fluid">
        <h3>RRD Ops</h3>
        <p class="text-muted">Storage operations for distributed LibreNMS deployments.</p>

        <div class="row">
            <div class="col-md-4">
                <div class="card mb-3">
                    <div class="card-header">rrdcached</div>
                    <div class="card-body">
                        @if ($data['cache']['online'])
                            <span class="badge bg-success">online</span>
                            <span class="text-muted ms-2">{{ $data['cache']['latency_ms'] }} ms</span>
                        @else
                            <span class="badge bg-danger">offline</span>
                            <p class="text-danger mt-2 mb-0">{{ $data['cache']['error'] }}</p>
                        @endif
                    </div>
                </div>
            </div>

            <div class="col-md-8">
                <div class="card mb-3">
                    <div class="card-header">Cache statistics</div>
                    <div class="card-body">
                        @if ($data['stats'] === [])
                            <p class="text-muted mb-0">No statistics available.</p>
                        @else
                            <div class="row">
                                @foreach ($data['stats'] as $name => $value)
                                    <div class="col-sm-4 mb-2">
                                        <div class="text-muted small">{{ $name }}</div>
                                        <div class="fs-5">{{ number_format($value) }}</div>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <div class="row">
            <div class="col-md-6">
                <div class="card mb-3">
                    <div class="card-header">Storage inventory</div>
                    <div class="card-body">
                        @if ($data['inventory_error'])
                            <p class="text-danger mb-0">{{ $data['inventory_error'] }}</p>
                        @elseif ($data['inventory'] === null)
                            <p class="text-muted mb-0">Configure a local path or SSH storage driver to inspect RRD files.</p>
                        @else
                            <div class="row text-center">
                                <div class="col-4">
                                    <div class="fs-4 text-warning">{{ count($data['inventory']->missing) }}</div>
                                    <div class="text-muted small">missing</div>
                                </div>
                                <div class="col-4">
                                    <div class="fs-4 text-danger">{{ count($data['inventory']->orphans) }}</div>
                                    <div class="text-muted small">orphaned</div>
                                </div>
                                <div class="col-4">
                                    <div class="fs-4 text-info">{{ count($data['inventory']->stale) }}</div>
                                    <div class="text-muted small">stale</div>
                                </div>
                            </div>
                            <p class="text-muted small mt-3 mb-0">
                                {{ $data['inventory']->deviceCount }} devices,
                                {{ $data['inventory']->directoryCount }} directories
                            </p>
                            @if ($data['inventory']->pollerGroups !== [])
                                <div class="d-flex flex-wrap gap-2 mt-2">
                                    @foreach ($data['inventory']->pollerGroups as $group => $count)
                                        <span class="badge bg-secondary">group {{ $group }}: {{ $count }}</span>
                                    @endforeach
                                </div>
                            @endif
                        @endif
                    </div>
                </div>
            </div>

            <div class="col-md-6">
                <div class="card mb-3">
                    <div class="card-header">Storage usage</div>
                    <div class="card-body">
                        @if ($data['disk_error'])
                            <p class="text-danger mb-0">{{ $data['disk_error'] }}</p>
                        @elseif ($data['disk'] === null)
                            <p class="text-muted mb-0">No storage path configured.</p>
                        @else
                            @php($percent = $data['disk']['total'] > 0 ? round($data['disk']['used'] / $data['disk']['total'] * 100) : 0)
                            <div class="progress" style="height: 22px;">
                                <div class="progress-bar" style="width: {{ $percent }}%">{{ $percent }}%</div>
                            </div>
                            <p class="text-muted small mt-2 mb-0">
                                {{ number_format($data['disk']['used'] / 1073741824, 1) }} GiB used of
                                {{ number_format($data['disk']['total'] / 1073741824, 1) }} GiB
                            </p>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <div class="card mb-3">
            <div class="card-header">Write queue</div>
            <div class="card-body">
                @if ($data['queue'] === [])
                    <p class="text-muted mb-0">The queue is empty.</p>
                @else
                    <table class="table table-sm table-striped mb-0">
                        <thead>
                            <tr>
                                <th>Values</th>
                                <th>File</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach (array_slice($data['queue'], 0, 50) as $entry)
                                <tr>
                                    <td>{{ $entry['values'] }}</td>
                                    <td><code>{{ $entry['file'] }}</code></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </div>
        </div>
    </div>
@endsection
