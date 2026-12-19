<?php

namespace NimbusSage\LibrenmsRrdOps\Audit;

interface AuditSink
{
    public function record(
        ?int $userId,
        string $action,
        string $result,
        ?int $deviceId = null,
        ?string $sourcePath = null,
        ?string $targetPath = null,
        ?string $detail = null,
    ): void;
}
