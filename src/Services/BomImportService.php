<?php

namespace ElectronicsBom\Services;

use ElectronicsBom\Exceptions\ImportRejected;
use ElectronicsBom\Models\BomItem;
use ElectronicsBom\Models\BomProject;
use ElectronicsBom\Models\Material;
use ElectronicsBom\Models\MaterialCategory;
use ElectronicsBom\Models\MaterialMpn;
use ElectronicsBom\Models\QuoteTier;
use ElectronicsBom\Support\BomCategorySchema;
use ElectronicsBom\Support\EdaBomProfiles;
use ElectronicsBom\Support\MaterialClassifier;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx as XlsxReader;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use RuntimeException;
use Throwable;
use ZipArchive;

/**
 * 导入（D14）：映射可配、逐行报错不整批失败；支持 Excel/CSV 文件与 JSON 行数组。
 *
 * EDA 直导：电子料表头是多套 PCB 软件的并集，按 config/bom-eda-profiles.php
 * 自动识别来源（Altium / KiCad / OrCAD / PADS / 立创EDA / Xpedition）并逐列对位，
 * 认不出的列原样存进该行 attrs.extras，不丢数据。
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
        $matrix = $this->matrixFromFile($path, $originalName);

        if ($matrix === [] || ($matrix[0] ?? []) === []) {
            return [];
        }

        $headers = array_map(
            fn ($value): string => $this->canonicalHeader((string) $value),
            array_shift($matrix)
        );

        return $this->rowsFromMatrix($matrix, $headers);
    }

    /**
     * 原样返回表头 + 数据行（不去别名），Altium 列识别需要真实表头。
     *
     * @return array{headers: array<int, string>, rows: array<int, array<int, mixed>>}
     */
    public function matrixWithHeaders(string $path, ?string $originalName = null): array
    {
        $matrix = $this->matrixFromFile($path, $originalName);

        if ($matrix === [] || ($matrix[0] ?? []) === []) {
            return ['headers' => [], 'rows' => []];
        }

        $headers = array_map(fn ($value): string => trim((string) $value), array_shift($matrix));

        $maxRows = $this->limit('max_rows', 5000);

        if (count($matrix) > $maxRows) {
            throw new ImportRejected("数据行超过上限（{$maxRows} 行），请拆分文件后分次导入。");
        }

        return ['headers' => $headers, 'rows' => $matrix];
    }

    /**
     * @return array<int, array<int, mixed>>
     */
    protected function matrixFromFile(string $path, ?string $originalName = null): array
    {
        $extension = $this->guardFile($path, $originalName);

        return $extension === 'csv'
            ? $this->readCsv($path)
            : $this->readXlsx($path);
    }

    /**
     * @param  array<int, array<int, mixed>>  $matrix
     * @param  array<int, string>  $headers
     * @return array<int, array<string, mixed>>
     */
    protected function rowsFromMatrix(array $matrix, array $headers): array
    {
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

    /**
     * 预览软件导出的 BOM：猜来源工具、给出列映射与前几行样例，不落库。
     *
     * 电子料走 EDA 档案，塑胶/五金走结构设计软件档案（由 $category 决定）。
     *
     * @return array<string, mixed>
     */
    public function previewEdaFile(
        string $path,
        ?string $originalName = null,
        ?string $tool = null,
        string $category = BomItem::CATEGORY_ELECTRONIC,
    ): array {
        $family = BomCategorySchema::has($category) ? BomCategorySchema::importFamily($category) : EdaBomProfiles::FAMILY_EDA;

        $matrix = $this->matrixWithHeaders($path, $originalName);
        $headers = $matrix['headers'];

        if ($headers === []) {
            return [
                'headers' => [],
                'tool' => 'generic',
                'label' => EdaBomProfiles::label('generic', $family),
                'score' => 0,
                'mapping' => [],
                'unmapped' => [],
                'missing' => [],
                'usable' => false,
                'sample' => [],
                'rows' => [],
            ];
        }

        $detected = ($tool === null || $tool === '' || $tool === 'auto')
            ? EdaBomProfiles::detect($headers, $family)
            : ['tool' => $tool, 'label' => EdaBomProfiles::label($tool, $family), 'score' => 0];

        $map = EdaBomProfiles::mapping($detected['tool'], $headers, $family);

        $sample = [];

        foreach (array_slice($matrix['rows'], 0, 5) as $line) {
            $assoc = [];

            foreach ($headers as $index => $header) {
                if ($header === '') {
                    continue;
                }

                $assoc[$header] = $line[$index] ?? null;
            }

            $sample[] = $assoc;
        }

        return [
            'headers' => $headers,
            'tool' => $detected['tool'],
            'label' => $detected['label'] ?? EdaBomProfiles::label($detected['tool']),
            'score' => $detected['score'] ?? 0,
            'mapping' => $map['mapping'],
            'unmapped' => $map['unmapped'],
            'missing' => $map['missing'],
            'usable' => EdaBomProfiles::isUsable($map['mapping'], $family),
            'sample' => $sample,
            'rows' => $this->classifyPreviewRows($matrix, $map['mapping'], $category),
        ];
    }

    /**
     * 预览每一行的自动归类结果，供界面把「认不出的」挑出来让人手工选分类。
     *
     * 顺序与 importEdaFile 里过滤后的行序一致，下标即 categoryOverrides 的键。
     *
     * @param  array{headers: array<int, string>, rows: array<int, array<int, string|null>>}  $matrix
     * @param  array<string, string>  $mapping
     * @return array<int, array{index: int, line: int, name: string, spec: string, part_number: string, guess: string|null}>
     */
    protected function classifyPreviewRows(array $matrix, array $mapping, string $category): array
    {
        $headers = $matrix['headers'];
        $result = [];

        foreach ($matrix['rows'] as $line) {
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

            $get = static function (string $key) use ($row, $mapping): string {
                $header = $mapping[$key] ?? null;

                return $header === null ? '' : trim((string) ($row[$header] ?? ''));
            };

            $name = $get('name') !== '' ? $get('name') : $get('value');
            $spec = $get('spec');
            $partNumber = $get('part_number');

            if ($name === '' && $spec !== '') {
                $name = $spec;
            }

            if ($name === '' && $partNumber === '') {
                $name = $get('mpn');
            }

            $result[] = [
                'index' => count($result),
                'line' => count($result) + 2,
                'name' => mb_substr($name, 0, 40),
                'spec' => mb_substr($spec, 0, 40),
                'part_number' => $partNumber,
                'guess' => MaterialClassifier::classify($category, [$name, $spec, $get('footprint'), $get('mpn')]),
            ];
        }

        return $result;
    }

    /**
     * 从软件导出的文件直接导入某个子表（默认电子料；塑胶/五金走结构档案）。
     *
     * $categoryOverrides 为「行序 => 分类路径」（行序与预览 classif 行一致），
     * 用于自动归类认不出的行由人工指定小类，优先级高于关键词归类。
     *
     * @param  array<int, string>  $categoryOverrides
     * @return array{imported: int, created: int, updated: int, errors: array<int, string>, tool: string, tool_label: string, unmapped: array<int, string>}
     */
    public function importEdaFile(
        BomProject $project,
        string $path,
        ?string $originalName = null,
        string $tool = 'auto',
        string $category = BomItem::CATEGORY_ELECTRONIC,
        array $categoryOverrides = [],
    ): array {
        if ($project->isReadOnly()) {
            throw new ImportRejected('工程已发布或归档，只读；如需修改请走变更单。');
        }

        if (! BomCategorySchema::has($category)) {
            throw new ImportRejected('未知的 BOM 子表：'.$category);
        }

        $family = BomCategorySchema::importFamily($category);

        $matrix = $this->matrixWithHeaders($path, $originalName);

        if (($matrix['headers'] ?? []) === []) {
            throw new ImportRejected('未读取到表头，请检查首行是否为列名。');
        }

        $detected = ($tool === '' || $tool === 'auto')
            ? EdaBomProfiles::detect($matrix['headers'], $family)
            : ['tool' => $tool];

        $map = EdaBomProfiles::mapping($detected['tool'], $matrix['headers'], $family);

        if (! EdaBomProfiles::isUsable($map['mapping'], $family)) {
            $hint = $family === EdaBomProfiles::FAMILY_CAD
                ? '没有认出零件号 / 名称 / 材料 / 规格列，请确认这是结构设计软件导出的 BOM，或改用标准导入并手工映射。'
                : '没有认出位号 / 名称 / 封装列，请确认这是 PCB 软件导出的 BOM，或改用标准导入并手工映射。';

            throw new ImportRejected($hint);
        }

        $rows = [];

        foreach ($matrix['rows'] as $line) {
            if (implode('', array_map('strval', $line)) === '') {
                continue;
            }

            $assoc = [];

            foreach ($matrix['headers'] as $index => $header) {
                if ($header === '') {
                    continue;
                }

                $assoc[$header] = $line[$index] ?? null;
            }

            $rows[] = $assoc;
        }

        return $this->importEdaRows($project, $rows, $map['mapping'], $map['unmapped'], $detected['tool'], $category, $categoryOverrides);
    }

    /**
     * 按已确定的列映射导入 EDA 行（预留给"手工改映射后再导"的场景）。
     *
     * @param  array<int, array<string, mixed>>  $rows       以真实表头为键
     * @param  array<string, string>  $mapping               统一字段 => 真实表头
     * @param  array<int, string>  $unmapped                 没对上的真实表头，原样进 attrs.extras
     * @param  array<int, string>  $categoryOverrides        行序 => 手工指定分类路径
     * @return array{imported: int, created: int, updated: int, errors: array<int, string>, tool: string, tool_label: string, unmapped: array<int, string>}
     */
    public function importEdaRows(
        BomProject $project,
        array $rows,
        array $mapping,
        array $unmapped = [],
        string $tool = 'generic',
        string $category = BomItem::CATEGORY_ELECTRONIC,
        array $categoryOverrides = [],
    ): array {
        $definitions = array_column(BomCategorySchema::fields($category), null, 'key');
        $family = BomCategorySchema::importFamily($category);

        $rowsService = app(BomRowsService::class);
        $designatorService = app(DesignatorService::class);

        $imported = 0;
        $created = 0;
        $updated = 0;
        $errors = [];

        // 这些键决定物料与去重，单独处理，不走通用列写入
        $handled = ['designator', 'part_number', 'name', 'value', 'quantity', 'mpn', 'manufacturer', 'supplier', 'spn', 'supplier_part', 'supplier2', 'spn2'];

        foreach ($rows as $index => $row) {
            $line = $index + 2; // 第 1 行是表头

            $get = static function (string $key) use ($row, $mapping): string {
                $header = $mapping[$key] ?? null;

                return $header === null ? '' : trim((string) ($row[$header] ?? ''));
            };

            $designatorRaw = $get('designator');
            $value = $get('value');
            $footprint = $get('footprint');
            $spec = $get('spec');
            $partNumber = $get('part_number');
            $mpn = $get('mpn');
            $name = $get('name') !== '' ? $get('name') : $value;

            // 结构设计软件的零件清单常只导出「描述」而没有名称列，
            // 名称依次退回描述、零件号，避免建出一堆「未命名物料」。
            if ($name === '' && $family === EdaBomProfiles::FAMILY_CAD) {
                $name = $spec !== '' ? $spec : $partNumber;
            }

            if ($designatorRaw === '' && $name === '' && $partNumber === '' && $mpn === '' && $get('material') === '') {
                continue;
            }

            try {
                $override = $categoryOverrides[$index] ?? null;

                $material = $this->resolveEdaMaterial(
                    $category,
                    $partNumber,
                    $name,
                    $footprint,
                    $spec,
                    $mpn,
                    $created,
                    $family,
                    is_string($override) && $override !== '' ? $override : null
                );

                if ($mpn !== '') {
                    MaterialMpn::firstOrCreate(['material_id' => $material->getKey(), 'mpn' => $mpn]);
                }

                $designatorList = $designatorService->normalize($designatorRaw);
                $quantity = $this->parseQuantity($get('quantity'));

                $item = null;

                if ($designatorList !== []) {
                    $item = BomItem::query()
                        ->where('project_id', $project->getKey())
                        ->where('category', $category)
                        ->get()
                        ->first(static fn (BomItem $candidate): bool => (array) $candidate->designators === $designatorList);
                } else {
                    $item = BomItem::query()
                        ->where('project_id', $project->getKey())
                        ->where('category', $category)
                        ->where('material_id', $material->getKey())
                        ->where('value', $value !== '' ? $value : null)
                        ->first();
                }

                $payload = [
                    'material_id' => $material->getKey(),
                    'category' => $category,
                    'quantity' => $quantity,
                    'designators' => $designatorList,
                    'source_tool' => $tool,
                ];

                $attrs = (array) ($item?->attrs ?? []);

                // 列按当前子表的字段字典落位：core 写列、attr 写 attrs、material 只用于建料
                foreach ($mapping as $key => $header) {
                    $field = $definitions[$key] ?? null;

                    if ($field === null || in_array($key, $handled, true)) {
                        continue;
                    }

                    $raw = trim((string) ($row[$header] ?? ''));

                    if ($raw === '') {
                        continue;
                    }

                    $cast = $this->castColumnValue($field, $raw);

                    if ($cast === null) {
                        continue;
                    }

                    if ($key === 'mount_type') {
                        $cast = $this->normalizeMountType((string) $cast);
                    } elseif ($key === 'side') {
                        $cast = $this->normalizeSide((string) $cast);
                    }

                    match ((string) ($field['source'] ?? 'core')) {
                        'attr' => $attrs[$key] = $cast,
                        'material' => null,
                        default => $payload[$key] = $cast,
                    };
                }

                if (isset($definitions['value']) && $value !== '') {
                    $payload['value'] = $value;
                }

                $price = $get('unit_price');

                if (isset($definitions['unit_price']) && is_numeric($price) && (float) $price > 0) {
                    $payload['unit_price'] = (float) $price;
                }

                foreach (['mpn' => $mpn, 'manufacturer' => $get('manufacturer'), 'supplier' => $get('supplier'), 'spn' => $get('spn') !== '' ? $get('spn') : $get('supplier_part')] as $key => $val) {
                    if ($val !== '') {
                        $attrs[$key] = $val;
                    }
                }

                $extras = (array) ($attrs['extras'] ?? []);

                foreach ($unmapped as $header) {
                    $val = trim((string) ($row[$header] ?? ''));

                    if ($val !== '') {
                        $extras[$header] = $val;
                    }
                }

                if ($extras !== []) {
                    $attrs['extras'] = $extras;
                }

                if ($attrs !== []) {
                    $payload['attrs'] = $attrs;
                }

                if ($item !== null) {
                    $item->update($payload);
                    $updated++;
                } else {
                    BomItem::create($payload + ['project_id' => $project->getKey()]);
                }

                $imported++;
            } catch (Throwable $exception) {
                $errors[] = "第 {$line} 行：{$exception->getMessage()}";
            }
        }

        $rowsService->renumber($project);

        return [
            'imported' => $imported,
            'created' => $created,
            'updated' => $updated,
            'errors' => $errors,
            'tool' => $tool,
            'tool_label' => EdaBomProfiles::label($tool, $family),
            'unmapped' => $unmapped,
        ];
    }

    /**
     * 找或建导入行的物料：内部料号 > MPN > 名称+封装，最后按自动编码新建。
     *
     * $overridePath 为界面手工指定的分类路径，给了就优先于关键词归类。
     */
    protected function resolveEdaMaterial(
        string $category,
        string $partNumber,
        string $name,
        string $footprint,
        string $spec,
        string $mpn,
        int &$created,
        string $family = EdaBomProfiles::FAMILY_EDA,
        ?string $overridePath = null,
    ): Material {
        $material = null;

        if ($partNumber !== '') {
            $material = Material::query()->where('part_number', strtoupper($partNumber))->first();
        }

        if (! $material && $mpn !== '') {
            $material = Material::query()
                ->whereHas('mpns', static fn ($query) => $query->where('mpn', $mpn))
                ->first();
        }

        if (! $material && $name !== '') {
            $material = Material::query()
                ->where('name', $name)
                ->when($footprint !== '', static fn ($query) => $query->where('package', $footprint))
                ->first();
        }

        if ($material) {
            return $material;
        }

        // 软件导出的 BOM 没有本厂分类：界面手工指定 > 按名称/规格/封装/MPN 猜，
        // 都拿不到再退回该大类的默认小类。
        $guessedPath = $overridePath ?? MaterialClassifier::classify($category, [$name, $spec, $footprint, $mpn]);
        $categoryModel = $this->materialCategoryFor($category, $guessedPath);

        $payload = [
            'name' => $name !== '' ? $name : ($mpn !== '' ? $mpn : '未命名物料'),
            'category_id' => $categoryModel->getKey(),
            'unit' => 'pcs',
            'source_system' => $family === EdaBomProfiles::FAMILY_CAD ? 'cad' : 'eda',
        ];

        if ($footprint !== '') {
            $payload['package'] = $footprint;
        }

        if ($spec !== '') {
            $payload['spec_text'] = mb_substr($spec, 0, 250);
        }

        if ($partNumber !== '') {
            $payload['part_number'] = $partNumber;
        }

        $service = app(MaterialService::class);

        try {
            $material = $service->create($payload);
        } catch (RuntimeException) {
            // 外部料号不符合本厂编码规则时退回自动编码，原值仍在 BOM 行的 attrs 里
            unset($payload['part_number']);

            $material = $service->create($payload);
        }

        $created++;

        return $material;
    }

    /**
     * @var array<string, MaterialCategory>
     */
    protected array $materialCategories = [];

    protected function materialCategoryFor(string $bomCategory, ?string $preferredPath = null): MaterialCategory
    {
        $cacheKey = $bomCategory.'@'.($preferredPath ?? '');

        if (isset($this->materialCategories[$cacheKey])) {
            return $this->materialCategories[$cacheKey];
        }

        $definition = BomCategorySchema::get($bomCategory);
        $major = (string) ($definition['major'] ?? 'EL');
        $configured = (string) ($preferredPath ?: ($definition['material_category'] ?? ''));

        $category = $configured !== ''
            ? MaterialCategory::query()->where('path', $configured)->first()
            : null;

        $category ??= MaterialCategory::query()
            ->where('path', 'like', $major.'/%/%')
            ->orderBy('path')
            ->first();

        if (! $category) {
            throw new RuntimeException("找不到 {$major} 的物料分类，请先执行 ebom:seed-categories");
        }

        return $this->materialCategories[$cacheKey] = $category;
    }

    /**
     * 按字段类型转换导入值：数值列只取数字部分（"12.5 g" / "1.2mm" 都能用），文本原样。
     */
    protected function castColumnValue(array $field, string $raw): string|int|float|null
    {
        $type = (string) ($field['type'] ?? 'text');

        if ($type !== 'number' && $type !== 'int') {
            return $raw;
        }

        if (preg_match('/-?\d+(?:\.\d+)?/', $raw, $match) !== 1) {
            return null;
        }

        $number = (float) $match[0];

        return $type === 'int' ? (int) round($number) : $number;
    }

    protected function parseQuantity(string $raw): float
    {
        $raw = str_replace([',', ' '], '', $raw);
        $quantity = is_numeric($raw) ? (float) $raw : 1.0;

        return $quantity > 0 ? $quantity : 1.0;
    }

    protected function normalizeMountType(string $raw): string
    {
        $value = mb_strtolower(trim($raw));

        return match (true) {
            $value === '' => '',
            str_contains($value, 'smt'), str_contains($value, 'smd'), str_contains($value, 'top'), str_contains($value, 'bottom'), str_contains($value, '贴片') => 'SMT',
            str_contains($value, 'dip'), str_contains($value, 'tht'), str_contains($value, '插件') => 'DIP',
            str_contains($value, 'hand'), str_contains($value, '手焊') => 'HAND',
            str_contains($value, 'assembly'), str_contains($value, '组装') => 'ASSEMBLY',
            default => '',
        };
    }

    protected function normalizeSide(string $raw): string
    {
        $value = mb_strtolower(trim($raw));

        return match (true) {
            $value === '' => '',
            str_contains($value, 'bottom'), str_contains($value, 'bot'), str_contains($value, '底') => 'BOTTOM',
            str_contains($value, 'top'), str_contains($value, '顶') => 'TOP',
            default => '',
        };
    }
}
