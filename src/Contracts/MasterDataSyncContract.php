<?php

namespace ElectronicsBom\Contracts;

/**
 * 入站主数据同步契约（F05）：宿主实现并提供外部 ID。
 */
interface MasterDataSyncContract
{
    /**
     * @return array{type: string, external_id: string, payload: array}
     */
    public function next(): ?array;

    public function acknowledge(string $type, string $externalId): void;
}
