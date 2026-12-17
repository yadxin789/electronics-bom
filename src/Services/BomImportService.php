<?php

namespace ElectronicsBom\Services;

use ElectronicsBom\Models\BomItem;
use ElectronicsBom\Models\BomProject;
use ElectronicsBom\Models\Material;
use ElectronicsBom\Models\QuoteTier;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;

/**
 * 导入（D14）：映射可配、逐行报错不整批失败；支持 Excel/CSV 文件与 JSON 行数组。
 */
class BomImportService
{
    /**
     * 表头别名：中文模板与英文键均可识别。
     */
    public const HEADER_ALIASES = [
        'designators' => ['designators', '位号', 'reference', 'refs'],
        'part_number' => ['part_number', '料号', '型号', 'pn'],
        'name' => ['name', '名称', '物料名称', '描述', 'description'],
        'package' => ['package', '封装'],
        'quantity' => ['quantity', '数量', '用量', 'qty'],
        'category_key' => ['category_key', '品类', '分类', '类别'],
        'unit_price' => ['unit_price', '单价', '报价单价', '价格', 'price'],
    ];

    /**
     * 解析 xlsx / xls / csv 文件为首行表头 + 数据行数组。
     *
     * @return array<int, array<string, mixed>>
     */
    public function rowsFromFile(string $path): array
    {
        $sheet = IOFactory::load($path)->getActiveSheet();
        $matrix = $sheet->toArray(null, true, false, false);

        if ($matrix === [] || $matrix[0] === []) {
            return [];
        }

        $headers = array_map(
            fn ($value): string => $this->canonicalHeader((string) $value),
            array_shift($matrix)
        );

        $rows = [];

        foreach ($matrix as $line) {
            if (implode('', array_map('strval', $line)) === '') {
                continue;
            }

            $row = [];

            foreach ($headers as $index => $header) {
                if ($header === '') {
                    continue;
                }

                $row[$header] = $line[$index] ?? null;
            }

            $rows[] = $row;
        }

        return $rows;
    }

    public function canonicalHeader(string $header): string
    {
        $header = trim($header);

        if ($header === '') {
            return '';
        }

        foreach (self::HEADER_ALIASES as $canonical => $aliases) {
            foreach ($aliases as $alias) {
                if (mb_strtolower($header) === mb_strtolower($alias)) {
                    return $canonical;
                }
            }
        }

        return $header;
    }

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
        $priceKey = $mapping['unit_price'] ?? 'unit_price';

        $designators = app(DesignatorService::class);

        foreach ($rows as $index => $row) {
            $line = $index + 1;
            $partNumber = trim((string) ($row[$partKey] ?? ''));

            if ($partNumber === '') {
                $errors[] = "第 {$line} 行：料号为空，已跳过。";
                continue;
            }

            try {
                DB::transaction(function () use ($project, $row, $partNumber, $nameKey, $packageKey, $categoryKey, $qtyKey, $designatorKey, $priceKey, $designators): void {
                    $material = Material::firstOrCreate(
                        ['part_number' => $partNumber],
                        [
                            'name' => (string) ($row[$nameKey] ?? $partNumber),
                            'package' => $row[$packageKey] ?? null,
                            'category_key' => $row[$categoryKey] ?? null,
                        ]
                    );

                    $normalized = $designators->normalize($row[$designatorKey] ?? '');

                    // 同一位号组合视为同一条目，重复导入只更新，不重复插入
                    $existing = BomItem::where('project_id', $project->id)->get()
                        ->first(fn (BomItem $item): bool => (array) $item->designators === $normalized);

                    if ($existing !== null) {
                        $existing->update([
                            'material_id' => $material->id,
                            'quantity' => (float) ($row[$qtyKey] ?? 1),
                        ]);
                    } else {
                        BomItem::create([
                            'project_id' => $project->id,
                            'material_id' => $material->id,
                            'quantity' => (float) ($row[$qtyKey] ?? 1),
                            'designators' => $normalized,
                        ]);
                    }

                    // 询价回填：带单价时写入该物料的通用阶梯价（MOQ 1）
                    $price = $row[$priceKey] ?? null;

                    if (is_numeric($price) && (float) $price > 0) {
                        QuoteTier::updateOrCreate(
                            [
                                'material_id' => $material->id,
                                'supplier_part_id' => null,
                                'moq' => 1,
                            ],
                            [
                                'unit_price' => (float) $price,
                                'currency' => 'CNY',
                            ]
                        );
                    }
                });

                $imported++;
            } catch (\Throwable $exception) {
                $errors[] = "第 {$line} 行：{$exception->getMessage()}";
            }
        }

        return ['imported' => $imported, 'errors' => $errors];
    }
}
