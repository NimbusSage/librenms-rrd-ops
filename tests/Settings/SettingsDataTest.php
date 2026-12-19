<?php

use NimbusSage\LibrenmsRrdOps\Settings\SettingsData;

it('falls back to the LibreNMS rrdcached setting', function () {
    $settings = SettingsData::fromArray([], ['rrdcached' => '10.0.0.5:42217']);

    expect($settings->rrdcachedAddress)->toBe('10.0.0.5:42217');
});

it('prefers the plugin setting and casts types', function () {
    $settings = SettingsData::fromArray(
        [
            'rrdcached_address' => '10.0.0.9:42217',
            'stale_after_days' => '14',
            'destructive_actions_enabled' => '1',
        ],
        ['rrdcached' => '10.0.0.5:42217'],
    );

    expect($settings->rrdcachedAddress)->toBe('10.0.0.9:42217')
        ->and($settings->staleAfterDays)->toBe(14)
        ->and($settings->destructiveActionsEnabled)->toBeTrue();
});

it('defaults to the rrdcached-only storage driver', function () {
    expect(SettingsData::fromArray([], [])->storageDriver)->toBe('rrdcached');
});

it('rejects an unknown storage driver', function () {
    expect(SettingsData::fromArray(['storage_driver' => 'ftp'], [])->storageDriver)->toBe('rrdcached');
});

it('clamps numeric settings into their allowed range', function () {
    $settings = SettingsData::fromArray(
        ['stale_after_days' => '0', 'ssh_port' => '99999', 'discovery_timeout' => '9999'],
        [],
    );

    expect($settings->staleAfterDays)->toBe(1)
        ->and($settings->sshPort)->toBe(22)
        ->and($settings->discoveryTimeout)->toBe(300);
});

it('reads the RRD directory from the LibreNMS config', function () {
    $settings = SettingsData::fromArray([], ['rrd_dir' => '/data/rrd']);

    expect($settings->rrdDirectory)->toBe('/data/rrd');
});
