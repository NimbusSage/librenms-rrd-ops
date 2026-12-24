@extends('layouts.librenmsv1')

@section('title', 'RRD Ops')

@section('content')
    <div class="container-fluid">
        @include('rrd-ops::nav')

        <p class="text-muted">Storage operations for distributed LibreNMS deployments.</p>

        <div class="row">
            <div class="col-md-4">
                <div class="panel panel-default">
                    <div class="panel-heading">rrdcached</div>
                    <div class="panel-body">
                        @if ($data['cache']['online'])
                            <span class="label label-success">online</span>
                            <span class="text-muted">{{ $data['cache']['latency_ms'] }} ms</span>
                        @else
                            <span class="label label-danger">offline</span>
                            <div class="text-danger" style="margin-top: 8px;">{{ $data['cache']['error'] }}</div>
                        @endif
                    </div>
                </div>
            </div>

            <div class="col-md-8">
                <div class="panel panel-default">
                    <div class="panel-heading">Cache statistics</div>
                    <div class="panel-body">
                        @if ($data['stats'] === [])
                            <span class="text-muted">No statistics available.</span>
                        @else
                            <div class="row">
                                @foreach ($data['stats'] as $name => $value)
                                    <div class="col-xs-6 col-sm-4" style="margin-bottom: 8px;">
                                        <div class="text-muted">{{ $name }}</div>
                                        <div style="font-size: 18px;">{{ number_format($value) }}</div>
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
                <div class="panel panel-default">
                    <div class="panel-heading">Storage inventory</div>
                    <div class="panel-body">
                        @if ($data['inventory_error'])
                            <span class="text-danger">{{ $data['inventory_error'] }}</span>
                        @elseif ($data['inventory'] === null)
                            <span class="text-muted">Configure a local path or SSH storage driver to inspect RRD files.</span>
                        @else
                            <div class="row text-center">
                                <div class="col-xs-4">
                                    <div class="text-warning" style="font-size: 24px;">{{ count($data['inventory']->missing) }}</div>
                                    <div class="text-muted">missing</div>
                                </div>
                                <div class="col-xs-4">
                                    <div class="text-danger" style="font-size: 24px;">{{ count($data['inventory']->orphans) }}</div>
                                    <div class="text-muted">orphaned</div>
                                </div>
                                <div class="col-xs-4">
                                    <div class="text-info" style="font-size: 24px;">{{ count($data['inventory']->stale) }}</div>
                                    <div class="text-muted">stale</div>
                                </div>
                            </div>
                            <div class="text-muted" style="margin-top: 12px;">
                                {{ $data['inventory']->deviceCount }} devices,
                                {{ $data['inventory']->directoryCount }} directories
                            </div>
                            @if ($data['inventory']->pollerGroups !== [])
                                <div style="margin-top: 8px;">
                                    @foreach ($data['inventory']->pollerGroups as $group => $count)
                                        <span class="label label-default">group {{ $group }}: {{ $count }}</span>
                                    @endforeach
                                </div>
                            @endif
                        @endif
                    </div>
                </div>
            </div>

            <div class="col-md-6">
                <div class="panel panel-default">
                    <div class="panel-heading">Storage usage</div>
                    <div class="panel-body">
                        @if ($data['disk_error'])
                            <span class="text-danger">{{ $data['disk_error'] }}</span>
                        @elseif ($data['disk'] === null)
                            <span class="text-muted">No storage path configured.</span>
                        @else
                            @php($percent = $data['disk']['total'] > 0 ? round($data['disk']['used'] / $data['disk']['total'] * 100) : 0)
                            <div class="progress" style="margin-bottom: 8px;">
                                <div class="progress-bar" style="width: {{ $percent }}%; min-width: 3em;">{{ $percent }}%</div>
                            </div>
                            <div class="text-muted">
                                {{ number_format($data['disk']['used'] / 1073741824, 1) }} GiB used of
                                {{ number_format($data['disk']['total'] / 1073741824, 1) }} GiB
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <div class="panel panel-default">
            <div class="panel-heading">Write queue</div>
            <div class="panel-body">
                @if ($data['queue'] === [])
                    <span class="text-muted">The queue is empty.</span>
                @else
                    <table class="table table-condensed table-striped" style="margin-bottom: 0;">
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
