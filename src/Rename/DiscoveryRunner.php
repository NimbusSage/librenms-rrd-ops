<?php

namespace NimbusSage\LibrenmsRrdOps\Rename;

interface DiscoveryRunner
{
    public function run(string $hostname, int $timeoutSeconds): string;
}
