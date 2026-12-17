<?php

namespace ElectronicsBom\Contracts;

/**
 * 搜索驱动：只负责“从关键词拿到候选物料 + 驱动的相关性分值”，
 * 精确度加权、生命周期、最近访问等业务权重由 SearchService 叠加。
 */
interface SearchDriver
{
    public function name(): string;

    /** 驱动在当前数据库是否可用（例如 SQLite 需编译 FTS5）。 */
    public function available(): bool;

    /**
     * @return array<int,float> material_id => 驱动分值（越大越相关）
     */
    public function candidateScores(string $keyword, int $limit = 200): array;

    /** 重建索引；返回索引条数。 */
    public function rebuild(): int;

    /** 增量同步单个物料（null = 全量重建）。 */
    public function sync(?int $materialId = null): void;
}