<?php

namespace NimbusSage\LibrenmsRrdOps\Hooks;

use Illuminate\Contracts\Auth\Access\Authorizable;
use Illuminate\Contracts\Auth\Authenticatable;
use LibreNMS\Interfaces\Plugins\Hooks\SettingsHook;

final class Settings implements SettingsHook
{
    /**
     * LibreNMS injects arguments by type, and the container only knows the signed-in user as Authenticatable.
     */
    public function authorize(Authenticatable $user): bool
    {
        return $user instanceof Authorizable && $user->can('admin');
    }

    /**
     * @param  array<string, mixed>  $settings
     * @return array<string, mixed>
     */
    public function handle(string $pluginName, array $settings): array
    {
        return [
            'content_view' => "$pluginName::settings",
            'settings' => $settings,
        ];
    }
}
