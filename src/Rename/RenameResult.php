<?php

namespace NimbusSage\LibrenmsRrdOps\Rename;

final readonly class RenameResult
{
    public function __construct(
        public bool $ok,
        public string $message,
        public string $discovery = '',
        public ?string $warning = null,
    ) {
    }
}
