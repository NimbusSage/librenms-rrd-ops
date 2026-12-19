<?php

use NimbusSage\LibrenmsRrdOps\Hooks\MenuEntry;

it('renders the menu view for this plugin', function () {
    $hook = new MenuEntry();

    expect($hook->handle('rrd-ops'))->toBe(['rrd-ops::menu', ['route' => 'rrd-ops.dashboard']]);
});
