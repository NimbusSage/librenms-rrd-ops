<?php

use Illuminate\Database\Capsule\Manager;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Facade;
use NimbusSage\LibrenmsRrdOps\Inventory\EloquentDeviceRepository;

// The column names below are LibreNMS's own. A wrong name only shows up against a real table.
beforeEach(function () {
    $capsule = new Manager();
    $capsule->addConnection(['driver' => 'sqlite', 'database' => ':memory:']);
    $capsule->getContainer()->instance('db', $capsule->getDatabaseManager());
    Facade::clearResolvedInstances();
    Facade::setFacadeApplication($capsule->getContainer());

    $capsule->getConnection()->getSchemaBuilder()->create('devices', function (Blueprint $table): void {
        $table->id('device_id');
        $table->string('hostname');
        $table->string('sysName')->nullable();
        $table->boolean('status');
        $table->boolean('ignore')->default(false);
        $table->boolean('disabled')->default(false);
        $table->integer('poller_group')->default(0);
    });
    $capsule->getConnection()->table('devices')->insert([
        ['hostname' => '10.0.0.1', 'sysName' => 'core', 'status' => 1, 'ignore' => 0, 'disabled' => 0, 'poller_group' => 2],
        ['hostname' => '10.0.0.2', 'sysName' => null, 'status' => 1, 'ignore' => 1, 'disabled' => 1, 'poller_group' => 0],
    ]);
});

afterEach(fn () => Facade::setFacadeApplication(null));

it('reads devices from the LibreNMS table', function () {
    $repository = new EloquentDeviceRepository();
    [$core, $edge] = $repository->all();

    expect([$core->up, $core->ignored, $core->pollerGroup])->toBe([true, false, 2])
        ->and([$edge->up, $edge->ignored, $edge->sysName])->toBe([false, true, null])
        ->and($repository->find(1)?->sysName)->toBe('core')
        ->and($repository->search('cor'))->toHaveCount(1);
});

it('updates a hostname and reports a missing device', function () {
    $repository = new EloquentDeviceRepository();
    $repository->updateHostname(1, '10.0.0.9');

    expect($repository->find(1)?->hostname)->toBe('10.0.0.9');

    $repository->updateHostname(99, '10.0.0.8');
})->throws(RuntimeException::class);
