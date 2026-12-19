<?php

use NimbusSage\LibrenmsRrdOps\Hooks\Settings;

it('points settings at the settings view', function () {
    $hook = new Settings();

    $out = $hook->handle('rrd-ops', ['rrdcached_address' => 'tcp://127.0.0.1:42217']);

    expect($out['content_view'])->toBe('rrd-ops::settings');
    expect($out['settings'])->toHaveKey('rrdcached_address');
});
