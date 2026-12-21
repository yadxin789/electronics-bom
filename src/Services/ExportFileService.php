<?php

namespace ElectronicsBom\Services;

use ElectronicsBom\Models\BomItem;
use ElectronicsBom\Models\BomProject;
use ElectronicsBom\Support\BomCategorySchema;
use ElectronicsBom\Support\FeatureGate;
use Illuminate\Support\Facades\File;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use TCPDF;

/**
 * 文件导出（D15/H06）：生成 xlsx、pdf 与 zip 归档包。
 */
class ExportFileService
{
    public function __construct(
        protected BomExportService $exports,
        protected SnapshotService $snapshots,
    ) {
    }

    /**
     * @return array<int, array<int, mixed>> 第一行为表头
     */
    public function rows(BomProject $project, string $type = 'quote', float $targetQty = 1): array
    {
        app(FeatureGate::class)->assertEnabled('excel_export');

        return $this->exports->rows($project, $type, $targetQty);
    }

    public function excel(BomProject $project, string $type = 'quote', float $targetQty = 1): string
    {
        $rows = $this->rows($project, $type, $targetQty);
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();

        foreach ($rows as $rowIndex => $row) {
            foreach ($row as $columnIndex => $cell) {
                $sheet->setCellValue(
                    [$columnIndex + 1, $rowIndex + 1],
                    is_scalar($cell) || $cell === null ? $cell : json_encode($cell, JSON_UNESCAPED_UNICODE)
                );
            }
        }

        $path = $this->path('xlsx');
        (new Xlsx($spreadsheet))->save($path);

        return $path;
    }

    /**
     * 标准六类 BOM：一个 xlsx 六个 sheet（电子/塑胶/五金/部件/辅料/包装），
     * 每张表用自己那一套表头，行按项目号归属自然分组。
     *
     * @param  string  $style  union = 并集表头；altium = 把电子料表头换成 Altium 叫法
     */
    public function excelSixSheets(BomProject $project, string $style = 'union', float $targetQty = 1): string
    {
        app(FeatureGate::class)->assertEnabled('excel_export');

        $spreadsheet = new Spreadsheet();
        $spreadsheet->removeSheetByIndex(0);

        $items = BomItem::query()
            ->where('project_id', $project->getKey())
            ->with(['material.category', 'material.brand', 'material.mpns.manufacturer', 'supplierPart.supplier', 'supplier'])
            ->orderBy('line_no')
            ->get()
            ->groupBy('category');

        $altiumLabels = [
            'designator' => 'Designator',
            'part_number' => 'Part Number',
            'value' => 'Comment',
            'footprint' => 'Footprint',
            'spec' => 'Description',
            'datasheet' => 'Datasheet',
            'device_type' => 'Part Type',
            'library_ref' => 'Library Reference',
            'sheet_name' => 'Sheet Name',
            'quantity' => 'Quantity',
            'unit' => 'Unit',
            'mount_type' => 'Assembly',
            'side' => 'Layer',
            'manufacturer' => 'Manufacturer',
            'mpn' => 'Manufacturer Part Number',
            'alt_mpn' => 'Manufacturer Part Number 2',
            'supplier' => 'Supplier',
            'spn' => 'Supplier Part Number',
            'supplier2' => 'Supplier 2',
            'spn2' => 'Supplier Part Number 2',
            'unit_price' => 'Unit Price',
            'source_tool' => 'Source Tool',
            'notes' => 'Notes',
        ];

        foreach (BomCategorySchema::keys() as $category) {
            $definition = BomCategorySchema::get($category);
            $fields = BomCategorySchema::fields($category);

            $sheet = $spreadsheet->createSheet();
            $sheet->setTitle(mb_substr((string) ($definition['label'] ?? $category), 0, 31));

            $column = 1;

            foreach ($fields as $field) {
                $key = (string) $field['key'];
                $label = (string) $field['label'];

                if ($style === 'altium' && $category === BomItem::CATEGORY_ELECTRONIC && isset($altiumLabels[$key])) {
                    $label = $altiumLabels[$key];
                }

                $sheet->setCellValue([$column, 1], $label);
                $sheet->getStyle([$column, 1])->getFont()->setBold(true);
                $sheet->getColumnDimensionByColumn($column)->setWidth(max(10, min(40, mb_strlen($label) * 1.6 + 4)));
                $column++;
            }

            $rowIndex = 2;

            foreach ($items->get($category, collect()) as $item) {
                $column = 1;

                foreach ($fields as $field) {
                    $key = (string) $field['key'];

                    $value = $key === 'designator'
                        ? implode(',', $item->designators ?? [])
                        : $item->columnValue($key, $targetQty);

                    if (is_array($value)) {
                        $value = implode(',', $value);
                    } elseif (is_bool($value)) {
                        $value = $value ? '是' : '否';
                    }

                    $sheet->setCellValue([$column, $rowIndex], $value === null ? null : (string) $value);
                    $column++;
                }

                $rowIndex++;
            }

            $sheet->freezePane('A2');
        }

        $spreadsheet->setActiveSheetIndex(0);

        $path = $this->path('xlsx');
        (new Xlsx($spreadsheet))->save($path);

        return $path;
    }


