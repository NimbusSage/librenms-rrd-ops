<?php

namespace NimbusSage\LibrenmsRrdOps\Hooks;

use Illuminate\Contracts\Auth\Access\Authorizable;
use Illuminate\Contracts\Auth\Authenticatable;
use LibreNMS\Interfaces\Plugins\Hooks\MenuEntryHook;

final class MenuEntry implements MenuEntryHook
{
    /**
     * LibreNMS injects arguments by type, and the container only knows the signed-in user as Authenticatable.
     */
    public function authorize(Authenticatable $user): bool
    {
        return $user instanceof Authorizable && $user->can('admin');
    }

    /**
     * @return array{0: string, 1: array<string, mixed>}
     */
    public function handle(string $pluginName): array
    {
        return ["$pluginName::menu", ['route' => 'rrd-ops.dashboard']];
    }
}
