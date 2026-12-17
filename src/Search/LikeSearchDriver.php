<?php

namespace ElectronicsBom\Search;

use ElectronicsBom\Contracts\SearchDriver;
use ElectronicsBom\Models\Material;
use ElectronicsBom\Models\MaterialBarcode;

/**
 * 兜底驱动：LIKE 查询，任何数据库都能用。
 * 2 万物料以内表现可接受，数据量再大或需要词序相关度时切 FTS。
 */
class LikeSearchDriver implements SearchDriver
{
    public function name(): string
    {
        return 'like';
    }

    public function available(): bool
    {
        return true;
    }

    public function candidateScores(string $keyword, int $limit = 200): array
    {
        $like = '%'.$keyword.'%';

        $rows = Material::query()
            ->select(['id', 'part_number', 'name', 'spec_text', 'package', 'search_text'])
            ->where(function ($query) use ($like, $keyword): void {
                $query->where('part_number', 'like', $like)
                    ->orWhere('name', 'like', $like)
                    ->orWhere('spec_text', 'like', $like)
                    ->orWhere('package', 'like', $like)
                    ->orWhere('search_text', 'like', $like)
                    ->orWhereIn('id', MaterialBarcode::query()->select('material_id')->where('value', 'like', $like));
            })
            ->limit($limit)
            ->get();

        $scores = [];

        foreach ($rows as $row) {
            $score = 200.0;

            if (str_starts_with((string) $row->part_number, $keyword)) {
                $score += 100;
            }

            if (str_contains((string) $row->search_text, $keyword)) {
                $score += 20;
            }

            $scores[(int) $row->id] = $score;
        }

        return $scores;
    }

    public function rebuild(): int
    {
        return (int) Material::query()->count();
    }

    public function sync(?int $materialId = null): void
    {
        // LIKE 驱动无需索引
    }
}