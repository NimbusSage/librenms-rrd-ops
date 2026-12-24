<?php

namespace NimbusSage\LibrenmsRrdOps\Audit;

use Illuminate\Support\Facades\DB;

final class AuditLogger implements AuditSink
{
    public function record(
        ?int $userId,
        string $action,
        string $result,
        ?int $deviceId = null,
        ?string $sourcePath = null,
        ?string $targetPath = null,
        ?string $detail = null,
    ): void {
        DB::table('rrd_ops_audit')->insert([
            'user_id' => $userId,
            'device_id' => $deviceId,
            'action' => $action,
            'result' => $result,
            'source_path' => $sourcePath,
            'target_path' => $targetPath,
            'detail' => $detail === null ? null : mb_substr($detail, 0, 4000),
            'created_at' => date('Y-m-d H:i:s'),
        ]);
    }

    /**
     * @return list<object>
     */
    public function recent(int $limit = 100): array
    {
        return array_values(DB::table('rrd_ops_audit')
            ->orderByDesc('id')
            ->limit($limit)
            ->get()
            ->all());
    }
}
