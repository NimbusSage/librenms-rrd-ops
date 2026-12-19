<?php

namespace NimbusSage\LibrenmsRrdOps\Storage;

final readonly class CommandResult
{
    public function __construct(
        public int $exitCode,
        public string $stdout,
        public string $stderr,
    ) {
    }

    public function successful(): bool
    {
        return $this->exitCode === 0;
    }
}
