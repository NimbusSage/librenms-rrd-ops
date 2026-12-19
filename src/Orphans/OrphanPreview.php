<?php

namespace NimbusSage\LibrenmsRrdOps\Orphans;

final readonly class OrphanPreview
{
    /**
     * @param  list<string>  $directories
     */
    public function __construct(
        public array $directories,
        public int $totalBytes,
        public int $olderThanDays,
    ) {
    }
}
