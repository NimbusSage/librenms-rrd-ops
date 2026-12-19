<?php

namespace NimbusSage\LibrenmsRrdOps\Inventory;

interface DeviceRepository
{
    /**
     * @return list<DeviceRecord>
     */
    public function all(): array;

    public function find(int $id): ?DeviceRecord;

    /**
     * @return list<DeviceRecord>
     */
    public function search(string $term, int $limit = 50): array;

    public function updateHostname(int $id, string $hostname): void;
}
