<?php

namespace ElectronicsBom\Services;

use ElectronicsBom\Models\BomItem;
use ElectronicsBom\Models\BomProject;
use Illuminate\Support\Collection;
use InvalidArgumentException;

/**
 * 多级 BOM 结构（D05）：路径、循环检测、展开树。
 */
class BomHierarchyService
{
    public function pathFor(BomItem $item): string
    {
        $segments = [];
        $cursor = $item;
        $guard = 0;

        while ($cursor !== null && $guard < 1000) {
            // 优先用料号表达层级路径（导出/反查里可读），无料号时退回条目 ID
            $segments[] = (string) ($cursor->material?->part_number ?? $cursor->getKey());
            $cursor = $cursor->parent;
            $guard++;
        }

        return implode('/', array_reverse($segments));
    }

    public function wouldCycle(int $itemId, ?int $parentId): bool
    {
        if ($parentId === null || $parentId === $itemId) {
            return $parentId === $itemId;
        }

        $cursor = BomItem::find($parentId);
        $guard = 0;

        while ($cursor !== null && $guard < 1000) {
            if ((int) $cursor->getKey() === $itemId) {
                return true;
            }
            $cursor = $cursor->parent;
            $guard++;
        }

        return false;
    }

    public function assertNoCycle(int $itemId, ?int $parentId): void
    {
        if ($itemId > 0 && $this->wouldCycle($itemId, $parentId)) {
            throw new InvalidArgumentException('BOM 层级不能形成循环引用。');
        }
    }

    public function tree(BomProject $project): Collection
    {
        $items = $project->items()->orderBy('sort_order')->get();

        foreach ($items as $item) {
            $item->path = $this->pathFor($item);
        }

        return $items->groupBy('parent_id');
    }
}
