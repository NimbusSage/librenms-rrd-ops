<?php

namespace NimbusSage\LibrenmsRrdOps\Rename;

use Illuminate\Support\Facades\Artisan;

final class ArtisanDiscoveryRunner implements DiscoveryRunner
{
    public function run(string $hostname, int $timeoutSeconds): string
    {
        // In-process Artisan has no timeout control. Discovery runs after the
        // rename is committed, so a slow run delays the response but cannot
        // corrupt data. Queue-based discovery is a later improvement.
        Artisan::call('device:discover', ['device spec' => $hostname]);

        return trim(Artisan::output());
    }
}
