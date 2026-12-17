<?php

namespace ElectronicsBom\Services;

use ElectronicsBom\Models\BomSnapshot;

/**
 * 归档导出（D16）：复用 SnapshotService 生成 zip（清单 + ECN + 规格书/附件）。
 */
class ArchiveExportService
{
    public function __construct(
        protected SnapshotService $snapshots,
    ) {
    }

    public function build(BomSnapshot $snapshot): string
    {
        return $this->snapshots->archive($snapshot);
    }
}
