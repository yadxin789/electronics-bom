<?php

namespace ElectronicsBom\Services;

use ElectronicsBom\Models\BomItem;
use ElectronicsBom\Models\Material;

/**
 * 反查（D12）：物料 → 工程 / 父项 / 位号路径。
 */
class WhereUsedService
{
    public function __construct(
        protected BomHierarchyService $hierarchy,
    ) {
    }

    /**
     * @return array<int, array{project: string|null, item_id: int, path: string, designators: array|null}>
     */
    public function forMaterial(Material $material): array
    {
        return BomItem::query()
            ->where('material_id', $material->id)
            ->with('project')
            ->get()
            ->map(fn (BomItem $item): array => [
                'project' => $item->project?->name,
                'item_id' => (int) $item->id,
                'path' => $this->hierarchy->pathFor($item),
                'designators' => $item->designators,
            ])
            ->all();
    }
}
