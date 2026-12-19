<?php

namespace NimbusSage\LibrenmsRrdOps\Rrdcached;

final readonly class RrdcachedResponse
{
    /**
     * @param  list<string>  $lines
     */
    public function __construct(
        public int $code,
        public string $message,
        public array $lines = [],
    ) {
    }

    public function ok(): bool
    {
        return $this->code >= 0;
    }
}
