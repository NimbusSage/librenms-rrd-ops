<?php

namespace NimbusSage\LibrenmsRrdOps\Storage;

final readonly class SshTarget
{
    public function __construct(
        public string $host,
        public int $port,
        public string $user,
        public string $keyPath,
    ) {
    }
}