    public function pdf(BomProject $project, string $type = 'quote', float $targetQty = 1): string
    {
        $rows = $this->rows($project, $type, $targetQty);

        $pdf = new TCPDF('L', 'mm', 'A4', true, 'UTF-8', false);
        $pdf->SetCreator('Electronics BOM');
        $pdf->SetAuthor('Electronics BOM');
        $pdf->SetTitle('BOM '.$type);
        $pdf->setPrintHeader(false);
        $pdf->setPrintFooter(false);
        $pdf->SetMargins(8, 8, 8);
        $pdf->SetAutoPageBreak(true, 8);
        $pdf->AddPage();
        $pdf->SetFont('stsongstdlight', '', 9);

        $html = '<h2>'.htmlspecialchars($project->name, ENT_QUOTES, 'UTF-8').' - '.htmlspecialchars($type, ENT_QUOTES, 'UTF-8').'</h2>';
        $html .= '<table border="1" cellpadding="2" cellspacing="0"><thead><tr>';

        foreach ($rows[0] ?? [] as $heading) {
            $html .= '<th><b>'.htmlspecialchars((string) $heading, ENT_QUOTES, 'UTF-8').'</b></th>';
        }

        $html .= '</tr></thead><tbody>';

        foreach (array_slice($rows, 1) as $row) {
            $html .= '<tr>';
            foreach ($row as $cell) {
                $value = is_scalar($cell) || $cell === null
                    ? (string) $cell
                    : json_encode($cell, JSON_UNESCAPED_UNICODE);
                $html .= '<td>'.htmlspecialchars($value ?: '', ENT_QUOTES, 'UTF-8').'</td>';
            }
            $html .= '</tr>';
        }

        $html .= '</tbody></table>';
        // 安全：TCPDF < 7.0 在解析 HTML 时会跟随远程资源跳转（PKSA-2q83-1815-s24b，SSRF）。
        // 本包生成的 HTML 全部经 htmlspecialchars 转义且不含图片，此处再做一次兜底剥离，
        // 确保即使未来模板引入用户内容也无法让 TCPDF 发起远程请求。
        $html = $this->stripRemoteResources($html);
        $pdf->writeHTML($html, true, false, true, false, '');

        $path = $this->path('pdf');
        $pdf->Output($path, 'F');

        return $path;
    }

    public function zip(BomProject $project): string
    {
        app(FeatureGate::class)->assertEnabled('excel_export');

        return $this->snapshots->archive(
            $this->snapshots->create($project)
        );
    }

    /**
     * 剥离 HTML 中的远程资源引用（img / @import / url(http…)），
     * 用于规避 TCPDF < 7.0 的远程资源 SSRF 公告 PKSA-2q83-1815-s24b。
     */
    protected function stripRemoteResources(string $html): string
    {
        $html = preg_replace('/<img\b[^>]*>/i', '', $html) ?? $html;
        $html = preg_replace('/@import\s+[^;]+;/i', '', $html) ?? $html;
        $html = preg_replace('/url\(\s*[\'"]?\s*(?:https?:)?\/\/[^)]*\)/i', 'none', $html) ?? $html;

        return $html;
    }

    protected function path(string $extension): string
    {
        $directory = storage_path(
            'app/'.config('electronics-bom.storage.path', 'electronics-bom/specs').'/exports'
        );
        File::ensureDirectoryExists($directory);

        return $directory.DIRECTORY_SEPARATOR.'bom-'.date('YmdHis').'-'.bin2hex(random_bytes(4)).'.'.$extension;
    }
}
