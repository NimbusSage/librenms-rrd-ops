<ul class="nav nav-tabs" style="margin: 15px 0;">
    @foreach (['rrd-ops.dashboard' => 'RRD Ops', 'rrd-ops.device' => 'Rename a device', 'rrd-ops.maintenance' => 'Maintenance'] as $route => $label)
        <li role="presentation" class="{{ request()->routeIs($route) ? 'active' : '' }}">
            <a href="{{ route($route) }}">{{ $label }}</a>
        </li>
    @endforeach
</ul>
