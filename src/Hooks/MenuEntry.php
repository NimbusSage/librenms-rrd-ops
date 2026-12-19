<?php

namespace NimbusSage\LibrenmsRrdOps\Hooks;

use Illuminate\Foundation\Auth\User;
use LibreNMS\Interfaces\Plugins\Hooks\MenuEntryHook;

final class MenuEntry implements MenuEntryHook
{
    public function authorize(User $user): bool
    {
        return $user->can('admin');
    }

    /**
     * @return array{0: string, 1: array<string, mixed>}
     */
    public function handle(string $pluginName): array
    {
        return ["$pluginName::menu", ['route' => 'rrd-ops.dashboard']];
    }
}
