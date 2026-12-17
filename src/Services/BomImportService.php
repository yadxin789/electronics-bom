<?php

namespace ElectronicsBom\Services;

use ElectronicsBom\Models\BomItem;
use ElectronicsBom\Models\BomProject;
use ElectronicsBom\Models\Material;
use Illuminate\Support\Facades\DB;

/**
 * 导入（D14）：映射可配、逐行报错不整批失败。
 */
class BomImportService
{
    /**
     * @return array{imported: int, errors: array<int, string>}
     */
    public function import(BomProject $project, array $rows, array $mapping = []): array
    {
        $imported = 0;
        $errors = [];

        $partKey = $mapping['part_number'] ?? 'part_number';
        $nameKey = $mapping['name'] ?? 'name';
        $qtyKey = $mapping['quantity'] ?? 'quantity';
        $designatorKey = $mapping['designators'] ?? 'designators';
        $packageKey = $mapping['package'] ?? 'package';
        $categoryKey = $mapping['category_key'] ?? 'category_key';

        foreach ($rows as $index => $row) {
            $line = $index + 1;
            $partNumber = trim((string) ($row[$partKey] ?? ''));

            if ($partNumber === '') {
                $errors[] = "第 {$line} 行：料号为空，已跳过。";
                continue;
            }

            try {
                DB::transaction(function () use ($project, $row, $partNumber, $nameKey, $packageKey, $categoryKey, $qtyKey, $designatorKey): void {
                    $material = Material::firstOrCreate(
                        ['part_number' => $partNumber],
                        [
                            'name' => (string) ($row[$nameKey] ?? $partNumber),
                            'package' => $row[$packageKey] ?? null,
                            'category_key' => $row[$categoryKey] ?? null,
                        ]
                    );

                    BomItem::create([
                        'project_id' => $project->id,
                        'material_id' => $material->id,
                        'quantity' => (float) ($row[$qtyKey] ?? 1),
                        'designators' => array_values(array_filter(array_map(
                            'trim',
                            explode(',', (string) ($row[$designatorKey] ?? ''))
                        ))),
                    ]);
                });

                $imported++;
            } catch (\Throwable $exception) {
                $errors[] = "第 {$line} 行：{$exception->getMessage()}";
            }
        }

        return ['imported' => $imported, 'errors' => $errors];
    }
}
