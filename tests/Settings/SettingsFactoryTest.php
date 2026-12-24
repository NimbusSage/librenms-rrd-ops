<?php

use Illuminate\Container\Container;
use NimbusSage\LibrenmsRrdOps\Settings\SettingsFactory;
use NimbusSage\LibrenmsRrdOps\Tests\Support\FakePluginManager;

beforeEach(function () {
    $container = new Container();
    $container->instance('librenms-config', new class () {
        public function get(string $key): ?string
        {
            return ['rrdcached' => 'unix:/run/rrdcached.sock', 'rrd_dir' => '/opt/librenms/rrd'][$key] ?? null;
        }
    });
    Container::setInstance($container);
});

afterEach(fn () => Container::setInstance(null));

it('falls back to the LibreNMS settings when the plugin has none', function () {
    $settings = SettingsFactory::make(new FakePluginManager(['rrdcached_address' => null, 'rrd_directory' => null]));

    expect($settings->rrdcachedAddress)->toBe('unix:/run/rrdcached.sock')
        ->and($settings->rrdDirectory)->toBe('/opt/librenms/rrd');
});

it('prefers the plugin settings', function () {
    $settings = SettingsFactory::make(new FakePluginManager(['rrdcached_address' => '10.0.0.5:42217', 'rrd_directory' => '/mnt/rrds']));

    expect($settings->rrdcachedAddress)->toBe('10.0.0.5:42217')
        ->and($settings->rrdDirectory)->toBe('/mnt/rrds');
});
