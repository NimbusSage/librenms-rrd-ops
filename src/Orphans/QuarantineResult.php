<?php

namespace NimbusSage\LibrenmsRrdOps\Orphans;

final readonly class QuarantineResult
{
    /**
     * @param  list<string>  $moved
     * @param  array<string, string>  $failed  source path => error
     */
    public function __construct(
        public array $moved,
        public array $failed,
        public string $quarantineRoot,
    ) {
    }
}
