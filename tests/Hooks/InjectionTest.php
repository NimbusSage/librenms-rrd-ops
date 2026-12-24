<?php

use Illuminate\Container\Container;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Foundation\Auth\User;
use NimbusSage\LibrenmsRrdOps\Hooks\MenuEntry;
use NimbusSage\LibrenmsRrdOps\Hooks\Settings;

/**
 * Call authorize() the way LibreNMS does: its own arguments by name, everything else by type
 * from the container, which only knows the signed-in user as Authenticatable.
 */
function authorizeHook(object $hook, bool $admin): bool
{
    $container = new Container();
    $container->instance(Authenticatable::class, new class ($admin) extends User {
        public function __construct(private readonly bool $admin = false)
        {
            parent::__construct();
        }

        public function can($abilities, $arguments = []): bool
        {
            return $this->admin && $abilities === 'admin';
        }
    });

    return $container->call([$hook, 'authorize'], ['pluginName' => 'rrd-ops', 'settings' => []]);
}

it('asks the signed-in user before showing a hook', function (object $hook) {
    expect(authorizeHook($hook, admin: true))->toBeTrue()
        ->and(authorizeHook($hook, admin: false))->toBeFalse();
})->with([
    'menu entry' => [new MenuEntry()],
    'settings page' => [new Settings()],
]);
