<?php

use NimbusSage\LibrenmsRrdOps\Inventory\RrdPathResolver;

it('maps a hostname to its RRD directory', function () {
    $resolver = new RrdPathResolver('/rrd');

    expect($resolver->pathFor('10.0.0.1'))->toBe('/rrd/10.0.0.1')
        ->and($resolver->pathFor('core-sw01.example.com'))->toBe('/rrd/core-sw01.example.com');
});

it('sanitizes the same characters LibreNMS does', function () {
    $resolver = new RrdPathResolver('/rrd');

    expect($resolver->pathFor('weird host/name'))->toBe('/rrd/weird_host_name')
        ->and($resolver->pathFor('[2001:db8::1]'))->toBe('/rrd/2001_db8__1');
});

it('extracts a hostname from a device directory', function () {
    $resolver = new RrdPathResolver('/rrd');

    expect($resolver->hostnameFromDirectory('/rrd/10.0.0.1'))->toBe('10.0.0.1');
});

it('ignores non-device directories', function () {
    $resolver = new RrdPathResolver('/rrd');

    expect($resolver->hostnameFromDirectory('/rrd/lost+found'))->toBeNull()
        ->and($resolver->hostnameFromDirectory('/rrd/.snapshot'))->toBeNull()
        ->and($resolver->hostnameFromDirectory('/rrd/quarantine'))->toBeNull();
});
