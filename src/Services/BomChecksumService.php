<?php

namespace ElectronicsBom\Services;

use ElectronicsBom\Models\BomProject;

/**
 * BOM 校验和（D06）：对影响 BOM 的字段生成确定性 hash。
 */
class BomChecksumService
{
    public function compute(BomProject $project): string
    {
        $payload = $project->items->sortBy('id')->map(fn ($item): array => [
            'assembly_id' => $item->project_id,
            'item_id' => $item->id,
            'component_id' => $item->material_id,
            'reference' => $item->designators,
            'quantity' => $item->quantity,
            'attrition' => $item->attrition,
            'setup_quantity' => $item->setup_quantity,
            'rounding_multiple' => $item->rounding_multiple,
            'piece_count' => $item->piece_count,
            'flags' => $item->flags,
            'unit' => $item->unit,
            'unit_price' => $item->unit_price,
            'supplier_id' => $item->supplier_id,
            'supplier_part_id' => $item->supplier_part_id,
            'assembly_method' => $item->assembly_method,
            'is_critical' => (bool) $item->is_critical,
            'notes' => $item->notes,
        ])->all();

        return hash('sha256', json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
    }
}
