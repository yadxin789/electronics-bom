<?php

namespace ElectronicsBom\Services;

use ElectronicsBom\Exceptions\ImportRejected;
use ElectronicsBom\Models\BomItem;
use ElectronicsBom\Models\BomProject;
use ElectronicsBom\Models\Material;
use ElectronicsBom\Models\QuoteTier;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx as XlsxReader;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use Throwable;
use ZipArchive;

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
     * 解析 xlsx / csv 文件为首行表头 + 数据行数组。
     *
     * 安全约束（见 config/electronics-bom.php 的 import 段）：
     * - 只接受 .xlsx 与 .csv，且校验文件头，不按内容自动探测格式；
     * - 不走 IOFactory::load()，避免打开 ODS / XLS / Gnumeric / SpreadsheetML 读取器；
     * - 文件体积、解压后体积、压缩包条目数、数据行数都有上限。
     *
     * @throws ImportRejected 整份文件不被接受时抛出，消息可直接展示给用户
     *
     * @return array<int, array<string, mixed>>
     */
    public function rowsFromFile(string $path, ?string $originalName = null): array
    {
        $extension = $this->guardFile($path, $originalName);

        $matrix = $extension === 'csv'
            ? $this->readCsv($path)
            : $this->readXlsx($path);

        if ($matrix === [] || ($matrix[0] ?? []) === []) {
            return [];
        }

        $headers = array_map(
            fn ($value): string => $this->canonicalHeader((string) $value),
            array_shift($matrix)
        );

        $maxRows = $this->limit('max_rows', 5000);

        if (count($matrix) > $maxRows) {
            throw new ImportRejected("数据行超过上限（{$maxRows} 行），请拆分文件后分次导入。");
        }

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

    /**
     * 校验体积与扩展名，返回可用扩展名。
     */
    protected function guardFile(string $path, ?string $originalName): string
    {
        if (! is_file($path)) {
            throw new ImportRejected('上传的文件已失效，请重新选择。');
        }

        $maxBytes = $this->limit('max_bytes', 5 * 1024 * 1024);

        if (filesize($path) > $maxBytes) {
            $limitMb = round($maxBytes / 1024 / 1024, 1);
            throw new ImportRejected("文件体积超过上限（{$limitMb} MB）。");
        }

        $extension = strtolower(pathinfo($originalName ?? $path, PATHINFO_EXTENSION));

        if (! in_array($extension, ['xlsx', 'csv'], true)) {
            throw new ImportRejected('仅支持 .xlsx 与 .csv 文件；.xls / .ods 请先另存为 .xlsx。');
        }

        $head = (string) file_get_contents($path, false, null, 0, 8);

        if ($extension === 'xlsx' && ! str_starts_with($head, "PK\x03\x04")) {
            throw new ImportRejected('文件扩展名是 .xlsx，但内容不是有效的 xlsx 压缩包。');
        }

        if ($extension === 'csv' && str_contains($head, "\0")) {
            throw new ImportRejected('文件扩展名是 .csv，但内容看起来是二进制文件。');
        }

        return $extension;
    }

    /**
     * 读取 xlsx：先做压缩包结构检查（防解压炸弹），再用只读数据的 Xlsx 读取器。
     *
     * @return array<int, array<int, mixed>>
     */
    protected function readXlsx(string $path): array
    {
        $zip = new ZipArchive();

        if ($zip->open($path) !== true) {
            throw new ImportRejected('xlsx 文件损坏或不是有效的压缩包。');
        }

        try {
            $entries = $zip->numFiles;
            $maxEntries = $this->limit('max_zip_entries', 2000);

            if ($entries > $maxEntries) {
                throw new ImportRejected("xlsx 内部条目过多（{$entries} 个，上限 {$maxEntries}）。");
            }

            $uncompressed = 0;

            for ($i = 0; $i < $entries; $i++) {
                $stat = $zip->statIndex($i);
                $uncompressed += (int) ($stat['size'] ?? 0);
            }

            $maxUncompressed = $this->limit('max_uncompressed_bytes', 50 * 1024 * 1024);

            if ($uncompressed > $maxUncompressed) {
                $limitMb = round($maxUncompressed / 1024 / 1024, 1);
                throw new ImportRejected("xlsx 解压后体积超过上限（{$limitMb} MB），疑似压缩炸弹。");
            }
        } finally {
            $zip->close();
        }

        try {
            $reader = new XlsxReader();
            $reader->setReadDataOnly(true);
            $reader->setReadEmptyCells(false);

            $spreadsheet = $reader->load($path);

            if (! $spreadsheet instanceof Spreadsheet) {
                throw new ImportRejected('无法读取 xlsx 内容。');
            }

            $matrix = $spreadsheet->getActiveSheet()->toArray(null, true, false, false);
            $spreadsheet->disconnectWorksheets();

            return $matrix;
        } catch (ImportRejected $e) {
            throw $e;
        } catch (Throwable $e) {
            throw new ImportRejected('xlsx 解析失败：'.$e->getMessage());
        }
    }

    /**
     * 读取 csv（自动识别逗号 / 分号 / 制表符分隔，去 UTF-8 BOM）。
     *
     * @return array<int, array<int, mixed>>
     */
    protected function readCsv(string $path): array
    {
        $handle = fopen($path, 'rb');

        if ($handle === false) {
            throw new ImportRejected('无法打开 CSV 文件。');
        }

        try {
            $delimiter = $this->detectDelimiter($path);
            $matrix = [];

            while (($line = fgetcsv($handle, 0, $delimiter, '"', '\\')) !== false) {
                $matrix[] = array_map(
                    fn ($value) => is_string($value) ? $this->stripBom($value) : $value,
                    $line
                );
            }

            return $matrix;
        } finally {
            fclose($handle);
        }
    }

    protected function detectDelimiter(string $path): string
    {
        $handle = fopen($path, 'rb');

        if ($handle === false) {
            return ',';
        }

        try {
            $firstLine = (string) fgets($handle);
        } finally {
            fclose($handle);
        }

        $candidates = [',' => substr_count($firstLine, ','), ';' => substr_count($firstLine, ';'), "\t" => substr_count($firstLine, "\t")];
        arsort($candidates);

        $delimiter = (string) array_key_first($candidates);

        return $candidates[$delimiter] > 0 ? $delimiter : ',';
    }

    protected function stripBom(string $value): string
    {
        return str_starts_with($value, "\xEF\xBB\xBF") ? substr($value, 3) : $value;
    }

    protected function limit(string $key, int $default): int
    {
        $value = (int) config("electronics-bom.import.{$key}", $default);

        return $value > 0 ? $value : $default;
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
